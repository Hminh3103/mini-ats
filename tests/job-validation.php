<?php
declare(strict_types=1);

require dirname(__DIR__) . '/core/bootstrap.php';

$service = new App\Service\JobService();
[$job, $errors] = $service->create([
    'title' => str_repeat('ế', 151),
    'department' => ['invalid'],
    'location' => str_repeat('ế', 100),
    'status' => 'unknown',
    'description' => '  Mô tả  ',
]);

if (array_keys($errors) !== ['department', 'title', 'status'] || $job['description'] !== 'Mô tả') {
    throw new RuntimeException('Job input was not validated or normalized correctly.');
}

$filters = $service->filters(['q' => '  Thiết kế  ', 'status' => 'open']);
if ($filters !== ['q' => 'Thiết kế', 'status' => 'open']) {
    throw new RuntimeException('Valid job filters were not normalized.');
}

$invalidFilters = $service->filters(['q' => ['invalid'], 'status' => 'unknown']);
if ($invalidFilters !== ['q' => '', 'status' => '']) {
    throw new RuntimeException('Invalid job filters were not reset.');
}

echo "Job validation passed.\n";
