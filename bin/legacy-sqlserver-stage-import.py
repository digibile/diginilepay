#!/usr/bin/env python3
"""Stage SQL Server tables into isolated legacy tables for DiginilePay. No live-table writes."""
from __future__ import annotations
import argparse, datetime as dt, decimal, hashlib, json, os, re, sys, uuid
from typing import Any
try:
    import pyodbc
    import pymysql
except ImportError as exc:
    raise SystemExit("وابستگی نصب نیست: python3 -m pip install pyodbc PyMySQL") from exc

def srcid(v: str) -> str:
    return "[" + v.replace("]", "]]") + "]"

def dstid(v: str) -> str:
    q = chr(96)
    return q + v.replace(q, q + q) + q

def slug(v: str, limit: int) -> str:
    s = re.sub(r"[^a-zA-Z0-9]+", "_", v).strip("_").lower()
    return (s or "x")[:limit]

def target_table(db: str, schema: str, table: str) -> str:
    raw = f"{db}.{schema}.{table}"
    digest = hashlib.sha1(raw.encode("utf-8")).hexdigest()[:8]
    return f"legacy_{slug(db,10)}_{slug(schema,8)}_{slug(table,20)}_{digest}"[:64]

def target_type(c: dict[str, Any]) -> str:
    t, n, p, s = str(c["type"]).lower(), int(c["length"]), int(c["precision"]), int(c["scale"])
    if t in {"nvarchar", "nchar"}:
        z = n // 2 if n >= 0 else -1
        return "LONGTEXT" if z < 0 or z > 16000 else f"{'VARCHAR' if t == 'nvarchar' else 'CHAR'}({max(1,z)})"
    if t in {"varchar", "char"}:
        return "LONGTEXT" if n < 0 or n > 16000 else f"{t.upper()}({max(1,n)})"
    if t in {"text", "ntext", "xml", "geography", "geometry", "hierarchyid", "sql_variant"}: return "LONGTEXT"
    if t in {"varbinary", "binary", "image", "timestamp", "rowversion"}:
        return "LONGBLOB" if n < 0 or n > 16000 or t in {"image","timestamp","rowversion"} else f"{'VARBINARY' if t == 'varbinary' else 'BINARY'}({max(1,n)})"
    if t in {"decimal","numeric"}: return f"DECIMAL({min(max(p,1),65)},{min(s,30)})"
    if t == "money": return "DECIMAL(19,4)"
    if t == "smallmoney": return "DECIMAL(10,4)"
    if t == "bigint": return "BIGINT"
    if t == "int": return "INT"
    if t == "smallint": return "SMALLINT"
    if t in {"tinyint","bit"}: return "TINYINT"
    if t == "float": return "DOUBLE"
    if t == "real": return "FLOAT"
    if t == "date": return "DATE"
    if t == "time": return "TIME(6)"
    if t in {"datetime","smalldatetime"}: return "DATETIME"
    if t == "datetime2": return "DATETIME(6)"
    if t == "uniqueidentifier": return "CHAR(36)"
    if t == "datetimeoffset": return "VARCHAR(40)"
    return "LONGTEXT"

def convert(v: Any, source_type: str) -> Any:
    if v is None: return None
    if isinstance(v, memoryview): return v.tobytes()
    if isinstance(v, uuid.UUID): return str(v)
    if source_type.lower() == "datetimeoffset" and isinstance(v, dt.datetime): return v.isoformat()
    if isinstance(v, (dt.datetime, dt.date, dt.time)): return v
    if isinstance(v, decimal.Decimal): return str(v)
    if isinstance(v, (bytes, bytearray)): return bytes(v)
    return v

