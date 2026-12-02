<?php /** @var int $cid @var string $appUrl @var string $hook @var string $pbxHost @var string $did @var string $pbx @var string $agi @var bool $secretSet @var bool $on @var string $human */
$host = $pbxHost !== '' ? $pbxHost : 'PBX-ADDRESS';
$didv = $did !== '' ? $did : 'YOUR-DID';
$dial = $human !== '' ? $human : '';
?>
<section class="card">
    <div class="card__head"><h2>راهنمای نصب تلفن هوشمند (VoIP / SIP)</h2><a class="btn btn--ghost btn--sm" href="/voice-calls" data-keep-label>گزارش تماس‌ها</a></div>
    <p>معماری: مشتری به شماره‌ی شرکت زنگ می‌زند ← خط SIP شما به مرکز تلفن (Asterisk، FreePBX، Issabel…) می‌رسد ← یک اسکریپت کوچک (AGI) صدای مشتری را ضبط و به سامانه می‌فرستد ← سامانه گفتار را به متن تبدیل می‌کند، اپراتور هوشمند پاسخ می‌نویسد و به صدا تبدیل می‌کند ← مرکز تلفن صدا را پخش می‌کند. کل گفتگو در «گزارش تماس‌ها» می‌ماند.</p>
    <ul class="voice-check">
        <li><?= $on ? '✔' : '✖' ?> پاسخگوی صوتی در تنظیمات فعال باشد (حالت اپراتور «پاسخ می‌دهد»).</li>
        <li><?= $secretSet ? '✔' : '✖' ?> «توکن امنیتی وب‌هوک» در تنظیمات ثبت شده باشد.</li>
        <li><?= $appUrl !== '' ? '✔' : '✖' ?> <code class="ltr">APP_URL</code> در فایل <code class="ltr">.env</code> با https معتبر تنظیم شده باشد (مرکز تلفن باید به آن برسد).</li>
        <li>✔ سرویس گفتار به متن و متن به گفتار (تب «هوش مصنوعی») تنظیم و آزمون شده باشد.</li>
    </ul>
</section>

<section class="card">
    <div class="card__head"><h2>۱) خط SIP و شماره</h2></div>
    <p>از یک ارائه‌دهنده‌ی خط تلفن اینترنتی (SIP Trunk) شماره‌ی ورودی (DID) بگیرید و این اطلاعات را بخواهید: آدرس سرور SIP، نام کاربری، رمز و پورت. رمز خط را فقط در مرکز تلفن بگذارید، نه در این سامانه. نمونه‌ی پیکربندی PJSIP در <code class="ltr">/etc/asterisk/pjsip_custom.conf</code> (FreePBX: از «Connectivity ← Trunks» همین موارد را وارد کنید):</p>
    <pre class="voice-code ltr" dir="ltr"><code>[dbp-trunk]
type=registration
outbound_auth=dbp-trunk
server_uri=sip:SIP-PROVIDER-HOST
client_uri=sip:USERNAME@SIP-PROVIDER-HOST
retry_interval=60

[dbp-trunk]
type=auth
auth_type=userpass
username=USERNAME
password=PASSWORD-FROM-PROVIDER

[dbp-trunk]
type=aor
contact=sip:SIP-PROVIDER-HOST

[dbp-trunk]
type=endpoint
context=from-dbp-trunk
disallow=all
allow=alaw,ulaw
outbound_auth=dbp-trunk
aors=dbp-trunk
direct_media=no

[dbp-trunk]
type=identify
endpoint=dbp-trunk
match=SIP-PROVIDER-HOST</code></pre>
    <p class="hint">کدک alaw/ulaw برای کیفیت تلفنی کافی است. اگر پشت NAT هستید <code class="ltr">rtp_symmetric=yes</code> و <code class="ltr">force_rport=yes</code> را به endpoint اضافه کنید.</p>
</section>

<section class="card">
    <div class="card__head"><h2>۲) نصب اسکریپت پل (AGI)</h2></div>
    <p>روی سرور مرکز تلفن، اگر مرکز تلفن و این سامانه روی یک سرور نیستند، پوشه‌ی <code class="ltr">bin/voice-agi.php</code> را کپی کنید. نیازمندی‌ها: <code class="ltr">php-cli</code>، <code class="ltr">php-curl</code> و یکی از <code class="ltr">ffmpeg</code> یا <code class="ltr">sox</code> (برای تبدیل mp3 پاسخ به wav ۸کیلوهرتز).</p>
    <pre class="voice-code ltr" dir="ltr"><code># نصب نیازمندی‌ها (Debian/Ubuntu)
apt install php-cli php-curl ffmpeg

