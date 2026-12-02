<?php
declare(strict_types=1);

namespace App\Services\Email;

/** خطای انتقال SMTP؛ پیام همیشه فارسی و بدون اطلاعات محرمانه است. */
final class SmtpException extends \RuntimeException
{
}
