<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\ChecklistService;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    echo "PASS: {$message}\n";
}

$companyId = DB::insert(
    'INSERT INTO companies (code, name, status) VALUES (?, ?, ?)',
    ['checklist-test-' . bin2hex(random_bytes(6)), 'Checklist behavior test', 'active']
);
$checklistId = 0;

try {
    $checklistId = ChecklistService::save(
        $companyId,
        0,
        'Behavior test',
        'general',
        "Alpha\nBeta\nGamma",
        true
    );

    $readItems = static function () use ($checklistId): array {
        $row = DB::one('SELECT items_json FROM checklists WHERE id = ?', [$checklistId]);
        return json_decode((string) ($row['items_json'] ?? ''), true) ?: [];
    };

    $initial = $readItems();
    $keys = [];
    foreach ($initial as $item) {
        $keys[$item['t']] = $item['k'];
    }

    DB::exec(
        'INSERT INTO checklist_progress (company_id, checklist_id, ref_id, item_key, done_by, done_at) VALUES (?, ?, 0, ?, NULL, ?), (?, ?, 0, ?, NULL, ?)',
        [$companyId, $checklistId, $keys['Beta'], date('Y-m-d H:i:s'), $companyId, $checklistId, $keys['Gamma'], date('Y-m-d H:i:s')]
    );

    ChecklistService::save($companyId, $checklistId, 'Behavior test', 'general', "Gamma\nBeta\nAlpha\nDelta", true);
    $afterReorder = $readItems();
    $byText = [];
    foreach ($afterReorder as $item) {
        $byText[$item['t']] = $item['k'];
    }
    expect($byText['Beta'] === $keys['Beta'], 'reordering preserves the existing item key');
    expect($byText['Gamma'] === $keys['Gamma'], 'inserting/reordering preserves other existing item keys');
    expect($byText['Delta'] !== '' && $byText['Delta'] !== $keys['Alpha'], 'new items receive a fresh stable key');
    expect(strlen($byText['Delta']) === 17, 'new stable item key fits the widened column');

    ChecklistService::save($companyId, $checklistId, 'Behavior test', 'general', "Beta\nAlpha\nDelta", true);
    $remaining = DB::all('SELECT item_key FROM checklist_progress WHERE checklist_id = ? AND company_id = ?', [$checklistId, $companyId]);
    $remainingKeys = array_column($remaining, 'item_key');
    expect(in_array($keys['Beta'], $remainingKeys, true), 'progress for a retained item remains intact');
    expect(!in_array($keys['Gamma'], $remainingKeys, true), 'progress for a deleted item is removed');

    ChecklistService::save($companyId, $checklistId, 'Behavior test', 'customer', "Beta\nAlpha\nDelta", true);
    $afterScopeChange = (int) DB::scalar(
        'SELECT COUNT(*) FROM checklist_progress WHERE checklist_id = ? AND company_id = ?',
        [$checklistId, $companyId]
    );
    expect($afterScopeChange === 0, 'changing checklist scope clears previous progress');
} finally {
    if ($checklistId > 0) {
        DB::exec('DELETE FROM checklist_progress WHERE checklist_id = ? AND company_id = ?', [$checklistId, $companyId]);
        DB::exec('DELETE FROM checklists WHERE id = ? AND company_id = ?', [$checklistId, $companyId]);
    }
    DB::exec('DELETE FROM companies WHERE id = ?', [$companyId]);
}
