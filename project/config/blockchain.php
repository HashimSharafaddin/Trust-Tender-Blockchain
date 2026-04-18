<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Blockchain Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for TrustTender smart contract integration.
    | This file contains deployment information and network settings.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Network Configuration
    |--------------------------------------------------------------------------
    */

    'network' => env('BLOCKCHAIN_NETWORK', 'amoy'), // polygon, ethereum, bsc, etc.

    'chain_id' => env('BLOCKCHAIN_CHAIN_ID', '80002'), // Polygon Mainnet: 137, Mumbai: 80001, Amoy: 80002

    // RPC URL - must support eth_getTransactionReceipt (drpc.org polygon-amoy does NOT). Test with: node scripts/blockchain/test-rpc-endpoint.mjs <url>
    'rpc_url' => env('BLOCKCHAIN_RPC_URL', 'https://rpc-amoy.polygon.technology'),

    /*
    |--------------------------------------------------------------------------
    | Contract Deployment Information
    |--------------------------------------------------------------------------
    */

    'contract' => [
        'address' => env('BLOCKCHAIN_CONTRACT_ADDRESS', '0x122400B4729494e79DA1A4dAD8031eFf5DA26C5C'),
        'name' => 'TrustTender',
        'version' => '1.0.0',
        'deployment' => [
            'transaction_hash' => env('BLOCKCHAIN_DEPLOYMENT_TX', '0x58a26da0ef2a19eb604f0b8e114d8bb68119279fcdcd05fbbe2ed5f039387658'),
            'block_number' => env('BLOCKCHAIN_DEPLOYMENT_BLOCK', '33996583'),
            'block_hash' => env('BLOCKCHAIN_DEPLOYMENT_BLOCK_HASH', '0x799220e8cbf525530c1eb0abb9eaefb1412744218625da0865a8b2851b85b8b1'),
            'deployer_address' => env('BLOCKCHAIN_DEPLOYER_ADDRESS', '0xe6Fe6bD3b92f93e9141b2d87923c48c5dDC79937'),
            'deployed_at' => env('BLOCKCHAIN_DEPLOYED_AT', '2025-01-20T00:00:00Z'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Wallet Configuration
    |--------------------------------------------------------------------------
    |
    | The admin wallet address that deployed the contract.
    | This address has admin privileges on the smart contract.
    |
    */

    'admin' => [
        'address' => env('BLOCKCHAIN_ADMIN_ADDRESS', '0xe6Fe6bD3b92f93e9141b2d87923c48c5dDC79937'),
        'private_key' => env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', ''), // NEVER commit this to version control
    ],

    /*
    |--------------------------------------------------------------------------
    | ABI File Path
    |--------------------------------------------------------------------------
    |
    | Path to the contract ABI JSON file.
    |
    */

    'abi_path' => storage_path('app/blockchain/TrustTender.abi.json'),

    /*
    |--------------------------------------------------------------------------
    | Connection Settings
    |--------------------------------------------------------------------------
    */

    'enabled' => env('BLOCKCHAIN_ENABLED', true),

    'gas_limit' => env('BLOCKCHAIN_GAS_LIMIT', 500000),

    'gas_price' => env('BLOCKCHAIN_GAS_PRICE', null), // null = auto

    'timeout' => env('BLOCKCHAIN_TIMEOUT', 30), // seconds

    /*
    |--------------------------------------------------------------------------
    | Node.js Runtime (for ethers scripts)
    |--------------------------------------------------------------------------
    |
    | On Windows (Laragon/Apache), PHP may not inherit your user PATH, so "node"
    | may not be found. Set BLOCKCHAIN_NODE_BIN to a full path to node.exe.
    |
    */

    'node_bin' => env('BLOCKCHAIN_NODE_BIN', 'node'),

    /*
    |--------------------------------------------------------------------------
    | Event Listening
    |--------------------------------------------------------------------------
    */

    'events' => [
        'enabled' => env('BLOCKCHAIN_EVENTS_ENABLED', true),
        'sync_interval' => env('BLOCKCHAIN_EVENTS_SYNC_INTERVAL', 60), // seconds
    ],

];