def main() -> int:
    ap = argparse.ArgumentParser(description="Import restored SQL Server databases into isolated DiginilePay legacy staging tables")
    ap.add_argument("--source-db", action="append", required=True, help="نام دیتابیس Restoreشده؛ برای هر دیتابیس یک بار")
    ap.add_argument("--batch-size", type=int, default=500)
    ap.add_argument("--replace", action="store_true", help="حذف staging قبلی و ساخت مجدد آن")
    ap.add_argument("--report", required=True, help="مسیر امن گزارش JSON")
    a = ap.parse_args()
    if not 1 <= a.batch_size <= 5000: ap.error("--batch-size باید بین 1 و 5000 باشد")
    mssql = os.environ.get("MSSQL_CONNECTION_STRING","")
    if not mssql: raise SystemExit("MSSQL_CONNECTION_STRING تنظیم نشده است")
    missing = [k for k in ("MYSQL_HOST","MYSQL_DATABASE","MYSQL_USER","MYSQL_PASSWORD") if not os.environ.get(k)]
    if missing: raise SystemExit("متغیرهای MySQL تنظیم نشده‌اند: " + ", ".join(missing))
    src = pyodbc.connect(mssql, autocommit=True, timeout=30)
    dst = pymysql.connect(host=os.environ["MYSQL_HOST"], port=int(os.environ.get("MYSQL_PORT","3306")),
        user=os.environ["MYSQL_USER"], password=os.environ["MYSQL_PASSWORD"],
        database=os.environ["MYSQL_DATABASE"], charset="utf8mb4", autocommit=False,
        connect_timeout=15, read_timeout=300, write_timeout=300)
    run_id = str(uuid.uuid4())
    report = {"project":"digibile/diginilepay","run_id":run_id,"mode":"legacy-staging-only",
        "started_at_utc":dt.datetime.now(dt.timezone.utc).isoformat(),"databases":[],
        "totals":{"tables":0,"source_rows":0,"imported_rows":0,"mismatches":0}}
    try:
        with dst.cursor() as c:
            c.execute("""CREATE TABLE IF NOT EXISTS legacy_import_runs (
                run_id CHAR(36) NOT NULL PRIMARY KEY, started_at DATETIME NOT NULL,
                source_databases JSON NOT NULL, status VARCHAR(24) NOT NULL, report_path VARCHAR(500) NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4""")
            c.execute("""CREATE TABLE IF NOT EXISTS legacy_import_tables (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, run_id CHAR(36) NOT NULL,
                source_database VARCHAR(128) NOT NULL, source_schema VARCHAR(128) NOT NULL,
                source_table VARCHAR(128) NOT NULL, target_table VARCHAR(64) NOT NULL,
                source_rows BIGINT NOT NULL, imported_rows BIGINT NOT NULL, status VARCHAR(24) NOT NULL,
                column_map JSON NOT NULL, UNIQUE KEY uq_legacy_run_table(run_id,target_table),
                KEY ix_legacy_source(source_database,source_schema,source_table)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4""")
            c.execute("INSERT INTO legacy_import_runs VALUES (%s,%s,%s,%s,%s)",
                (run_id,dt.datetime.now(),json.dumps(a.source_db,ensure_ascii=False),"running",a.report))
        dst.commit()
        for db in a.source_db:
            sc = src.cursor()
            sc.execute(f"USE {srcid(db)}")
            sc.execute("""SELECT s.name,t.name FROM sys.tables t JOIN sys.schemas s ON s.schema_id=t.schema_id
                WHERE t.is_ms_shipped=0 ORDER BY s.name,t.name""")
            db_out={"database":db,"tables":[]}
            for schema, table in sc.fetchall():
                name=target_table(db,schema,table)
                mc=src.cursor()
                mc.execute("""SELECT c.column_id,c.name,ty.name,c.max_length,c.precision,c.scale,
                    c.is_nullable,c.is_identity,c.is_computed
                    FROM sys.columns c JOIN sys.types ty ON ty.user_type_id=c.user_type_id
                    JOIN sys.tables t ON t.object_id=c.object_id JOIN sys.schemas s ON s.schema_id=t.schema_id
                    WHERE s.name=? AND t.name=? ORDER BY c.column_id""",(schema,table))
                raw=mc.fetchall()
                cols=[]; used=set()
                for ordinal,col,typ,length,prec,scale,nullable,identity,computed in raw:
                    outcol=str(col) if len(str(col))<=64 and str(col) not in used else f"col_{int(ordinal):04d}"
                    used.add(outcol)
                    cols.append({"ordinal":int(ordinal),"source":str(col),"target":outcol,"source_type":str(typ),
                        "target_type":target_type({"type":typ,"length":length,"precision":prec,"scale":scale}),
                        "nullable":bool(nullable),"identity":bool(identity),"computed":bool(computed)})
                if not cols: continue
                qsrc=f"{srcid(schema)}.{srcid(table)}"
                sc.execute(f"SELECT COUNT_BIG(1) FROM {qsrc}")
                source_count=int(sc.fetchone()[0])
                ddl=", ".join(f"{dstid(x['target'])} {x['target_type']} {'NULL' if x['nullable'] else 'NOT NULL'}" for x in cols)
                with dst.cursor() as c:
                    c.execute("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=%s AND table_name=%s",(os.environ["MYSQL_DATABASE"],name))
                    exists=int(c.fetchone()[0]) > 0
                    if exists and not a.replace: raise RuntimeError(f"جدول staging موجود است؛ برای جایگزینی --replace لازم است: {name}")
                    if exists: c.execute(f"DROP TABLE {dstid(name)}")
                    c.execute(f"CREATE TABLE {dstid(name)} ({ddl}) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4")
                dst.commit()
                selected=", ".join(srcid(x["source"]) for x in cols)
                data_cursor=src.cursor()
                data_cursor.execute(f"SELECT {selected} FROM {qsrc}")
                inscols=", ".join(dstid(x["target"]) for x in cols)
                marks=", ".join(["%s"]*len(cols))
                insert=f"INSERT INTO {dstid(name)} ({inscols}) VALUES ({marks})"
                inserted=0
                while True:
                    batch=data_cursor.fetchmany(a.batch_size)
                    if not batch: break
                    values=[tuple(convert(v,cols[i]["source_type"]) for i,v in enumerate(row)) for row in batch]
                    with dst.cursor() as c: c.executemany(insert,values)
                    dst.commit()
                    inserted+=len(values)
                with dst.cursor() as c:
                    c.execute(f"SELECT COUNT(*) FROM {dstid(name)}")
                    target_count=int(c.fetchone()[0])
                    status="verified" if source_count==inserted==target_count else "mismatch"
                    c.execute("""INSERT INTO legacy_import_tables
                        (run_id,source_database,source_schema,source_table,target_table,source_rows,imported_rows,status,column_map)
                        VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s)""",
                        (run_id,db,schema,table,name,source_count,target_count,status,json.dumps(cols,ensure_ascii=False)))
                dst.commit()
                item={"schema":schema,"table":table,"target_table":name,"source_rows":source_count,
                    "imported_rows":inserted,"target_rows":target_count,"verified":source_count==inserted==target_count,
                    "columns":cols}
                db_out["tables"].append(item)
                report["totals"]["tables"]+=1
                report["totals"]["source_rows"]+=source_count
                report["totals"]["imported_rows"]+=target_count
                if not item["verified"]: report["totals"]["mismatches"]+=1
                print(f"{db}.{schema}.{table}: {source_count} -> {target_count} {status}",flush=True)
            db_out["table_count"]=len(db_out["tables"])
            db_out["row_count"]=sum(x["source_rows"] for x in db_out["tables"])
            report["databases"].append(db_out)
        report["finished_at_utc"]=dt.datetime.now(dt.timezone.utc).isoformat()
        report["status"]="verified" if report["totals"]["mismatches"]==0 else "mismatch"
        with dst.cursor() as c: c.execute("UPDATE legacy_import_runs SET status=%s WHERE run_id=%s",(report["status"],run_id))
        dst.commit()
        os.makedirs(os.path.dirname(os.path.abspath(a.report)),exist_ok=True)
        with open(a.report,"w",encoding="utf-8") as f: json.dump(report,f,ensure_ascii=False,indent=2,default=str)
        print(json.dumps(report["totals"],ensure_ascii=False))
        return 0 if report["status"]=="verified" else 2
    finally:
        src.close()
        dst.close()

if __name__=="__main__":
    sys.exit(main())
