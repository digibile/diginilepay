# VamCity → DigiBilePay: ابزار استخراج واقعی ساختار

این ابزار بکاپ واقعی را به‌صورت ایزوله Restore می‌کند و inventory کامل SQL Server را JSON می‌سازد. هیچ دیتابیس موجودی حذف یا جایگزین نمی‌شود.

## پیش‌نیاز و اجرا
PowerShell، ماژول رسمی `SqlServer` (فرمان `Invoke-Sqlcmd`)، دسترسی به SQL Server و مسیر فایل بکاپ از دید سرویس SQL Server.

```powershell
Import-Module SqlServer
.\restore-and-inventory.ps1 -BackupPath "D:\secure\vamcityc_transferDb.bak" -SqlInstance "localhost\SQL2019_ISOLATED" -ExpectedServerName "HOSTNAME\SQL2019_ISOLATED" -ConfirmIsolatedInstance "I_CONFIRM_THIS_IS_AN_ISOLATED_NON_PRODUCTION_SQL_SERVER" -DataDirectory "D:\SqlData\VamCityInventory" -OutputDirectory ".\inventory-output"
```

اسکریپت پیش از هر Restore، SHA256 بکاپ را با مقدار ثبت‌شده تطبیق می‌دهد، هویت دقیق SQL Server را کنترل می‌کند، اجرای SQL Server 2019 یا جدیدتر را الزامی می‌کند و نام دیتابیس داخل header بکاپ را می‌سنجد. پارامتر تأیید صریح نیز باید وارد شود؛ این تأیید جایگزین انتخاب یک میزبان واقعاً ایزوله و غیرعملیاتی نیست. سپس safety gate دیتابیس ایزوله، `RESTORE HEADERONLY`، `RESTORE VERIFYONLY` و `RESTORE FILELISTONLY` اجرا می‌شوند و فقط در صورت خالی بودن نام یکتای `vamcityc_inventory_*` دیتابیس را بازیابی می‌کند. خروجی شامل schema، جدول‌ها و ستون‌ها، نوع داده و identity، default و computed، indexها، کلیدهای PK/FK، محدودیت‌های CHECK، شمارش ردیف‌ها، viewها، procedureها و ماژول‌های CLR، functionها، triggerهای جدول و دیتابیس، sequenceها، synonymها، نوع‌های سفارشی و table typeها، کاربران و نقش‌ها، عضویت نقش‌ها، مجوزهای اعطا/رد/لغو، تنظیمات scoped دیتابیس، فایل‌ها و filegroupها، پارتیشن‌ها، اسمبلی‌ها، XML schema collectionها، Full-Text و وابستگی‌های SQL را نیز ثبت می‌کند. نام extended propertyها ثبت می‌شود اما مقدار متن آن‌ها عمداً استخراج نمی‌شود.

پس از استخراج JSON، اعتبارسنجی ساختاری به‌صورت خودکار اجرا می‌شود. در صورت شکست اعتبارسنجی، دیتابیس ایزوله برای بررسی حفظ می‌شود و هیچ پاک‌سازی خودکاری انجام نمی‌شود.

## آزمون خودکار SQL Server
Workflow ویندوزی، پرس‌وجوی `inventory.sql` را روی یک SQL Server LocalDB موقت با اشیای آزمایشی (جدول، identity، FK، CHECK، view، trigger، routine، sequence، synonym و type سفارشی) اجرا می‌کند و JSON خروجی را اعتبارسنجی می‌کند. این آزمون، صحت ابزار استخراج را روی موتور SQL Server می‌سنجد؛ جایگزین Restore بکاپ واقعی نیست.

## مقایسه ساختار مبدأ و مقصد
پس از تهیه inventory واقعی هر دو پایگاه، فایل `target-inventory.mysql.json.sql` را روی دیتابیس آزمایشی مقصد اجرا کنید تا یک JSON واحد از metadata مقصد بسازد. سپس مقایسه نام‌محور و محافظه‌کارانه را اجرا کنید:

```powershell
.\\compare-inventories.ps1 -SourceInventoryPath ".\\inventory-output\\vamcityc_inventory_YYYYMMDD_HHMMSS.inventory.json" -TargetInventoryPath ".\\target-inventory.json" -ReportPath ".\\comparison-report.json"
```

