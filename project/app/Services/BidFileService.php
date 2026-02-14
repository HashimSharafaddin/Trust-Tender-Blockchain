<?php

namespace App\Services;

use App\Models\Bid;
use App\Models\Project;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BidFileService
{
    /**
     * Decrypt bid files and save to storage after project is opened.
     * Saves decrypted files to bids_decrypted/{project_id}/ and updates bid.decrypted_file_path.
     */
    public function decryptBidFilesForProject(Project $project): void
    {
        $project->load('client');
        $client = $project->client;
        if (!$client || !$client->encrypted_private_key) {
            Log::warning('BidFileService::  decryptBidFilesForProject - Skipped: client or encrypted_private_key missing', [
                'project_id' => $project->id,
                'client_id' => $client ? $client->id : null,
                'has_encrypted_private_key' => $client ? (bool) $client->encrypted_private_key : false,
            ]);
            return;
        }

        try {
            $privateKey = Crypt::decryptString($client->encrypted_private_key);
        } catch (\Throwable $e) {
            Log::warning('Failed to decrypt client private key for bid files', [
                'client_id' => $client->id,
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);
            return;
        }

        $bids = \App\Models\Bid::where('project_id', $project->id)
            ->whereNotNull('encrypted_file_path')
            ->whereNotNull('encrypted_key')
            ->whereNotNull('encryption_iv')
            ->get();

        if ($bids->isEmpty()) {
            Log::info('BidFileService::decryptBidFilesForProject - No bids with encrypted files', ['project_id' => $project->id]);
            return;
        }

        $cryptoService = app(CryptoService::class);
        $directory = 'bids_decrypted/' . $project->id;
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }

        foreach ($bids as $bid) {
            try {
                if (!Storage::disk('public')->exists($bid->encrypted_file_path)) {
                    Log::warning('BidFileService - Encrypted file not found on disk', [
                        'bid_id' => $bid->id,
                        'path' => $bid->encrypted_file_path,
                    ]);
                    continue;
                }
                $encryptedRaw = Storage::disk('public')->get($bid->encrypted_file_path);
                $encryptedContent = base64_encode($encryptedRaw);
                $decryptedData = $cryptoService->decryptData(
                    $encryptedContent,
                    $bid->encrypted_key,
                    $bid->encryption_iv,
                    $privateKey
                );
                $extension = $bid->file_extension ?: 'bin';
                $filename = 'bid_' . $bid->id . '_' . time() . '.' . $extension;
                $decryptedPath = trim($directory, '/') . '/' . $filename;
                Storage::disk('public')->put($decryptedPath, $decryptedData);
                $bid->update(['decrypted_file_path' => $decryptedPath]);
                Log::info('BidFileService - Decrypted bid file', ['bid_id' => $bid->id, 'path' => $decryptedPath]);
            } catch (\Throwable $e) {
                Log::error('Failed to decrypt bid file', [
                    'bid_id' => $bid->id,
                    'project_id' => $project->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Decrypt a single bid file on-demand (e.g. when download requested but decrypted_file_path is null).
     * Returns true if decryption succeeded and path was set, false otherwise.
     */
    public function decryptSingleBid(Bid $bid): bool
    {
        $bid->load('project.client');
        $project = $bid->project;
        $client = $project ? $project->client : null;
        if (!$client || !$client->encrypted_private_key) {
            return false;
        }
        if (!$bid->encrypted_file_path || !$bid->encrypted_key || !$bid->encryption_iv) {
            return false;
        }
        if (!Storage::disk('public')->exists($bid->encrypted_file_path)) {
            return false;
        }

        try {
            $privateKey = Crypt::decryptString($client->encrypted_private_key);
        } catch (\Throwable $e) {
            Log::warning('BidFileService::decryptSingleBid - Failed to decrypt client private key', [
                'bid_id' => $bid->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }

        try {
            $cryptoService = app(CryptoService::class);
            $encryptedRaw = Storage::disk('public')->get($bid->encrypted_file_path);
            $encryptedContent = base64_encode($encryptedRaw);
            $decryptedData = $cryptoService->decryptData(
                $encryptedContent,
                $bid->encrypted_key,
                $bid->encryption_iv,
                $privateKey
            );
            $directory = 'bids_decrypted/' . $project->id;
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory);
            }
            $extension = $bid->file_extension ?: 'bin';
            $filename = 'bid_' . $bid->id . '_' . time() . '.' . $extension;
            $decryptedPath = trim($directory, '/') . '/' . $filename;
            Storage::disk('public')->put($decryptedPath, $decryptedData);
            $bid->update(['decrypted_file_path' => $decryptedPath]);
            return true;
        } catch (\Throwable $e) {
            Log::error('BidFileService::decryptSingleBid failed', [
                'bid_id' => $bid->id,
                'project_id' => $project?->id,
                'client_id' => $client?->id,
                'error' => $e->getMessage(),
                'hint' => 'If error mentions key mismatch: bid was encrypted with a different client public_key. '
                    . 'Running clients:backfill-encryption-keys replaces keys; existing bids cannot be decrypted after that.',
            ]);
            return false;
        }
    }
}
