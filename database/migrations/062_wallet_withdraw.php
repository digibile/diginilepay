<?php
declare(strict_types=1);

use App\Core\Database as DB;

// نوع تراکنش کیف پول: ENUM → VARCHAR تا «برداشت» (withdraw) هم پذیرفته شود (SQLite از قبل VARCHAR است)
return static function (): void {
    if (!DB::isSqlite()) {
        DB::exec("ALTER TABLE wallet_transactions MODIFY COLUMN type VARCHAR(20) NOT NULL");
    }
};
