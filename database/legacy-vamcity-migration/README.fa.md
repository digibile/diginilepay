# VamCity → DigiBilePay: ابزار استخراج واقعی ساختار

این ابزار بکاپ واقعی را به‌صورت ایزوله Restore می‌کند و inventory کامل SQL Server را JSON می‌سازد. هیچ دیتابیس موجودی حذف یا جایگزین نمی‌شود.

## پیش‌نیاز و اجرا
PowerShell، ماژول رسمی `SqlServer` (فرمان `Invoke-Sqlcmd`)، دسترسی به SQL Server و مسیر فایل بکاپ از دید سرویس SQL Server.

```powershell
Import-Module SqlServer
.\restore-and-inventory.ps1 -BackupPath "D:\secure\vamcityc_transferDb.bak" -SqlInstance "localhost\SQL2019_ISOLATED" -ExpectedServerName "HOSTNAME\SQL2019_ISOLATED" -ConfirmIsolatedInstance "I_CONFIRM_THIS_IS_AN_ISOLATED_NON_PRODUCTION_SQL_SERVER" -DataDirectory "D:\SqlData\VamCityInventory" -OutputDirectory ".\inventory-output"
```

اسکریپت پیش از هر Restore، SHA256 بکاپ را با مقدار ثبت‌شده تطبیق می‌دهد، هویت دقیق SQL Server را کنترل می‌کند، اجرای SQL Server 2019 یا جدیدتر را الزامی می‌کند و نام دیتابیس داخل header بکاپ را می‌سنجد. پارامتر تأیید صریح نیز باید وارد شود؛ این تأیید جایگزین انتخاب یک میزبان واقعاً ایزوله و غیرعملیاتی نیست. سپس safety gate دیتابیس ایزوله، `RESTORE HEADERONLY`، `RESTORE VERIFYONLY` و `RESTORE FILELISTONLY` اجرا می‌شوند و فقط در صورت خالی بودن نام یکتای `vamcityc_inventory_*` دیتابیس را بازیابی می‌کند. خروجی شامل schema، جدول‌ها و ستون‌ها، نوع داده و identity، default و computed، indexها، کلیدهای PK/FK، محدودیت‌های CHECK، شمارش ردیف‌ها، viewها، procedureها، functionها، triggerها، sequenceها، synonymها، نوع‌های سفارشی و table typeها و metadata کاربران دیتابیس است.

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

این فایل فقط metadata می‌خواند: جدول‌ها، ستون‌ها، نوع داده، شاخص‌ها، کلیدهای خارجی، viewها، triggerها و routineها. محتوای رکوردهای مشتریان یا اطلاعات مالی را استخراج نمی‌کند. مقدار `TABLE_ROWS` در InnoDB تخمینی است و برای تطبیق تعداد دقیق رکوردها کافی نیست.

**مهم:** این فرمان را فقط روی دیتابیس آزمایشی/ایزوله اجرا کنید؛ خروجی metadata را قبل از هر نگاشت بررسی می‌کنیم. دیتابیس عملیاتی را برای این مرحله تغییر ندهید.
