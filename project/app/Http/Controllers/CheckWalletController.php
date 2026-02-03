<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Contractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Check if an EVM wallet address is already registered in the given type (client or contractor only).
 * Used by registration views to show duplicate-wallet error before submit.
 */
class CheckWalletController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $address = $request->query('address') ?? $request->input('address');
        $address = is_string($address) ? trim($address) : '';
        $type = $request->query('type') ?? $request->input('type');
        $type = is_string($type) ? strtolower(trim($type)) : '';

        if ($address === '' || !preg_match('/^0x[a-fA-F0-9]{40}$/', $address)) {
            return response()->json([
                'available' => false,
                'message' => 'Invalid wallet address.',
            ], 422);
        }

        if (!in_array($type, ['client', 'contractor'], true)) {
            return response()->json([
                'available' => false,
                'message' => 'Invalid type. Use client or contractor.',
            ], 422);
        }

        $normalized = strtolower($address);
        $exists = $type === 'client'
            ? Client::whereRaw('LOWER(evm_address) = ?', [$normalized])->exists()
            : Contractor::whereRaw('LOWER(evm_address) = ?', [$normalized])->exists();

        if ($exists) {
            return response()->json([
                'available' => false,
                'message' => translate('wallet_already_registered'),
            ]);
        }

        return response()->json(['available' => true]);
    }
}
