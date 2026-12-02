<?php
declare(strict_types=1);

// ساخت داده اولیه سیستمی: شرکت مادر، برند دیجی بایل پی و دو کاربر مدیر با رمز تصادفی (فقط یک‌بار چاپ می‌شود).
require dirname(__DIR__) . '/app/bootstrap.php';

$out = \App\Services\InitialSeed::run();
if ($out === null) {
    fwrite(STDERR, "Refusing to seed: companies already exist.\n");
    exit(1);
}

echo "Seed complete. Save these passwords now; they are not stored in clear text:\n";
foreach ($out as $u => $p) {
    echo "  $u : $p\n";
}
