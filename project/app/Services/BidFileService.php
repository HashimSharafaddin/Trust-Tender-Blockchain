<?php

namespace App\Services;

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
        $client = $project->client;
        if (!$client || !$client->encrypted_private_key) {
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

        $cryptoService = app(CryptoService::class);
        $directory = 'bids_decrypted/' . $project->id;
        Storage::disk('public')->makeDirectory($directory);

        foreach ($bids as $bid) {
            try {
                if (!Storage::disk('public')->exists($bid->encrypted_file_path)) {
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
            } catch (\Throwable $e) {
                Log::error('Failed to decrypt bid file', [
                    'bid_id' => $bid->id,
                    'project_id' => $project->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
