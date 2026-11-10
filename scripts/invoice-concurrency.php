<?php

use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Invoicing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing') || DB::getDriverName() !== 'pgsql' || ! str_ends_with(config('database.connections.pgsql.database'), '_test')) {
    fwrite(STDERR, "Run only with APP_ENV=testing and an isolated PostgreSQL database ending in _test.\n");
    exit(1);
}

if (($argv[1] ?? null) === 'worker') {
    Auth::login(User::findOrFail((int) $argv[2]));
    $invoice = Invoice::findOrFail((int) $argv[3]);
    while (microtime(true) < (float) $argv[5]) {
        usleep(1000);
    }
    try {
        $service = app(Invoicing::class);
        if ($argv[4] === 'correction') {
            $payment = $invoice->payments()->firstOrFail();
            $service->payment($invoice, ['amount' => '50', 'paid_on' => now('Europe/Rome')->toDateString(), 'version' => 1, 'correction_reason' => 'Concurrent test'], $payment);
        } else {
            $service->payment($invoice, ['amount' => '60', 'paid_on' => now('Europe/Rome')->toDateString(), 'method' => null, 'reference' => null, 'notes' => null, 'request_key' => $argv[6]]);
        }
        echo 'accepted';
    } catch (ValidationException $e) {
        echo 'conflict';
    }
    exit;
}

$id = Str::random(12);
$admin = User::create(['name' => 'Invoice concurrency', 'email' => 'invoice-'.$id.'@example.test', 'role' => 'super_admin', 'password' => Str::password(24)]);
Auth::login($admin);
$tenant = Tenant::create(['name' => 'Invoice concurrency test', 'slug' => 'invoice-'.$id]);
foreach (['overpayment', 'idempotency', 'correction'] as $mode) {
    $invoice = app(Invoicing::class)->saveInvoice(['tenant_id' => $tenant->id, 'number' => 'TEST-'.$mode, 'issued_on' => now('Europe/Rome')->toDateString(), 'total' => '100']);
    if ($mode === 'correction') {
        app(Invoicing::class)->payment($invoice, ['amount' => '60', 'paid_on' => now('Europe/Rome')->toDateString(), 'request_key' => (string) Str::uuid()]);
    }
    $deadline = microtime(true) + 2;
    $sharedKey = (string) Str::uuid();
    $processes = [];
    for ($i = 0; $i < 2; $i++) {
        $key = $mode === 'idempotency' ? $sharedKey : (string) Str::uuid();
        $process = new Process([PHP_BINARY, __FILE__, 'worker', (string) $admin->id, (string) $invoice->id, $mode, (string) $deadline, $key], base_path(), null, null, 20);
        $process->start();
        $processes[] = $process;
    }
    $out = [];
    foreach ($processes as $process) {
        $process->wait();
        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput());
        }
        $out[] = trim($process->getOutput());
    }
    sort($out);
    $expected = $mode === 'idempotency' ? ['accepted', 'accepted'] : ['accepted', 'conflict'];
    if ($out !== $expected || $invoice->payments()->count() !== 1 || $invoice->fresh()->collectedCents() !== ($mode === 'correction' ? 5000 : 6000)) {
        throw new RuntimeException('Failed invoice concurrency scenario: '.$mode.' '.json_encode($out));
    }
    echo "PASS $mode: independent PostgreSQL connections, one effective receipt.\n";
}
