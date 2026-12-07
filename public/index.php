<?php

declare(strict_types=1);

use Seteban\Application;
use Seteban\Http\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Application::boot(dirname(__DIR__));
$response = $app->handle(Request::fromGlobals());
$response->send();
