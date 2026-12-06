<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\UserError;
use App\Services\MediaService;
use App\Services\SlideService;

/** مدیریت اسلایدهای صفحه‌ی اصلی عمومی */
final class SlideController extends Controller
{
    public function index(): void
    {
        $cid = $this->cid();
        $rows = SlideService::all($cid);
        $imgs = MediaService::urls($cid, 'slide', array_map(static fn ($r) => (int) $r['id'], $rows));
        $edit = (int) $this->input('edit', '0');
        $cur = null;
        foreach ($rows as $r) {
            if ((int) $r['id'] === $edit) {
                $cur = $r;
            }
        }
        $this->view('slides/index', ['title' => 'اسلایدر صفحه‌ی اصلی', 'rows' => $rows, 'imgs' => $imgs, 'cur' => $cur, 'themes' => SlideService::THEMES, 'max' => SlideService::MAX], 'slides');
    }

    public function save(): void
    {
        $cid = $this->cid();
        $id = (int) $this->input('id', '0');
        [$d, $err] = SlideService::validate($_POST);
        if ($err) {
            $this->fail('/home-slides' . ($id ? '?edit=' . $id : ''), $err);
        }
        try {
            $id = SlideService::save($cid, $id, $d);
            $f = $_FILES['image'] ?? null;
            if ($f && (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                MediaService::store($cid, 'slide', $id, $f);
            } elseif ($this->input('remove_image') === '1') {
                MediaService::remove($cid, 'slide', $id);
            }
        } catch (UserError $e) {
            $this->fail('/home-slides', [$e->getMessage()]);
        }
        Audit::log('site.slide', 'home_slide', $id, ['title' => $d['title']]);
        $this->flash('success', 'اسلاید ذخیره شد.');
        $this->redirect('/home-slides');
    }

    public function delete(array $p): void
    {
        $id = (int) ($p['id'] ?? 0);
        SlideService::delete($this->cid(), $id);
        Audit::log('site.slide.delete', 'home_slide', $id);
        $this->flash('success', 'اسلاید حذف شد.');
        $this->redirect('/home-slides');
    }
}
