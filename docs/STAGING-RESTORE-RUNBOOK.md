# راهنمای بازیابی پشتیبان کامل در محیط آزمایشی

> این دستورالعمل فقط برای محیط جداگانه‌ی staging/restore است. هیچ‌یک از فرمان‌ها را با مسیر، نام دیتابیس یا اعتبارنامه‌ی production اجرا نکنید. بازیابی روی production خودکار یا توصیه نمی‌شود.

## ۱. آماده‌سازی و کنترل آرشیو

فایل ZIP و فایل هم‌نام `.sha256` را به یک ماشین آزمایشی منتقل کنید. مسیر نمونه را با مسیر واقعی جایگزین کنید:

```bash
set -euo pipefail
ARCHIVE="/srv/restore-input/full-YYYYMMDD-HHMMSS-abcdef.zip"
WORK="/srv/diginilepay-restore"

test -f "$ARCHIVE"
test -f "$ARCHIVE.sha256"
cd "$(dirname "$ARCHIVE")"
sha256sum -c "$(basename "$ARCHIVE").sha256"
unzip -t "$ARCHIVE"
```

## ۲. بررسی manifest و هش تمام فایل‌ها پیش از استخراج

اسکریپت زیر فقط آرشیو را می‌خواند؛ مسیرهای مطلق، مسیرهای دارای `..`، ورودی تکراری، symlink و هر اختلاف اندازه/هش را رد می‌کند:

```bash
python3 - "$ARCHIVE" <<'PY'
import hashlib, json, pathlib, stat, sys, zipfile

archive = pathlib.Path(sys.argv[1])
with zipfile.ZipFile(archive) as z:
    names = z.namelist()
    if len(names) != len(set(names)):
        raise SystemExit("ورودی تکراری در ZIP")
    if "backup-manifest.json" not in names:
        raise SystemExit("backup-manifest.json موجود نیست")
    manifest = json.loads(z.read("backup-manifest.json"))
    entries = manifest.get("files")
    if not isinstance(entries, list):
        raise SystemExit("فهرست files در manifest معتبر نیست")
    expected = {"backup-manifest.json"}
    for item in entries:
        name = item.get("path", "")
        p = pathlib.PurePosixPath(name)
        if not name or p.is_absolute() or ".." in p.parts or "\\" in name:
            raise SystemExit(f"مسیر ناامن در manifest: {name!r}")
        if name in expected:
            raise SystemExit(f"مسیر تکراری در manifest: {name}")
        expected.add(name)
        info = z.getinfo(name)
        mode = (info.external_attr >> 16) & 0xFFFF
        if stat.S_ISLNK(mode):
            raise SystemExit(f"symlink در آرشیو: {name}")
        data = z.read(name)
        if len(data) != int(item.get("bytes", -1)):
            raise SystemExit(f"اندازه نامعتبر: {name}")
        if hashlib.sha256(data).hexdigest() != item.get("sha256"):
            raise SystemExit(f"SHA-256 نامعتبر: {name}")
    if set(names) != expected:
        raise SystemExit("ورودی‌های ZIP با manifest یکسان نیستند")
print(f"OK: {len(entries)} فایل با manifest تطبیق داده شد")
print("Application version:", manifest.get("application_version", "unknown"))
print("Database:", manifest.get("database", {}).get("path", "unknown"))
PY
```

## ۳. استخراج در مسیر مستقل

فقط پس از موفقیت همه‌ی کنترل‌ها:

```bash
test ! -e "$WORK"
install -d -m 0750 "$WORK"
unzip -q "$ARCHIVE" -d "$WORK"
gzip -t "$WORK/database/database.sql.gz"
test -s "$WORK/backup-manifest.json"
```

اگر مسیر مقصد از قبل وجود دارد، آن را پاک نکنید؛ یک مسیر جدید و خالی انتخاب کنید.

## ۴. بازگرداندن تنظیمات محرمانه

