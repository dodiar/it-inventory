<?php

use App\Exceptions\BusinessConflictException;
use App\Models\User;
use App\Services\Assets\AssetAssignmentService;
use App\Services\Inventory\StockIssueService;
use App\Services\Inventory\StockTransferService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('database.connections.mysql.database') !== 'it_inventory_test') {
    fwrite(STDOUT, json_encode(['status' => 'error', 'message' => 'Must run against it_inventory_test']).PHP_EOL);
    exit(1);
}

$encoded = $argv[1] ?? '';
$input = json_decode((string) base64_decode($encoded, true), true);

if (! is_array($input)) {
    fwrite(STDOUT, json_encode(['status' => 'error', 'message' => 'Invalid worker payload']).PHP_EOL);
    exit(1);
}

$actor = User::query()->findOrFail($input['actor_id']);
$action = $input['action'] ?? '';
$payload = $input['payload'] ?? [];

try {
    $result = match ($action) {
        'stock_issue' => app(StockIssueService::class)->handle($payload, $actor),
        'stock_transfer' => app(StockTransferService::class)->handle($payload, $actor),
        'asset_assign' => app(AssetAssignmentService::class)->assign($payload, $actor),
        default => throw new InvalidArgumentException("Unsupported action: {$action}"),
    };

    fwrite(STDOUT, json_encode(['status' => 'ok', 'id' => $result->id]).PHP_EOL);
} catch (BusinessConflictException $e) {
    fwrite(STDOUT, json_encode(['status' => 'conflict', 'message' => $e->getMessage()]).PHP_EOL);
} catch (Throwable $e) {
    fwrite(STDOUT, json_encode([
        'status' => 'error',
        'class' => $e::class,
        'message' => $e->getMessage(),
    ]).PHP_EOL);
}
