<?php
use Illuminate\Contracts\Console\Kernel;
require __DIR__ . '/../laravel_app/vendor/autoload.php';
$app = require __DIR__ . '/../laravel_app/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->call('migrate', ['--force' => true]);
echo "MIGRATE\n" . $kernel->output() . "\n";
$kernel->call('optimize:clear');
echo "CLEAR\n" . $kernel->output() . "\n";
$kernel->call('config:cache');
echo "CONFIG\n" . $kernel->output() . "\n";
$kernel->call('route:cache');
echo "ROUTES\n" . $kernel->output() . "\n";
$kernel->call('view:cache');
echo "VIEWS\n" . $kernel->output() . "\n";
$kernel->call('event:cache');
echo "EVENTS\n" . $kernel->output() . "\n";
