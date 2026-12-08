<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/UpdateService.php';

use App\Services\UpdateService;

$cases = [
    [1, 1024, 1, [1]],
    [1024, 1024, 1, [1024]],
    [1025, 1024, 2, [1024, 1]],
    [2500, 1024, 3, [1024, 1024, 452]],
    [0, 1024, 0, []],
    [2048, 0, 0, []],
];
$checked = 0;
foreach ($cases as [$total, $chunk, $expectedCount, $expectedSizes]) {
    $count = UpdateService::expectedChunkCount($total, $chunk);
    if ($count !== $expectedCount) {
        throw new RuntimeException("Chunk count mismatch for {$total}/{$chunk}: {$count}");
    }
    if (UpdateService::validChunkPlan($total, $chunk, $expectedCount) !== ($expectedCount > 0)) {
        throw new RuntimeException("Chunk plan validation mismatch for {$total}/{$chunk}");
    }
    foreach ($expectedSizes as $index => $expectedSize) {
        $actual = UpdateService::expectedChunkSize($total, $chunk, $index);
        if ($actual !== $expectedSize) {
            throw new RuntimeException("Chunk {$index} size mismatch: expected {$expectedSize}, got {$actual}");
        }
        $checked++;
    }
    if (UpdateService::expectedChunkSize($total, $chunk, $expectedCount) !== 0) {
        throw new RuntimeException('Out-of-range chunk index must return zero.');
    }
}
if (UpdateService::validChunkPlan(2500, 1024, 2)) {
    throw new RuntimeException('Incomplete chunk plan was accepted.');
}
$fiveGb = 5000 * 1024 * 1024;
$twoMb = 2 * 1024 * 1024;
if (UpdateService::expectedChunkCount($fiveGb, $twoMb) !== 2500
    || !UpdateService::validChunkPlan($fiveGb, $twoMb, 2500)
    || UpdateService::expectedChunkSize($fiveGb, $twoMb, 2499) !== $twoMb) {
    throw new RuntimeException('Exact 5GB update chunk plan failed.');
}
$almostFiveGb = $fiveGb - 1;
if (UpdateService::expectedChunkCount($almostFiveGb, $twoMb) !== 2500
    || UpdateService::expectedChunkSize($almostFiveGb, $twoMb, 2499) !== $twoMb - 1) {
    throw new RuntimeException('5GB update final partial chunk calculation failed.');
}
echo "Update upload sizing OK: " . count($cases) . " plans, {$checked} chunk sizes.\n";
