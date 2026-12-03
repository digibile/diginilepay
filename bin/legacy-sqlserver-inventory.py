#!/usr/bin/env python3
"""Read-only SQL Server schema and row-count inventory for legacy migration."""
from __future__ import annotations

import argparse
import datetime as dt
import json
import os
import re
import sys
from typing import Any

try:
    import pyodbc
except ImportError as exc:
    raise SystemExit("وابستگی نصب نیست: python3 -m pip install pyodbc") from exc


def ident(value: str) -> str:
    return "[" + value.replace("]", "]]") + "]"


def rows(cursor: Any) -> list[dict[str, Any]]:
    names = [item[0] for item in cursor.description]
    return [dict(zip(names, row)) for row in cursor.fetchall()]


def json_value(value: Any) -> Any:
    if isinstance(value, (dt.datetime, dt.date, dt.time)):
        return value.isoformat()
    if isinstance(value, bytes):
        return value.hex()
    return value


def inventory(connection: Any, database: str, count_rows: bool) -> dict[str, Any]:
    cursor = connection.cursor()
    cursor.execute("USE " + ident(database))
    meta = cursor.execute("""
        SELECT DB_NAME() AS database_name,
               CAST(DATABASEPROPERTYEX(DB_NAME(), 'Collation') AS nvarchar(128)) AS collation,
               compatibility_level
        FROM sys.databases WHERE name = DB_NAME()
    """)
    database_info = rows(meta)[0]

    table_rows = cursor.execute("""
        SELECT s.name AS schema_name, t.name AS table_name,
               t.create_date, t.modify_date, t.temporal_type_desc,
               t.is_memory_optimized
        FROM sys.tables t
        JOIN sys.schemas s ON s.schema_id=t.schema_id
        WHERE t.is_ms_shipped=0
        ORDER BY s.name,t.name
    """)
    tables = rows(table_rows)

    columns_cursor = cursor.execute("""
        SELECT s.name AS schema_name, t.name AS table_name,
               c.column_id, c.name AS column_name, ty.name AS type_name,
               c.max_length, c.precision, c.scale, c.is_nullable,
               c.is_identity, c.is_computed,
               dc.definition AS default_definition,
               cc.definition AS computed_definition,
               c.collation_name
        FROM sys.columns c
        JOIN sys.tables t ON t.object_id=c.object_id
        JOIN sys.schemas s ON s.schema_id=t.schema_id
        JOIN sys.types ty ON ty.user_type_id=c.user_type_id
        LEFT JOIN sys.default_constraints dc ON dc.object_id=c.default_object_id
        LEFT JOIN sys.computed_columns cc ON cc.object_id=c.object_id AND cc.column_id=c.column_id
        WHERE t.is_ms_shipped=0
        ORDER BY s.name,t.name,c.column_id
    """)
    columns = rows(columns_cursor)

    pk_cursor = cursor.execute("""
        SELECT s.name AS schema_name,t.name AS table_name,i.name AS constraint_name,
               c.name AS column_name,ic.key_ordinal
        FROM sys.key_constraints k
        JOIN sys.tables t ON t.object_id=k.parent_object_id
        JOIN sys.schemas s ON s.schema_id=t.schema_id
        JOIN sys.indexes i ON i.object_id=k.parent_object_id AND i.index_id=k.unique_index_id
        JOIN sys.index_columns ic ON ic.object_id=i.object_id AND ic.index_id=i.index_id
        JOIN sys.columns c ON c.object_id=ic.object_id AND c.column_id=ic.column_id
        WHERE k.type='PK'
        ORDER BY s.name,t.name,ic.key_ordinal
    """)
    primary_keys = rows(pk_cursor)

    fk_cursor = cursor.execute("""
        SELECT ps.name AS schema_name, pt.name AS table_name, fk.name AS foreign_key,
               pc.name AS column_name, rs.name AS referenced_schema,
               rt.name AS referenced_table, rc.name AS referenced_column,
               fkc.constraint_column_id AS ordinal, fk.delete_referential_action_desc AS on_delete,
               fk.update_referential_action_desc AS on_update, fk.is_disabled
        FROM sys.foreign_keys fk
        JOIN sys.foreign_key_columns fkc ON fkc.constraint_object_id=fk.object_id
        JOIN sys.tables pt ON pt.object_id=fk.parent_object_id
        JOIN sys.schemas ps ON ps.schema_id=pt.schema_id
        JOIN sys.columns pc ON pc.object_id=pt.object_id AND pc.column_id=fkc.parent_column_id
        JOIN sys.tables rt ON rt.object_id=fk.referenced_object_id
        JOIN sys.schemas rs ON rs.schema_id=rt.schema_id
        JOIN sys.columns rc ON rc.object_id=rt.object_id AND rc.column_id=fkc.referenced_column_id
        ORDER BY ps.name,pt.name,fk.name,fkc.constraint_column_id
    """)
    foreign_keys = rows(fk_cursor)

    index_cursor = cursor.execute("""
        SELECT s.name AS schema_name,t.name AS table_name,i.name AS index_name,
               i.type_desc,i.is_unique,i.is_primary_key,i.is_unique_constraint,
               i.has_filter,i.filter_definition,c.name AS column_name,
               ic.key_ordinal,ic.is_included_column,ic.is_descending_key
        FROM sys.indexes i
        JOIN sys.tables t ON t.object_id=i.object_id
        JOIN sys.schemas s ON s.schema_id=t.schema_id
        LEFT JOIN sys.index_columns ic ON ic.object_id=i.object_id AND ic.index_id=i.index_id
        LEFT JOIN sys.columns c ON c.object_id=ic.object_id AND c.column_id=ic.column_id
        WHERE t.is_ms_shipped=0 AND i.index_id>0
        ORDER BY s.name,t.name,i.name,ic.key_ordinal,ic.index_column_id
    """)
    indexes = rows(index_cursor)

    object_cursor = cursor.execute("""
        SELECT s.name AS schema_name,o.name AS object_name,o.type,o.type_desc,
               o.create_date,o.modify_date,
               CASE WHEN o.type='TR' THEN OBJECT_NAME(o.parent_object_id) ELSE NULL END AS parent_table
        FROM sys.objects o
        JOIN sys.schemas s ON s.schema_id=o.schema_id
        WHERE o.is_ms_shipped=0 AND o.type IN ('V','P','TR','FN','IF','TF')
        ORDER BY s.name,o.type_desc,o.name
    """)
    programmable_objects = rows(object_cursor)

    counts = []
    if count_rows:
        for table in tables:
            qualified = ident(table["schema_name"]) + "." + ident(table["table_name"])
            result = cursor.execute("SELECT COUNT_BIG(1) AS row_count FROM " + qualified).fetchone()
            counts.append({
                "schema_name": table["schema_name"],
                "table_name": table["table_name"],
                "row_count": int(result[0]),
            })

    def normalize(items: list[dict[str, Any]]) -> list[dict[str, Any]]:
        return [{k: json_value(v) for k, v in item.items()} for item in items]

    return {
        "database": normalize([database_info])[0],
        "tables": normalize(tables),
        "columns": normalize(columns),
        "primary_keys": normalize(primary_keys),
        "foreign_keys": normalize(foreign_keys),
        "indexes": normalize(indexes),
        "programmable_objects": normalize(programmable_objects),
        "row_counts": counts,
        "totals": {
            "tables": len(tables),
            "columns": len(columns),
            "primary_key_columns": len(primary_keys),
            "foreign_key_columns": len(foreign_keys),
            "indexes": len(indexes),
            "programmable_objects": len(programmable_objects),
            "rows": sum(x["row_count"] for x in counts) if count_rows else None,
        },
    }


