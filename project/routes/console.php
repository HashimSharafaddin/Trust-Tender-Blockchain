<?php

use App\Models\Client;
use App\Services\CryptoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Backfill encrypted_private_key for clients that have public_key but null encrypted_private_key.
 * Generates a new keypair and updates both columns. WARNING: Existing bid files encrypted with
 * the previous public_key cannot be decrypted - only new bids submitted after this will work.
 */
Artisan::command('clients:backfill-encryption-keys {--client= : Client ID to update} {--dry-run : Show what would be updated}', function () {
    $clientId = $this->option('client');
    $dryRun = $this->option('dry-run');

    $query = Client::whereNull('encrypted_private_key');
    if ($clientId) {
        $query->where('id', (int) $clientId);
    }
    $clients = $query->get();

    if ($clients->isEmpty()) {
        $this->info('No clients found with public_key but null encrypted_private_key.');
        return;
    }

    $crypto = app(CryptoService::class);
    foreach ($clients as $client) {
        try {
            $wallet = $crypto->createWallet();
            $encryptedPrivateKey = Crypt::encryptString($wallet['private_key']);

            if ($dryRun) {
                $this->line("Would update client {$client->id} ({$client->email}) - new public_key and encrypted_private_key");
                continue;
            }

            $client->update([
                'public_key' => $wallet['public_key'],
                'encrypted_private_key' => $encryptedPrivateKey,
            ]);
            $this->info("Updated client {$client->id} ({$client->email}) with new encryption keys.");
        } catch (\Throwable $e) {
            $this->error("Failed for client {$client->id}: {$e->getMessage()}");
        }
    }

    if (!$dryRun && $clients->isNotEmpty()) {
        $this->warn('Note: Existing bid files encrypted with the previous public_key cannot be decrypted.');
        $this->warn('Only new bids submitted after this update will be decryptable.');
    }
})->purpose('Backfill encrypted_private_key for clients missing it');
