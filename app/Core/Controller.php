<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data, string $page, string $layout = 'app'): void
    {
        View::render($view, $data, $page, $layout);
    }

    protected function redirect(string $to): never
    {
        if (!empty($_SERVER['HTTP_X_MODAL'])) {
            // درخواست از پنجره‌ی پاپ‌آپ: آدرس مقصد را به‌صورت JSON برگردان تا کلاینت تصمیم بگیرد
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['redirect' => $to], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;
        }
        header('Location: ' . $to);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    protected function input(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    /** خطای هر فیلد جدا: کادر همان فیلد قرمز می‌شود، مقدارهای واردشده (بجز رمزها) می‌مانند. @param array<string,string> $byField */
    protected function failFields(string $to, array $byField, array $general = []): never
    {
        $_SESSION['_ferr'] = $byField;
        $this->fail($to, [...$general, 'برخی از فیلدها نیاز به اصلاح دارند؛ کادرهای قرمز را درست کنید.']);
    }

    protected function fail(string $to, array $errors): never
    {
        foreach ($errors as $e) {
            Session::flash('error', $e);
        }
        $old = $_POST;
        unset($old['_csrf'], $old['password'], $old['admin_password']);
        $_SESSION['_old'] = $old;
        $this->redirect($to);
    }

    protected function cid(): int
    {
        return Auth::companyId();
    }

    protected function notFound(): never
    {
        throw new HttpException(404);
    }
}
