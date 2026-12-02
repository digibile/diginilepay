<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\UserError;
use App\Core\View;
use App\Services\SiteContent;
use App\Services\SiteService;

/** صفحات عمومی کاتالوگ: فروشگاه‌ها، محصولات (PLP/PDP)، جست‌وجو، خدمات، خرید حضوری، تماس، ثبت پذیرنده، sitemap و robots */
final class PublicController extends Controller
{
    private const PER_PAGE = 12;

    private function render(string $view, string $title, array $data, array $meta, string $page = 'site-catalog'): void
    {
        $company = SiteService::company();
        View::render($view, ['title' => $title, 'meta' => $meta, 'company' => $company] + $data + SiteService::layout($company), $page, 'site');
    }

    private function company(): array
    {
        return SiteService::company() ?? throw new HttpException(404);
    }

    private static function crumbs(array $items, string $base): array
    {
        $list = [];
        foreach ($items as $i => [$name, $url]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name] + ($url !== null && $base !== '' ? ['item' => $base . $url] : []);
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    public function shops(): void
    {
        $co = $this->company();
        $q = mb_substr(trim($this->input('q')), 0, 80);
        $city = mb_substr($this->input('city'), 0, 60);
        $kind = $this->input('kind');
        $total = SiteService::shops($co['id'], $q, $city, $kind, 1, 0)['total'];
        $pg = Paginator::make($total, (int) $this->input('page', '1'), self::PER_PAGE);
        $res = SiteService::shops($co['id'], $q, $city, $kind, $pg['per'], $pg['offset']);
        $this->render('site/shops', 'فروشگاه‌های طرف قرارداد', [
            'rows' => $res['rows'], 'pg' => $pg, 'q' => $q, 'city' => $city, 'kind' => $kind, 'cities' => SiteService::cities($co['id']),
        ], ['canonical' => '/shops', 'description' => 'فهرست فروشگاه‌های طرف قرارداد برای خرید اقساطی؛ جست‌وجو بر اساس نام، شهر و نوع فروشگاه.',
            'noindex' => $q !== '' || $city !== '' || $kind !== '' || $pg['page'] > 1]);
    }

    public function shop(array $p): void
    {
        $co = $this->company();
        $s = SiteService::shop($co['id'], (int) $p['id']) ?? throw new HttpException(404);
        $plans = SiteService::plans($co['id']);
        $items = SiteService::catalog($co['id'], ['merchant' => $s['id'], 'stock' => true], $plans, 12, 0);
        $base = SiteService::baseUrl();
        $this->render('site/shop', $s['name'], ['shop' => $s, 'products' => $items['rows'], 'total' => $items['total']], [
            'canonical' => '/shop/' . $s['id'], 'description' => mb_substr($s['description'] ?: ('فروشگاه ' . $s['name'] . ' — خرید اقساطی'), 0, 160),
            'jsonld' => [self::crumbs([['خانه', '/'], ['فروشگاه‌ها', '/shops'], [$s['name'], null]], $base)],
        ]);
    }

    public function products(): void
    {
        $co = $this->company();
        $plans = SiteService::plans($co['id']);
        $f = [
            'q' => mb_substr(trim($this->input('q')), 0, 80), 'cat' => (int) $this->input('cat', '0'), 'merchant' => (int) $this->input('merchant', '0'),
            'min' => (int) (preg_replace('/\D/', '', $this->input('min')) ?: 0), 'max' => (int) (preg_replace('/\D/', '', $this->input('max')) ?: 0),
            'sort' => in_array($this->input('sort'), ['price_asc', 'price_desc'], true) ? $this->input('sort') : 'new', 'stock' => $this->input('stock_sent') === '' || $this->input('stock') === '1',
        ];
        $total = SiteService::catalog($co['id'], $f, $plans, 1, 0)['total'];
        $pg = Paginator::make($total, (int) $this->input('page', '1'), self::PER_PAGE);
        $res = SiteService::catalog($co['id'], $f, $plans, $pg['per'], $pg['offset']);
        $cats = SiteService::categories($co['id']);
        $catName = null;
        foreach ($cats as $c) {
            if ((int) $c['id'] === $f['cat']) {
                $catName = $c['name'];
            }
        }
        $base = SiteService::baseUrl();
        $filtered = $f['q'] !== '' || $f['min'] || $f['max'] || $f['merchant'] || $pg['page'] > 1 || $f['sort'] !== 'new' || !$f['stock'];
        $this->render('site/catalog', $catName ?? 'محصولات', [
            'rows' => $res['rows'], 'pg' => $pg, 'f' => $f, 'cats' => $cats, 'catName' => $catName,
            'merchantsAll' => DB::all("SELECT id, name FROM merchants WHERE company_id = ? AND status = 'active' ORDER BY name", [$co['id']]),
        ], [
            'canonical' => '/catalog' . ($f['cat'] ? '?cat=' . $f['cat'] : ''), 'noindex' => $filtered,
            'description' => $catName ? ('خرید اقساطی ' . $catName . ' با قسط و مجموع پرداختی شفاف.') : 'فهرست محصولات قابل خرید اقساطی؛ فیلتر بر اساس دسته، فروشنده و قیمت.',
            'jsonld' => [self::crumbs(array_filter([['خانه', '/'], ['محصولات', '/catalog'], $catName ? [$catName, null] : null]), $base)],
        ]);
    }

    public function product(array $p): void
    {
        $co = $this->company();
        $pr = SiteService::product($co['id'], (int) $p['id']) ?? throw new HttpException(404);
        $plans = SiteService::plans($co['id']);
        $price = (int) $pr['price'];
        $rawDown = $this->input('down');
        $down = (int) (preg_replace('/\D/', '', $rawDown) ?: 0);
        $available = $pr['status'] === 'active' && $pr['merchant_status'] === 'active' && (int) $pr['stock'] > 0;
        $quotes = $available && $price > 0 ? SiteService::eligibleQuotes($co['id'], $price, $down, $plans) : [];
        $downError = ($down < 0 || $down >= $price) && $rawDown !== '' ? 'پیش‌پرداخت باید کمتر از قیمت کالا باشد.' : null;
        $related = SiteService::catalog($co['id'], ['cat' => (int) ($pr['category_id'] ?? 0), 'stock' => true], $plans, 5, 0)['rows'];
        $related = array_slice(array_values(array_filter($related, static fn ($r) => (int) $r['id'] !== (int) $pr['id'])), 0, 4);
        $base = SiteService::baseUrl();
        $crumbs = array_values(array_filter([['خانه', '/'], ['محصولات', '/catalog'], $pr['category'] ? [$pr['category'], '/catalog?cat=' . $pr['category_id']] : null, [$pr['name'], null]]));
        $ld = [self::crumbs($crumbs, $base), [
            '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $pr['name'], 'sku' => $pr['sku'] ?: null,
            'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IRR', 'price' => $price, 'availability' => $available ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'],
        ]];
        $this->render('site/product', $pr['name'], [
            'pr' => $pr, 'quotes' => $quotes, 'down' => $down, 'rawDown' => $rawDown, 'downError' => $downError, 'available' => $available, 'related' => $related, 'crumbs' => $crumbs,
            'plans' => $plans,
        ], ['canonical' => '/product/' . $pr['id'], 'jsonld' => $ld, 'description' => 'خرید اقساطی ' . $pr['name'] . ' از ' . $pr['merchant'] . ' — قسط ماهانه و مجموع پرداختی را ببینید.', 'noindex' => !$available]);
    }

    public function search(): void
    {
        $co = $this->company();
        $q = mb_substr(trim($this->input('q')), 0, 80);
        $res = $q !== '' ? SiteService::search($co['id'], $q, SiteService::plans($co['id'])) : ['products' => [], 'shops' => [], 'total' => 0];
        $this->render('site/search', 'جست‌وجو', ['q' => $q, 'res' => $res], ['noindex' => true, 'canonical' => '/search']);
    }

    public function service(array $p): void
    {
        $sv = SiteService::SERVICES[$p['slug']] ?? throw new HttpException(404);
        $co = $this->company();
        $this->render('site/service', $sv['title'], ['sv' => $sv, 'slug' => $p['slug'], 'plans' => SiteService::plans($co['id'])], [
            'canonical' => '/service/' . $p['slug'], 'description' => $sv['lead'],
            'jsonld' => [self::crumbs([['خانه', '/'], ['خدمات', null], [$sv['title'], null]], SiteService::baseUrl())],
        ]);
    }

    public function instore(): void
    {
        $co = $this->company();
        $shops = SiteService::shops($co['id'], '', '', 'instore', 100, 0);
        $this->render('site/instore', 'خرید حضوری', ['rows' => $shops['rows'], 'plans' => SiteService::plans($co['id'])], [
            'canonical' => '/instore', 'description' => 'خرید اقساطی حضوری از فروشگاه‌های طرف قرارداد؛ نشانی فروشگاه‌های ثبت‌شده را ببینید.',
        ]);
    }

    public function about(): void
    {
        $co = $this->company();
        $plans = SiteService::plans($co['id']);
        $stats = [
            'merchants' => (int) DB::scalar("SELECT COUNT(*) FROM merchants WHERE company_id = ? AND status = 'active'", [$co['id']]),
            'products' => (int) DB::scalar("SELECT COUNT(*) FROM products WHERE company_id = ? AND status = 'active' AND stock > 0", [$co['id']]),
            'plans' => count($plans),
        ];
        $this->render('site/about', 'درباره ما', ['stats' => $stats], ['canonical' => '/about-us', 'description' => 'درباره‌ی ' . $co['name'] . ' و روش کار ما در اعتبار و خرید اقساطی.']);
    }

    public function help(): void
    {
        $co = $this->company();
        $faq = SiteContent::faq($co['id']);
        $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)];
        $this->render('site/help', 'مرکز راهنما', ['faq' => $faq, 'q' => trim((string) ($_GET['q'] ?? ''))], [
            'canonical' => '/help-center', 'description' => 'راهنمای خرید اقساطی، درخواست اعتبار، پرداخت اقساط و پرسش‌های متداول.', 'jsonld' => [$ld],
        ]);
    }

    private const TRACK_STEPS = ['new' => 0, 'contacted' => 1, 'qualified' => 2, 'converted' => 3, 'rejected' => 3];

    public function track(): void
    {
        $co = $this->company();
        $result = null;
        $code = preg_replace('/\D/', '', strtr($this->input('code'), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'])) ?? '';
        $mobile = preg_replace('/\D/', '', strtr($this->input('mobile'), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'])) ?? '';
        $error = null;
        if ($code !== '' || $mobile !== '') {
            if (!Captcha::verify('track', $this->input('captcha'))) {
                $error = 'کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.';
            } else {
                $id = (int) $code - 100000;
                $row = $id > 0 ? DB::one('SELECT id, status, created_at, requested_amount FROM leads WHERE id = ? AND company_id = ? AND mobile = ?', [$id, $co['id'], $mobile]) : null;
                if (!$row) { // پیام یکسان برای «کد نادرست» و «موبایل نادرست»: جلوگیری از حدس‌زدن
                    $error = 'درخواستی با این کد و شماره موبایل پیدا نشد.';
                } else {
                    $result = $row + ['step' => self::TRACK_STEPS[$row['status']] ?? 0, 'code' => 100000 + (int) $row['id']];
                }
            }
        }
        $this->render('site/track', 'پیگیری درخواست', ['result' => $result, 'error' => $error, 'code' => $code, 'mobile' => $mobile], [
            'canonical' => '/track', 'noindex' => true, 'description' => 'وضعیت درخواست اعتبار یا پیام خود را با کد پیگیری ببینید.',
        ]);
    }

    public function app(): void
    {
        $this->company();
        $this->render('site/download', 'دریافت اپلیکیشن', [], ['canonical' => '/download-app', 'description' => 'پنل مشتریان روی موبایل: اقساط، کیف پول و پرداخت آنلاین.']);
    }

    public function contact(): void
    {
        $this->company();
        $this->render('site/contact', 'تماس با ما', [], ['canonical' => '/contact-us', 'description' => 'راه‌های ارتباط با پشتیبانی و فرم ارسال پیام.']);
    }

    public function contactSend(): void
    {
        $co = $this->company();
        if ($this->input('website') !== '') {
            $this->flash('success', 'پیام شما ارسال شد.');
            $this->redirect('/contact-us');
        }
        $keep = ['full_name', 'mobile', 'message'];
        if (!Captcha::verify('contact', $this->input('captcha'))) {
            $_SESSION['_old'] = array_intersect_key($_POST, array_flip($keep));
            $this->flash('error', 'کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.');
            $this->redirect('/contact-us');
        }
        try {
            if (mb_strlen(trim($this->input('message'))) < 5) {
                throw new UserError('متن پیام را وارد کنید.');
            }
            $id = SiteService::createLead($co['id'], ['full_name' => $this->input('full_name'), 'mobile' => $this->input('mobile'), 'message' => '[پیام تماس] ' . $this->input('message')], $_SERVER['REMOTE_ADDR'] ?? '');
            Audit::log('lead.create', 'lead', $id, ['source' => 'contact'], $co['id']);
            $this->flash('success', 'پیام شما ثبت شد؛ کد پیگیری: ' . fa((string) (100000 + $id)));
        } catch (UserError $e) {
            $_SESSION['_old'] = array_intersect_key($_POST, array_flip($keep));
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/contact-us');
    }

    public function merchantForm(): void
    {
        $this->company();
        $this->render('site/merchant', 'ثبت پذیرنده', [], ['canonical' => '/merchant-register', 'description' => 'فروشگاه خود را به شبکه‌ی خرید اقساطی بپیوندید؛ فرم همکاری را تکمیل کنید.']);
    }

    public function merchantSend(): void
    {
        $co = $this->company();
        if ($this->input('website_hp') !== '') {
            $this->flash('success', 'درخواست شما ثبت شد.');
            $this->redirect('/merchant-register');
        }
        $keep = ['business_name', 'contact_name', 'mobile', 'city', 'kind', 'website', 'message'];
        if (!Captcha::verify('merchant', $this->input('captcha'))) {
            $_SESSION['_old'] = array_intersect_key($_POST, array_flip($keep));
            $this->flash('error', 'کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.');
            $this->redirect('/merchant-register');
        }
        try {
            $id = SiteService::createMerchantRequest($co['id'], array_intersect_key($_POST, array_flip($keep)), $_SERVER['REMOTE_ADDR'] ?? '');
            Audit::log('merchant_request.create', 'merchant_request', $id, [], $co['id']);
            $this->flash('success', 'درخواست همکاری ثبت شد؛ کد پیگیری: ' . fa((string) (200000 + $id)) . '. کارشناسان با شما تماس می‌گیرند.');
        } catch (UserError $e) {
            $_SESSION['_old'] = array_intersect_key($_POST, array_flip($keep));
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/merchant-register');
    }

    public function sitemap(): void
    {
        $co = SiteService::company();
        $base = SiteService::baseUrl();
        header('Content-Type: application/xml; charset=utf-8');
        $urls = ['/', '/shops', '/catalog', '/instore', '/about-us', '/contact-us', '/merchant-register', '/help-center', '/download-app'];
        foreach (array_keys(SiteService::SERVICES) as $s) {
            $urls[] = '/service/' . $s;
        }
        if ($co) {
            foreach (DB::all("SELECT id FROM merchants WHERE company_id = ? AND status = 'active' ORDER BY id LIMIT 1000", [$co['id']]) as $r) {
                $urls[] = '/shop/' . $r['id'];
            }
            foreach (SiteService::categories($co['id']) as $r) {
                $urls[] = '/catalog?cat=' . $r['id'];
            }
            foreach (DB::all("SELECT p.id FROM products p JOIN merchants m ON m.id = p.merchant_id WHERE p.company_id = ? AND p.status = 'active' AND p.stock > 0 AND m.status = 'active' ORDER BY p.id LIMIT 5000", [$co['id']]) as $r) {
                $urls[] = '/product/' . $r['id'];
            }
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '<url><loc>' . htmlspecialchars($base . $u, ENT_XML1) . "</loc></url>\n";
        }
        echo '</urlset>';
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $base = SiteService::baseUrl();
        echo "User-agent: *\nDisallow: /portal\nDisallow: /dashboard\nDisallow: /login\nDisallow: /pay/\nDisallow: /search\nDisallow: /calc\nAllow: /\n" . ($base !== '' ? "Sitemap: $base/sitemap.xml\n" : '');
        exit;
    }
}
