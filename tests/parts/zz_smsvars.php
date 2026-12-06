<?php
declare(strict_types=1);

// متغیرهای دلخواه قالب پیامک (اجرا در محدوده‌ی smoke)
$admin->post('/sms-templates/variables', ['var_label' => 'سایت', 'var_key' => 'name', 'var_value' => 'x']);
check('smsvars: system variable name is reserved', $admin->has('رزرو است'));
$admin->post('/sms-templates/variables', ['var_label' => 'سایت', 'var_key' => 'Bad Key', 'var_value' => 'x']);
check('smsvars: invalid key rejected', $admin->has('حروف کوچک انگلیسی'));
$admin->post('/sms-templates/variables', ['var_label' => 'آدرس سایت', 'var_key' => 'site', 'var_value' => 'https://example.ir']);
$admin->get('/sms-templates?new=1&provider=kavenegar');
check('smsvars: new variable appears as a clickable chip', $admin->has('data-tpl-ph="{site}"') && $admin->has('آدرس سایت') && $admin->has('https://example.ir'));
$admin->post('/sms-templates/variables', ['var_label' => 'تکراری', 'var_key' => 'site', 'var_value' => 'y']);
check('smsvars: duplicate key rejected', $admin->has('قبلاً ساخته شده'));
$admin->post('/sms-templates/new', ['title' => 'با متغیر من', 'provider' => 'kavenegar', 'body' => '{token} عزیز؛ جزئیات در {site} است.', 'vm' => ['token' => 'name']]);
check('smsvars: custom variable usable in a template', pdo()->query("SELECT COUNT(*) FROM sms_templates WHERE title = 'با متغیر من'")->fetchColumn() == 1);
$admin->post('/sms-templates/new', ['title' => 'ناشناخته', 'provider' => 'kavenegar', 'body' => '{token} عزیز؛ جزئیات در {nosuch} است.', 'vm' => ['token' => 'name']]);
check('smsvars: unknown variable still rejected', $admin->has('متغیر نامعتبر'));
$vid = (int) pdo()->query("SELECT id FROM sms_variables WHERE var_key = 'site'")->fetchColumn();
$admin->post('/sms-templates/variables/' . $vid . '/delete', []);
check('smsvars: variable in use cannot be deleted', $admin->has('استفاده شده است') && (int) pdo()->query("SELECT COUNT(*) FROM sms_variables WHERE var_key = 'site'")->fetchColumn() === 1);
$admin->get('/campaigns');
check('smsvars: campaign picker shows the template with the value expanded', $admin->has('جزئیات در https://example.ir است'));

// پترن‌های کد تأیید و نرمال‌سازی شماره در ارسال آزمایشی
$admin->post('/sms-templates/otp', ['sms_otp_template' => 'gen1', 'sms_otp_template_login' => 'login1', 'sms_otp_template_reset' => 'reset1', 'sms_otp_template_register' => 'reg1', 'sms_otp_var' => 'code']);
$admin->get('/sms-templates');
check('otp patterns: saved and shown on the templates page', $admin->has('value="login1"') && $admin->has('value="reset1"') && $admin->has('value="reg1"'));
$admin->post('/sms-templates/otp', ['sms_otp_template_login' => 'bad pattern!', 'sms_otp_var' => 'code']);
check('otp patterns: invalid characters rejected', $admin->has('فقط حروف انگلیسی'));
$admin->post('/sms/accounts/999999/test', ['mobile' => '12']);
check('sms test: invalid number gives the helpful message', $admin->has('معتبر وارد کنید'));

// آپلود تکه‌ای: پارامتر نامعتبر رد می‌شود و صفحه‌ی بروزرسانی توضیح آپلود تکه‌ای/incoming را دارد
$super->get('/updates');
check('updates: page explains chunked upload and incoming folder', $super->has('تکه‌تکه'));
$super->post('/updates/chunk', ['id' => 'bad', 'i' => '0', 'n' => '1']);
check('updates: chunk endpoint rejects invalid input as JSON', $super->has('"ok":false'));
$super->get('/updates');
check('updates: limits card is shown with current PHP values', $super->has('تنظیمات حجم آپلود') && $super->has('upload_max_filesize'));
$super->post('/updates/limits', ['max_mb' => '5000', 'php_upload_mb' => '64', 'memory_mb' => '512', 'exec_s' => '300', 'current_password' => 'wrong-password']);
check('updates: saving limits needs the current password', $super->has('رمز عبور فعلی نادرست'));
