<?php
declare(strict_types=1);

namespace App\Modules\Reports;

use App\Core\Controller;
use App\Services\PortfolioService;
use App\Services\ReportService;

final class PortfolioController extends Controller
{
    public function index(): void
    {
        $this->view('reports/portfolio', ['title' => 'ریسک سبد تسهیلات', 'k' => PortfolioService::kpis($this->cid()), 'aging' => ReportService::aging($this->cid()), 'trend' => PortfolioService::trend($this->cid(), 30)], 'portfolio');
    }

    public function snapshot(): void
    {
        PortfolioService::snapshot($this->cid());
        \App\Core\Audit::log('portfolio.snapshot', 'company', $this->cid());
        $this->flash('success', 'اسنپ‌شات امروز ثبت شد.');
        $this->redirect('/reports/portfolio');
    }
}
