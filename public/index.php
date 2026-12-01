<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Lapis\Lapis::web(dirname(__DIR__))->run();
