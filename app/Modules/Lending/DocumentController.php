<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\DocumentService;
use App\Services\TicketFileService;

/** بررسی مدارک مشتریان (صف بررسی، بارگذاری، دانلود امن). */
final class DocumentController extends Controller
{
    public function index(): void
    {
        $status = array_key_exists($this->input('status'), DocumentService::STATUS) ? $this->input('status') : 'pending';
        $rows = DB::all(
            'SELECT d.*, c.full_name, uu.full_name AS uploader, ru.full_name AS reviewer FROM customer_documents d
             JOIN customers c ON c.id = d.customer_id LEFT JOIN users uu ON uu.id = d.uploaded_by LEFT JOIN users ru ON ru.id = d.reviewed_by
             WHERE d.company_id = ? AND d.status = ? ORDER BY d.id DESC LIMIT 100',
            [$this->cid(), $status]
        );
        $this->view('documents/index', ['title' => 'بررسی مدارک', 'rows' => $rows, 'status' => $status, 'me' => Auth::id()], 'documents');
    }

    public function upload(array $p): void
    {
        $c = DB::one('SELECT id FROM customers WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        try {
            $files = TicketFileService::validate($_FILES['files'] ?? null);
            $n = DocumentService::store($this->cid(), (int) $c['id'], $this->input('doc_type'), $files, Auth::id());
            $this->flash('success', fa((string) $n) . ' مدرک ثبت شد و در انتظار بررسی کاربر دیگری است.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/customers/' . $c['id']);
    }

    public function file(): void
    {
        $d = DB::one('SELECT * FROM customer_documents WHERE id = ? AND company_id = ?', [(int) $this->input('id', '0'), $this->cid()]) ?? $this->notFound();
        TicketFileService::send($d, DocumentService::SUB);
    }

    public function decide(array $p): void
    {
        try {
            DocumentService::decide($this->cid(), (int) $p['id'], $this->input('decision') === 'approve', Auth::id(), $this->input('note'));
            $this->flash('success', 'نتیجه‌ی بررسی ثبت شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/documents');
    }
}