# فایل توکن (همان «توکن امنیتی وب‌هوک» در تنظیمات؛ فقط خواندنی برای کاربر asterisk)
echo -n 'YOUR-WEBHOOK-TOKEN' &gt; /etc/asterisk/dbp-voice.token
chown asterisk:asterisk /etc/asterisk/dbp-voice.token
chmod 640 /etc/asterisk/dbp-voice.token

# اسکریپت AGI
chmod 755 <?= e($agi) ?>
</code></pre>
</section>

<section class="card">
    <div class="card__head"><h2>۳) Dialplan (مسیر تماس ورودی)</h2></div>
    <p>در <code class="ltr">/etc/asterisk/extensions_custom.conf</code> (FreePBX و Issabel هم از همین فایل پشتیبانی می‌کنند) این بخش را بگذارید و سپس <code class="ltr">asterisk -rx "dialplan reload"</code> را اجرا کنید:</p>
    <pre class="voice-code ltr" dir="ltr"><code>[from-dbp-trunk]
exten =&gt; _X.,1,NoOp(DBP voice agent - DID <?= e($didv) ?>)
 same =&gt; n,Set(DBP_TRANSFER=)
 same =&gt; n,AGI(<?= e($agi) ?>,<?= e($hook) ?>)
 same =&gt; n,GotoIf($["${DBP_TRANSFER}" = ""]?end)
 same =&gt; n,Dial(PJSIP/${DBP_TRANSFER}@dbp-trunk,45)
 same =&gt; n(end),Hangup()
<?php if ($dial !== ''): ?>
; شماره‌ی اپراتور انسانی تنظیم‌شده: <?= e($dial) ?>
<?php endif; ?></code></pre>
    <p><strong>FreePBX / Issabel:</strong> در «Admin ← Custom Destinations» یک مقصد با Target <code class="ltr">from-dbp-trunk,s,1</code> (با یک exten <code class="ltr">s</code> مشابه بالا) بسازید، سپس در «Connectivity ← Inbound Routes» برای DID <code class="ltr"><?= e($didv) ?></code> مقصد را روی همان Custom Destination بگذارید و Apply Config بزنید.</p>
</section>

<section class="card">
    <div class="card__head"><h2>۴) آدرس وب‌هوک و امنیت</h2></div>
    <p>آدرس وب‌هوک این شرکت (فقط https در محیط عملیاتی):</p>
    <p class="ltr voice-url" dir="ltr"><code><?= e($hook) ?></code></p>
    <ul>
        <li>مرکز تلفن باید به این آدرس دسترسی خروجی https داشته باشد؛ هیچ پورتی از سامانه‌ی شما برای تلفن باز نمی‌شود.</li>
        <li>هر درخواست با هدر <code class="ltr">Authorization: Bearer &lt;توکن&gt;</code> احراز می‌شود؛ توکن غلط ثبت و محدود می‌شود.</li>
        <li>پورت‌های SIP (۵۰۶۰) و RTP (۱۰۰۰۰–۲۰۰۰۰ UDP) مرکز تلفن را فقط برای IP ارائه‌دهنده‌ی خط در فایروال باز کنید؛ باز بودن عمومی SIP سرور را هدف کلاهبرداری تلفنی می‌کند.</li>
        <li>سقف نوبت گفتگو و انتقال به اپراتور انسانی را در تب «تلفن» تنظیم کنید.</li>
    </ul>
</section>

<section class="card">
    <div class="card__head"><h2>۵) آزمون و عیب‌یابی</h2></div>
    <ol>
        <li>در تب «تلفن» دکمه‌ی «آزمون گفتار ↔ متن» را بزنید (بدون مرکز تلفن هم کار می‌کند).</li>
        <li>با شبیه‌ساز (فقط محیط توسعه) یا یک تماس آزمایشی از موبایل خودتان، گفتگو را امتحان کنید؛ نتیجه در «گزارش تماس‌ها» می‌آید.</li>
        <li>خطای <code class="ltr">401</code>: توکن در فایل <code class="ltr">/etc/asterisk/dbp-voice.token</code> با تنظیمات یکی نیست. <code class="ltr">403</code>: پاسخگوی صوتی در تنظیمات فعال نیست. <code class="ltr">415</code>: فرمت صدا نامعتبر.</li>
        <li>صدا پخش نمی‌شود: <code class="ltr">ffmpeg</code> نصب نیست یا <code class="ltr">/tmp</code> برای کاربر asterisk قابل نوشتن نیست. لاگ: <code class="ltr">asterisk -rvvv</code> و <code class="ltr">storage/logs</code> سامانه.</li>
        <li>گفتار فارسی ناقص تشخیص داده می‌شود: مدل گفتار به متن و زبان (تب «تلفن») را بررسی کنید؛ صدای تلفنی ۸کیلوهرتز دقت را کم می‌کند.</li>
    </ol>
    <div class="notice notice--warning"><strong>صادقانه:</strong> اسکریپت AGI، پیکربندی‌های بالا و اتصال گفتار با Asterisk و سرویس واقعی در محیط توسعه آزمون نشده‌اند (فقط پروتکل وب‌هوک و اپراتور در شبیه‌ساز آزمون شده). پیش از استفاده‌ی عملیاتی روی یک داخلی آزمایشی امتحان کنید.</div>
    <div class="notice notice--warning"><strong>حقوقی:</strong> ضبط مکالمه را پیش از ضبط به مشتری اعلام کنید (متن اعلام در تنظیمات است) و مدت نگهداری فایل را کوتاه نگه دارید.</div>
