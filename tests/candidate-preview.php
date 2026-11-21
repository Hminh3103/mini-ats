<?php
declare(strict_types=1);

require dirname(__DIR__) . '/core/bootstrap.php';

$service = new App\Service\CandidatePreviewService();
$filtered = $service->search(['q' => '  STUDIO MỘC ', 'location' => 'TP. Hồ Chí Minh', 'field' => 'Thiết kế']);
if (count($filtered['jobs']) !== 2 || $filtered['filters']['q'] !== 'STUDIO MỘC' || !$filtered['filtered']) {
    throw new RuntimeException('Candidate search did not combine keyword, location and field.');
}

if ($service->search(['q' => '.*'])['jobs'] !== [] || $service->search(['location' => ['invalid']])['filtered']) {
    throw new RuntimeException('Candidate search did not handle literal or malformed filters.');
}

echo "Candidate preview search passed.\n";