def main() -> int:
    parser = argparse.ArgumentParser(
        description="Read-only inventory of restored SQL Server databases"
    )
    parser.add_argument("--database", action="append", required=True,
                        help="نام دیتابیس Restoreشده؛ برای هر دیتابیس یک بار")
    parser.add_argument("--report", required=True, help="مسیر گزارش JSON در فضای امن")
    parser.add_argument("--skip-row-counts", action="store_true",
                        help="فقط ساختار را بخوان؛ شمارش رکوردها انجام نشود")
    args = parser.parse_args()
    connection_string = os.environ.get("MSSQL_CONNECTION_STRING", "")
    if not connection_string:
        raise SystemExit("MSSQL_CONNECTION_STRING تنظیم نشده است")
    if len(set(args.database)) != len(args.database):
        parser.error("نام دیتابیس تکراری است")

    connection = pyodbc.connect(connection_string, autocommit=True, timeout=30)
    try:
        version = connection.cursor().execute("SELECT CAST(SERVERPROPERTY('ProductVersion') AS nvarchar(128))").fetchone()[0]
        report = {
            "project": "digibile/diginilepay",
            "mode": "read-only-source-inventory",
            "generated_at_utc": dt.datetime.now(dt.timezone.utc).isoformat(),
            "sql_server_product_version": version,
            "databases": [],
        }
        for database in args.database:
            result = inventory(connection, database, not args.skip_row_counts)
            report["databases"].append(result)
            print(
                f"{database}: tables={result['totals']['tables']}, "
                f"columns={result['totals']['columns']}, "
                f"foreign_keys={result['totals']['foreign_key_columns']}, "
                f"rows={result['totals']['rows']}",
                flush=True,
            )
        report["status"] = "completed"
        os.makedirs(os.path.dirname(os.path.abspath(args.report)), exist_ok=True)
        with open(args.report, "w", encoding="utf-8") as handle:
            json.dump(report, handle, ensure_ascii=False, indent=2, default=json_value)
        print("INVENTORY_REPORT=" + os.path.abspath(args.report))
        return 0
    finally:
        connection.close()


if __name__ == "__main__":
    sys.exit(main())