</section>

<section class="card">
    <h2>وقتی خطوط روی سرور ارائه‌دهنده (مثلاً نواتل) است و می‌خواهید اپراتور هوشمند جواب بدهد</h2>
    <p>خطوط شما روی مرکز تلفن ارائه‌دهنده می‌مانند. از ارائه‌دهنده می‌خواهید تماس ورودی را (همیشه، یا وقتی کارشناس تا چند ثانیه جواب نداد، یا در ساعات غیرکاری) به یک آدرس SIP روی سرور شما <strong>تحویل</strong> بدهد. سرور شما (Asterisk) تماس را می‌گیرد، اپراتور هوشمند جواب می‌دهد و در صورت نیاز به شماره‌ی انسانی منتقل می‌کند. این‌طور نیازی به ثبت (Register) خط روی سرور شما نیست و گوشی و اپ فعلی دست‌نخورده می‌مانند.</p>
    <ol>
        <li>روی سرور لینوکسی (Debian 12 / Ubuntu 22.04+ با IP ثابت، ترجیحاً داخل ایران) به‌جای مراحل دستی بخش‌های ۱ تا ۳، اسکریپت <code class="ltr">bin/install-voice-pbx.sh</code> را اجرا کنید: <code class="ltr">sudo bash install-voice-pbx.sh --webhook 'آدرس وب‌هوک بالا' --provider-ip IP-ارائه‌دهنده --token 'توکن' [--human شماره]</code> (با <code class="ltr">--dry-run</code> فقط نشان می‌دهد چه می‌کند؛ فایل‌های قبلی را پشتیبان می‌گیرد و ufw را فعال نمی‌کند). فایل <code class="ltr">bin/voice-agi.php</code> را کنار آن بگذارید یا با <code class="ltr">--agi-source</code> مسیرش را بدهید.</li>
        <li>از پشتیبانی ارائه‌دهنده بخواهید: برای شماره‌ی مورد نظر، مقصد تماس را روی <code class="ltr">sip:&lt;شماره&gt;@IP-سرور-شما:5060</code> بگذارد (Call Forward / مقصد خارجی SIP / ترانک به مرکز دیگر). متن آماده‌ی درخواست را از دستیار بخواهید.</li>
        <li>در <code class="ltr">/etc/asterisk/pjsip_custom.conf</code> به‌جای بخش ثبت‌نام (Register) بالا، پذیرش بر اساس IP ارائه‌دهنده:
<pre class="ltr"><code>[provider-in]
type=endpoint
context=from-dbp-trunk
disallow=all
allow=alaw,ulaw
direct_media=no
rtp_symmetric=yes
force_rport=yes
aors=provider-in

[provider-in]
type=aor
contact=sip:PROVIDER-SERVER-IP:5060

[provider-in]
type=identify
endpoint=provider-in
match=PROVIDER-SERVER-IP</code></pre>
            آدرس <code class="ltr">PROVIDER-SERVER-IP</code> را ارائه‌دهنده می‌دهد (IP که تماس از آن می‌آید). dialplan بخش ۳ همان <code class="ltr">from-dbp-trunk</code> است؛ فقط در خط Dial به‌جای <code class="ltr">@dbp-trunk</code> بنویسید <code class="ltr">@provider-in</code> (انتقال به انسان فقط وقتی کار می‌کند که ارائه‌دهنده تماس خروجی از IP سرور شما را بپذیرد؛ از او بپرسید).</li>
        <li>فایروال: پورت ۵۰۶۰ و بازه‌ی RTP (۱۰۰۰۰–۲۰۰۰۰ UDP) را فقط برای IP ارائه‌دهنده باز کنید.</li>
        <li>اگر تماس مستقیم نیامد: <code class="ltr">asterisk -rvvv</code> و <code class="ltr">pjsip set logger on</code> را ببینید؛ علت معمول IP نادرست در <code class="ltr">match</code> یا بسته‌بودن فایروال است.</li>
    </ol>
    <p class="hint">اگر ارائه‌دهنده‌ی شما وب‌هوک یا API تماس دارد، نیازی به Asterisk نیست؛ رویدادها را مستقیم به آدرس وب‌هوک بالا بفرستد (فرمت در راهنمای اتصال مرکز تلفن).</p>
