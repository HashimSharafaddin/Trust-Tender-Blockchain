<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;

/**
 * Exposes blockchain config (chain ID, network name, contract address, ABI) for client-side Web3.
 * Used by registration and project/bid views for Connect Wallet and signing.
 */
class BlockchainConfigController extends Controller
{
    public function __invoke(): JsonResponse
    {
        if (!(bool) config('blockchain.enabled', false)) {
            return response()->json([
                'enabled' => false,
                'chainId' => '',
                'networkName' => '',
                'contractAddress' => '',
                'abi' => [],
            ]);
        }

        $chainId = (string) config('blockchain.chain_id', '');
        $network = (string) config('blockchain.network', '');
        $networkName = ucfirst(strtolower($network));
        $contractAddress = (string) config('blockchain.contract.address', '');

        $abi = [];
        $abiPath = config('blockchain.abi_path');
        if ($abiPath && File::exists($abiPath)) {
            $abiJson = File::get($abiPath);
            $abi = json_decode($abiJson, true) ?: [];
        }

        return response()->json([
            'enabled' => true,
            'chainId' => $chainId,
            'networkName' => $networkName,
            'contractAddress' => $contractAddress,
            'abi' => $abi,
        ]);
    }
}
