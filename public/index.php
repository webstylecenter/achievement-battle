<?php

declare(strict_types=1);

use Symfony\Component\HttpFoundation\Request;

$kernel = require dirname(__DIR__) . '/config/bootstrap.php';
if (!$kernel instanceof AchievementBattle\Kernel) {
    throw new RuntimeException("Invalid kernel.");
}
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
