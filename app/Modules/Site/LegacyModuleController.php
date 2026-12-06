<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;

/** صفحه‌ی بخش‌های منوی دیجی‌پی که هنوز ماژول واقعی ندارند: توضیح، وضعیت و پیوند به صفحه‌های مرتبط موجود. */
final class LegacyModuleController extends Controller
{
    public function show(array $p): void
    {
        // آدرس قدیمی /dp/<slug>؛ ماژول‌ها اکنون زیر /m/ هستند
        $this->redirect('/m/' . (string) $p['slug']);
    }
}