آرشیو عمداً شامل `.env`، `APP_KEY`، `storage/app.key`، کلیدهای خصوصی و گواهی‌ها نیست. آن‌ها را فقط از مخزن امن سازمانی به نسخه‌ی staging برگردانید. کلیدها را در Git، تیکت، پیام یا همین فایل راهنما قرار ندهید.

برای staging از اعتبارنامه‌ها، دامنه‌ها، callbackها و کلیدهای جداگانه استفاده کنید. اتصال پیامک و درگاه واقعی را تا پایان آزمون غیرفعال نگه دارید یا به sandbox تغییر دهید.

## ۵. بازیابی دیتابیس در دیتابیس جداگانه

### MySQL / MariaDB

نام دیتابیس نمونه را با نامی مخصوص staging جایگزین کنید. آن را با دیتابیس production یکی نگذارید:

```bash
mysql -u root -p -e "CREATE DATABASE diginilepay_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gzip -dc "$WORK/database/database.sql.gz" | mysql -u root -p diginilepay_restore
```

رمز فقط در prompt وارد شود؛ آن را به‌صورت آرگومان فرمان یا داخل history قرار ندهید. کاربر دیتابیس staging باید فقط به همین دیتابیس دسترسی داشته باشد.

### SQLite

در صورتی که نسخه‌ی staging از SQLite استفاده می‌کند و ابزار `sqlite3` نصب است:

```bash
install -d -m 0750 "$WORK/var"
gzip -dc "$WORK/database/database.sql.gz" | sqlite3 "$WORK/var/diginilepay-restore.sqlite"
```

مسیر دیتابیس را در تنظیمات staging به همین فایل جداگانه متصل کنید.

## ۶. اجرای staging و آزمون پذیرش

1. نسخه‌ی PHP و افزونه‌های موردنیاز را مطابق محیط برنامه نصب کنید.
2. ریشه‌ی برنامه را از مسیر استخراج‌شده به یک vhost یا کانتینر staging مستقل متصل کنید؛ DocumentRoot و تنظیمات وب‌سرور را با production مشترک نکنید.
3. مالکیت و مجوز فایل‌ها را برای کاربر سرویس staging تنظیم کنید؛ فایل‌های محرمانه نباید قابل‌خواندن عمومی باشند.
4. اتصال دیتابیس را بررسی و نسخه‌ی برنامه را با `app/Core/Version.php` و مقدار `application_version` در manifest تطبیق دهید.
5. صفحه‌ی ورود، داشبورد، فایل‌های آپلود، پیوست‌ها، صوت و مسیرهای اصلی را بررسی کنید.
6. گزارش‌ها، صف پیامک، jobها، callbackهای پرداخت، آپلود و دانلود، و عملیات به‌روزرسانی را بدون ارسال پیامک یا تراکنش واقعی آزمایش کنید.
7. خطاهای PHP، وب‌سرور و دیتابیس را بررسی کنید. فقط پس از موفقیت همه‌ی آزمون‌ها، نتیجه‌ی بازیابی را ثبت کنید.

## ۷. محدودیت‌ها و نکات مهم

- این روش یک بازیابی آزمایشی است؛ جایگزین برنامه‌ی Disaster Recovery یا نسخه‌ی پشتیبان مستقل از ماشین/دیسک نیست.
- پشتیبان کامل شامل فایل‌های برنامه، فایل‌های داده‌ی انتخاب‌شده و dump دیتابیس است، اما اسرار و تنظیمات محیطی را باید جداگانه بازیابی کرد.
- dump دیتابیس از جدول‌های پایه و داده‌های آن‌ها ساخته می‌شود؛ پیش از اتکا، وجود و بازیابی هر view، trigger، routine، event یا ساختار اختصاصی دیتابیس را در سامانه‌ی واقعی جداگانه کنترل کنید.
- مهاجرت‌های دیتابیس را روی دیتابیس staging اجرا و نتیجه را ثبت کنید؛ rollback فایل‌های برنامه لزوماً migration را معکوس نمی‌کند.
- تا پایان آزمون، هیچ فایل یا دیتابیسی از production را با خروجی staging جایگزین نکنید.
