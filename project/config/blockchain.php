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

    'network' => env('BLOCKCHAIN_NETWORK', 'polygon'), // polygon, ethereum, bsc, etc.

    'chain_id' => env('BLOCKCHAIN_CHAIN_ID', '137'), // Polygon Mainnet: 137, Mumbai: 80001

    // RPC URL - must support eth_getTransactionReceipt (drpc.org polygon-amoy does NOT). Test with: node scripts/blockchain/test-rpc-endpoint.mjs <url>
    'rpc_url' => env('BLOCKCHAIN_RPC_URL', 'https://rpc-amoy.polygon.technology'),

    /*
    |--------------------------------------------------------------------------
    | Contract Deployment Information
    |--------------------------------------------------------------------------
    */

    'contract' => [
        'address' => env('BLOCKCHAIN_CONTRACT_ADDRESS', '0xf6fC7Eb894806c4dce009B5Dd383d9b4b22E6A30'),
        'name' => 'TrustTender',
        'version' => '1.0.0',
        'deployment' => [
            'transaction_hash' => env('BLOCKCHAIN_DEPLOYMENT_TX', '0x6ba7d8b4a2a3d307b8d13ef3975067e4b43487aa9bcf95bd4926d762def5dcd7'),
            'block_number' => env('BLOCKCHAIN_DEPLOYMENT_BLOCK', '32868645'),
            'block_hash' => env('BLOCKCHAIN_DEPLOYMENT_BLOCK_HASH', '0x770ad666100625818ef95ab65c72a0e93235baa8eb82ec74a5c775b8f5f476e7'),
            'deployer_address' => env('BLOCKCHAIN_DEPLOYER_ADDRESS', '0x86EE1f1A488257AF65dC0cbD2118aA10C4B0d491'),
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
        'address' => env('BLOCKCHAIN_ADMIN_ADDRESS', '0x86EE1f1A488257AF65dC0cbD2118aA10C4B0d491'),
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
        'enabled' => env('BLOCKCHAIN_EVENTS_ENABLED', false),
        'sync_interval' => env('BLOCKCHAIN_EVENTS_SYNC_INTERVAL', 60), // seconds
    ],

];

