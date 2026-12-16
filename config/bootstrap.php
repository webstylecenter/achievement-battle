<?php

declare(strict_types=1);

use AchievementBattle\Kernel;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__) . '/.env', 'prod');
if (strlen((string) ($_SERVER['APP_SECRET'] ?? '')) < 32) {
    throw new RuntimeException('Configure APP_SECRET with at least 32 random characters.');
}

return new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