این ابزار فقط تطبیق دقیق نام جدول و ستون را به‌عنوان «نامزد بررسی» گزارش می‌کند؛ هیچ نگاشت خودکار، تبدیل نوع داده یا انتقال داده انجام نمی‌دهد. هر نامزد نیازمند بررسی معنایی و تأیید انسانی است. نام متفاوت به‌معنی نبود رابطه نیست و نام یکسان نیز به‌معنی یکسان بودن معنا یا قواعد مالی نیست.

## مرحله تبدیل
ساختار واقعی VamCity باید از inventory استخراج و با schema واقعی مقصد DigiBilePay تطبیق داده شود. نگاشت از روی حدس مجاز نیست؛ مخصوصاً برای شناسه‌ها، پرونده‌ها، اقساط، پرداخت‌ها و مبالغ مالی. پس از inventory و تأیید نگاشت‌ها، importer تراکنشی ساخته می‌شود.

**امنیت:** فایل BAK و inventory حساس‌اند؛ آن‌ها را در GitHub عمومی یا artifact عمومی قرار ندهید.


## اعتبارسنجی inventory
پس از Restore، فایل JSON را با اسکریپت اعتبارسنجی محلی بررسی کنید:

```powershell
.\validate-inventory.ps1 -InventoryPath ".\inventory-output\vamcityc_inventory_YYYYMMDD_HHMMSS.inventory.json" -ReportPath ".\inventory-output\validation.json"
```

این بررسی نام دیتابیس ایزوله، وجود بخش‌های ضروری inventory، یکتایی جدول‌ها، وجود ستون‌ها، شمارش ردیف‌ها و ارجاع جداول در کلیدهای خارجی را کنترل می‌کند. گزارش فقط در مسیر محلی تولید می‌شود. در صورت وجود خطا، مرحله نگاشت و انتقال نباید شروع شود.

## برداشت ساختار مقصد DigiBilePay
برای اینکه نگاشت فقط بر اساس ساختار واقعی هر دو طرف انجام شود، فایل `target-inventory.mysql.sql` را روی دیتابیس آزمایشی مقصد اجرا کنید:

```bash
mysql --default-character-set=utf8mb4 -h DB_HOST -u DB_USER -p DB_NAME < target-inventory.mysql.sql
```

فایل متنی، metadata جدول‌ها، ستون‌ها، نوع داده، شاخص‌ها، کلیدهای خارجی، viewها، triggerها و routineها را در چند result set گزارش می‌کند. فایل JSON نیز همه همین بخش‌های ساختاری به‌علاوه charset و collation را در یک سند JSON برمی‌گرداند تا مقایسه ماشینی دقیق‌تر باشد. هیچ‌کدام محتوای رکوردهای مشتریان یا اطلاعات مالی را استخراج نمی‌کنند. مقدار `TABLE_ROWS` در InnoDB تخمینی است و برای تطبیق تعداد دقیق رکوردها کافی نیست.

**مهم:** این فرمان را فقط روی دیتابیس آزمایشی/ایزوله اجرا کنید؛ خروجی metadata را قبل از هر نگاشت بررسی می‌کنیم. دیتابیس عملیاتی را برای این مرحله تغییر ندهید.


## اجرای امن بکاپ واقعی از GitHub Actions

فایل workflow با نام `.github/workflows/vamcity-real-backup-inventory.yml` برای اجرای دستی روی Windows runner آماده شده است. این workflow:
- لینک خصوصی بکاپ را فقط از Actions Secret با نام `VAMCITY_BACKUP_URL` می‌خواند؛ لینک را در ورودی دستی workflow یا log قرار ندهید.
- SHA256 ثابت بکاپ را قبل از Restore کنترل می‌کند.
- یک LocalDB تازه و موقت می‌سازد و Restore را فقط در همان instance انجام می‌دهد.
- inventory و گزارش اعتبارسنجی را با کلید عمومی RSA متعلق به شما رمزنگاری می‌کند.
- فقط فایل رمزنگاری‌شده را برای ۳ روز به‌عنوان artifact نگه می‌دارد؛ BAK و inventory متنی upload نمی‌شوند و در پایان پاک‌سازی runner اجرا می‌شود.

