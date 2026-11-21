<?php
declare(strict_types=1);

require dirname(__DIR__) . '/core/bootstrap.php';

foreach ([
    ['/index.php', '/jobs?status=open', '/jobs', '/jobs'],
    ['/jobs/create', '/jobs/create', '/jobs/create', '/jobs'],
    ['/BE1/mini-ats/public/index.php', '/BE1/mini-ats/public/', '/', '/BE1/mini-ats/public/jobs'],
    ['/BE1/mini-ats/public/index.php', '/BE1/mini-ats/public/jobs/create?from=list', '/jobs/create', '/BE1/mini-ats/public/jobs'],
    ['/BE1/mini-ats/public/index.php', '/BE1/mini-ats/public/index.php', '/', '/BE1/mini-ats/public/jobs'],
] as [$script, $uri, $expectedRoute, $expectedLink]) {
    $_SERVER['SCRIPT_NAME'] = $script;
    $_SERVER['REQUEST_URI'] = $uri;

    if (Core\Request::capture()->path !== $expectedRoute || app_path('/jobs') !== $expectedLink) {
        throw new RuntimeException("Unexpected route or link for $uri");
    }
}

echo "Request paths passed.\n";