</section>
<section class="card">
    <h2>اگر ارائه‌دهنده تحویل SIP به سرور شما را نمی‌دهد</h2>
    <p>به ترتیب این راه‌ها را امتحان کنید:</p>
    <ol>
        <li><strong>داخلی SIP جدید + فوروارد:</strong> از ارائه‌دهنده یک داخلی (حساب SIP با آدرس سرور، نام کاربری و رمز) بخواهید و تماس خط را (همیشه، یا در حالت بی‌پاسخ/اشغال) به همان داخلی فوروارد کند. Asterisk شما مثل یک گوشی روی آن داخلی ثبت می‌شود و تماس را می‌گیرد. نصب: <code class="ltr">export DBP_SIP_PASS='رمز'; sudo -E bash install-voice-pbx.sh --webhook '…' --token '…' --sip-server sip.provider.ir --sip-user 1234</code> (به‌جای <code class="ltr">--provider-ip</code>). داخلی را جدا از گوشی فعلی بگیرید تا ثبت هم‌زمان مشکل نسازد.</li>
        <li><strong>شماره‌ی جدید از ارائه‌دهنده‌ی دیگر:</strong> یک ترانک SIP/شماره‌ی ورودی از شرکتی بگیرید که ثبت یا تحویل SIP می‌دهد و همان شماره را مخصوص «پشتیبانی هوشمند» اعلام کنید؛ خط فعلی دست‌نخورده می‌ماند.</li>
        <li><strong>خط فعلی ← شماره‌ی جدید:</strong> اگر فقط فوروارد به شماره‌ی عادی را می‌دهند، آن را به شماره‌ی ورودی راه ۲ فوروارد کنید (هزینه‌ی تماس فوروارد را از ارائه‌دهنده بپرسید).</li>
        <li><strong>تا آن زمان:</strong> پشتیبانی هوشمند متنی (پیامک، تیکت و نظرسنجی) و صف پیگیری همین حالا کار می‌کنند.</li>
    </ol>
    <p class="hint">هر راهی که پیش بروید، همین سامانه و اسکریپت نصب بدون تغییر کار می‌کنند؛ فقط نحوه‌ی رسیدن تماس به Asterisk فرق می‌کند.</p>
</section>
<section class="card">
    <h2>تلفن نرم‌افزاری درون مرورگر (WebRTC)</h2>
    <p>کارکنان با میکروفون مرورگر از صفحه‌ی <a href="/softphone">تلفن نرم‌افزاری</a> تماس می‌گیرند و پاسخ می‌دهند. این بخش با مرکز تلفن واقعی در محیط توسعه آزمون نشده؛ پس از نصب یک تماس آزمایشی بگیرید.</p>
    <ol>
        <li>در Asterisk، <code class="ltr">http.conf</code> را با TLS فعال کنید (<code class="ltr">tlsenable=yes</code>، <code class="ltr">tlsbindaddr=0.0.0.0:8089</code>، گواهی معتبر دامنه). گواهی خودامضا در مرورگر کار نمی‌کند.</li>
        <li>یک داخلی PJSIP برای WebRTC بسازید: <code class="ltr">transport=transport-wss</code> (<code class="ltr">protocol=wss</code>)، <code class="ltr">webrtc=yes</code>، <code class="ltr">media_encryption=dtls</code>، <code class="ltr">ice_support=yes</code>، <code class="ltr">rtcp_mux=yes</code>، <code class="ltr">use_avpf=yes</code>، <code class="ltr">allow=opus,ulaw</code>.</li>
        <li>پورت‌های ۸۰۸۹ (TCP) و بازه‌ی RTP (۱۰۰۰۰–۲۰۰۰۰ UDP) را در فایروال باز کنید؛ پشت NAT سرور STUN بدهید.</li>
        <li>در «تنظیمات ارتباطات ← تلفن و پاسخگوی صوتی ← تلفن نرم‌افزاری» آدرس <code class="ltr">wss://دامنه:8089/ws</code>، دامنه، داخلی و رمز را بگذارید.</li>
        <li>روی سرور: <code class="ltr">php bin/fetch-sipjs.php</code> (یا فایل UMD کتابخانه‌ی sip.js را دستی در <code class="ltr">public/assets/vendor/sip.min.js</code> بگذارید و SHA-256 را با منبع رسمی مقایسه کنید).</li>
        <li>مجوز «استفاده از تلفن نرم‌افزاری» را به نقش‌های لازم بدهید.</li>
    </ol>
    <p class="hint">رمز داخلی فقط پس از ورود و برای کاربر مجاز در پاسخ بدون‌کش <code class="ltr">/softphone/config</code> می‌آید و در HTML نیست. CSP همین صفحه فقط اتصال به WSS تنظیم‌شده را اضافه می‌کند.</p>
</section>