### آماده‌سازی کلید رمزنگاری روی دستگاه خودتان

با PowerShell 7، در یک پوشه خصوصی اجرا کنید:

```powershell
./create-inventory-recipient-key.ps1 -OutputDirectory "$HOME/vamcity-key"
```

فایل `vamcity-inventory-recipient.private.pem` را فقط نزد خود نگه دارید و هرگز به GitHub ندهید. محتوای فایل public را Base64 کنید:

```powershell
$pub = Get-Content "$HOME/vamcity-key/vamcity-inventory-recipient.public.pem" -Raw
[Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($pub))
```

خروجی Base64 را در Repository Settings → Secrets and variables → Actions → Variables با نام `VAMCITY_INVENTORY_RSA_PUBLIC_KEY_B64` ذخیره کنید. لینک HTTPS خصوصی و کوتاه‌عمر فایل BAK را در همان بخش، این بار در **Secrets** با نام `VAMCITY_BACKUP_URL` ذخیره کنید. لینک باید مستقیماً فایل را برگرداند و تا پایان اجرای workflow معتبر باشد.

برای جلوگیری از merge زودهنگام PR، workflow علاوه بر `workflow_dispatch`، روی push به branch توسعه نیز trigger می‌شود. پس از ذخیره هر دو مقدار بالا، یک commit جدید روی همین branch اجرای ایزوله را آغاز می‌کند. اگر مقدارها هنوز تنظیم نشده باشند، preflight با موفقیت تمام می‌شود و job مربوط به Restore را Skip می‌کند؛ هیچ دانلود یا Restore انجام نمی‌شود. اجرای دستی از تب Actions همچنان فقط وقتی ممکن است که فایل workflow در default branch موجود باشد. برای این پروژه فعلاً از trigger خودکار branch استفاده می‌کنیم و PR را Draft نگه می‌داریم.

پس از اجرای موفق، artifact با نام `vamcity-encrypted-inventory` را دریافت کنید و روی دستگاهی که private key در آن نگهداری می‌شود، رمزگشایی کنید:

```powershell
./decrypt-inventory.ps1 -EncryptedBundlePath "./vamcity-inventory.encrypted.json" -RsaPrivateKeyPemPath "$HOME/vamcity-key/vamcity-inventory-recipient.private.pem" -OutputDirectory "./vamcity-inventory-decrypted"
```

این artifact فقط metadata ساختاری و گزارش اعتبارسنجی دارد، نه ردیف‌های مشتری یا تراکنش‌ها. با این حال نام schemaها و جدول‌ها می‌توانند اطلاعات داخلی باشند؛ artifact را فقط با حساب‌های مجاز به اشتراک بگذارید.


## مرز پوشش inventory و موارد خارج از فایل BAK

این گزارش metadata داخل خود دیتابیس را استخراج می‌کند؛ فایل BAK دیتابیس به‌تنهایی جایگزین پشتیبان سطح سرور نیست. موارد زیر باید جداگانه از سرور مبدأ و با دسترسی مجاز بررسی شوند و از روی BAK قابل اثبات کامل نیستند:
- SQL Server Agent jobs، schedules، operators، alerts و job history (در دیتابیس msdb سرور هستند).
- Server logins، server roles، server-level permissions، credentials، linked servers، endpoints و تنظیمات instance.
- فایل‌های کلید خصوصی/رمزها و مقادیر حساس؛ ابزار عمداً محتوای رکوردهای عملیاتی و مقدار extended propertyها را استخراج نمی‌کند.
- تنظیمات سرویس‌های بیرونی مانند درگاه، پیامک، ایمیل، فضای فایل و سرویس‌های ثالث؛ ممکن است فقط بخشی از ارجاع آن‌ها در metadata یا داده‌های تنظیمات برنامه باشد و نیازمند بررسی جداگانه است.

بنابراین عنوان «کامل» در مرحله اول فقط پس از Restore موفق، اعتبارسنجی همه بخش‌های الزامی، بازبینی هشدارهای تعریف‌های رمزگذاری‌شده و تکمیل چک‌لیست جداگانه سطح سرور قابل استفاده است.
