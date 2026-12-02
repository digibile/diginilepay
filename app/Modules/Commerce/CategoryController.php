<?php
declare(strict_types=1);

namespace App\Modules\Commerce;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database as DB;

/** دسته‌بندی کالا برای کاتالوگ سایت عمومی */
final class CategoryController extends Controller
{
    public const ICONS = ['box' => 'جعبه', 'mobile' => 'موبایل', 'home' => 'خانه', 'cart' => 'سبد', 'store' => 'فروشگاه', 'tag' => 'برچسب', 'book' => 'کتاب', 'banknote' => 'پول'];

    public function index(): void
    {
        $rows = DB::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS products FROM categories c WHERE c.company_id = ? ORDER BY c.sort_order, c.id', [$this->cid()]);
        $this->view('categories/index', ['title' => 'دسته‌بندی کالاها', 'rows' => $rows], 'categories');
    }

    public function store(): void
    {
        $name = mb_substr($this->input('name'), 0, 100);
        $icon = array_key_exists($this->input('icon'), self::ICONS) ? $this->input('icon') : 'box';
        if (mb_strlen($name) < 2) {
            $this->fail('/categories', ['نام دسته را وارد کنید.']);
        }
        if (DB::scalar('SELECT id FROM categories WHERE company_id = ? AND name = ?', [$this->cid(), $name])) {
            $this->fail('/categories', ['دسته‌ای با این نام وجود دارد.']);
        }
        $order = (int) DB::scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories WHERE company_id = ?', [$this->cid()]);
        $id = DB::insert('INSERT INTO categories (company_id, name, icon, sort_order) VALUES (?, ?, ?, ?)', [$this->cid(), $name, $icon, $order]);
        Audit::log('category.create', 'category', $id, ['name' => $name]);
        $this->flash('success', 'دسته ثبت شد.');
        $this->redirect('/categories');
    }

    public function update(array $p): void
    {
        $c = DB::one('SELECT id, name, icon, sort_order FROM categories WHERE id = ? AND company_id = ?', [(int) $p['id'], $this->cid()]) ?? $this->notFound();
        $name = mb_substr($this->input('name'), 0, 100);
        $icon = array_key_exists($this->input('icon'), self::ICONS) ? $this->input('icon') : $c['icon'];
        $order = ctype_digit($this->input('sort_order', '0')) ? min(9999, (int) $this->input('sort_order', '0')) : (int) $c['sort_order'];
        if (mb_strlen($name) < 2) {
            $this->fail('/categories', ['نام دسته را وارد کنید.']);
        }
        if (DB::scalar('SELECT id FROM categories WHERE company_id = ? AND name = ? AND id <> ?', [$this->cid(), $name, $c['id']])) {
            $this->fail('/categories', ['دسته‌ای با این نام وجود دارد.']);
        }
        DB::exec('UPDATE categories SET name = ?, icon = ?, sort_order = ? WHERE id = ? AND company_id = ?', [$name, $icon, $order, $c['id'], $this->cid()]);
        Audit::log('category.update', 'category', (int) $c['id'], ['changes' => Audit::diff($c, ['name' => $name, 'icon' => $icon, 'sort_order' => $order], ['name', 'icon', 'sort_order'])]);
        $this->flash('success', 'دسته ویرایش شد.');
        $this->redirect('/categories');
    }

    public function delete(array $p): void
    {
        $c = DB::one('SELECT id, name FROM categories WHERE id = ? AND company_id = ?', [(int) $p['id'], $this->cid()]);
        if ($c) {
            DB::exec('UPDATE products SET category_id = NULL WHERE category_id = ? AND company_id = ?', [$c['id'], $this->cid()]);
            DB::exec('DELETE FROM categories WHERE id = ? AND company_id = ?', [$c['id'], $this->cid()]);
            Audit::log('category.delete', 'category', (int) $c['id'], ['name' => $c['name']]);
            $this->flash('success', 'دسته حذف شد؛ کالاهای آن بدون دسته ماندند.');
        }
        $this->redirect('/categories');
    }
}
