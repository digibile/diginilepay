<?php
declare(strict_types=1);

use App\Core\Database as DB;

// وضعیت تسهیلات: ENUM → VARCHAR تا «لغوشده» (cancelled) پذیرفته شود (SQLite از قبل VARCHAR است)
return static function (): void {
    if (!DB::isSqlite()) {
        DB::exec("ALTER TABLE loans MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'");
    }
};
