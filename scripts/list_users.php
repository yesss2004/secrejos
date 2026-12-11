<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (App\Models\User::query()->get(['id', 'name', 'email', 'role', 'is_active']) as $user) {
    echo implode('|', $user->getAttributes()).PHP_EOL;
}
