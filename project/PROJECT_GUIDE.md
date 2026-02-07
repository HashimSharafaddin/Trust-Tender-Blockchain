# TrustTender - Comprehensive Technical Guide

A practical guide for developers new to PHP/Laravel who want to understand and contribute to this blockchain-integrated bidding platform.

---

## Table of Contents

1. [Project Overview & Structure](#1-project-overview--structure)
2. [Environment Setup & Installation](#2-environment-setup--installation)
3. [Request Flow (MVC Pattern)](#3-request-flow-mvc-pattern)
4. [Data Management (Eloquent ORM)](#4-data-management-eloquent-orm)
5. [Blockchain Integration](#5-blockchain-integration)
6. [Encryption & Security Logic](#6-encryption--security-logic)
7. [Frontend & JavaScript Role](#7-frontend--javascript-role)
8. [Web3 Integration](#8-web3-integration)
9. [Project Flow Diagrams](#9-project-flow-diagrams)

---

## 1. Project Overview & Structure

### What is TrustTender?

TrustTender is a **blockchain-enabled tender/bidding platform** built with Laravel. It allows:

- **Clients** to create projects/tenders with specific requirements
- **Contractors** to submit encrypted bids
- **Admins** to manage users and oversee the platform
- **Smart Contracts** to ensure transparent, tamper-proof winner selection

The platform uses **Polygon blockchain** for immutability and the **lowest compliant bid** is automatically selected as the winner by the smart contract.

### Laravel Directory Structure

```
project/
├── app/                    # Application code
│   ├── Http/
│   │   ├── Controllers/    # Handle HTTP requests
│   │   │   ├── Admin/      # Admin panel controllers
│   │   │   ├── Client/     # Client dashboard controllers
│   │   │   └── Contractor/ # Contractor dashboard controllers
│   │   └── Middleware/     # Request filters (auth, verification)
│   ├── Models/             # Database models (Eloquent ORM)
│   ├── Services/           # Business logic services
│   │   ├── BlockchainService.php  # Blockchain operations
│   │   └── CryptoService.php      # Encryption operations
│   ├── Helpers/            # Utility functions
│   └── View/Components/    # Reusable Blade components
│
├── routes/
│   └── web.php             # All web routes (URLs -> Controllers)
│
├── resources/
│   ├── views/              # Blade templates (HTML)
│   │   ├── admin-views/    # Admin panel views
│   │   ├── client-views/   # Client dashboard views
│   │   ├── contractor-views/ # Contractor dashboard views
│   │   ├── layouts/        # Base layout templates
│   │   └── components/     # Reusable UI components
│   ├── js/                 # JavaScript source files
│   │   ├── Web3Service.js  # Client-side blockchain interaction
│   │   └── app.js          # Main application JS
│   └── css/                # Stylesheets
│
├── database/
│   ├── migrations/         # Database schema definitions
│   └── seeders/            # Sample data generators
│
├── config/
│   ├── app.php             # Application configuration
│   ├── auth.php            # Authentication guards
│   ├── blockchain.php      # Blockchain settings
│   └── database.php        # Database connection
│
├── scripts/
│   └── blockchain/         # Node.js scripts for blockchain operations
│       ├── createProject.mjs
│       ├── submitBid.mjs
│       └── selectWinner.mjs
│
├── storage/
│   └── app/blockchain/     # Contract ABI and deployment info
│
├── contract.sol            # Solidity smart contract source
└── .env                    # Environment variables (secrets)
```

### Key Models

| Model | Purpose |
|-------|---------|
| `Client` | Companies that create tenders |
| `Contractor` | Companies that submit bids |
| `Admin` | Platform administrators |
| `Project` | A tender/project with requirements |
| `Bid` | A contractor's bid on a project |
| `Notification` | System notifications |
| `ArchivedDocument` | File attachments |

---

## 2. Environment Setup & Installation

### Prerequisites

- **PHP 8.2+** with extensions: `openssl`, `pdo`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`
- **Composer** (PHP package manager)
- **Node.js 18+** and **npm**
- **MySQL 8.0+** or **MariaDB**
- **Git**

### Step-by-Step Installation

#### 1. Clone the Repository

```bash
git clone <repository-url>
cd bedding/project
```

#### 2. Install PHP Dependencies

```bash
composer install
```

This reads `composer.json` and installs all Laravel packages into the `vendor/` folder.

#### 3. Install JavaScript Dependencies

```bash
npm install
```

This reads `package.json` and installs frontend packages (Alpine.js, ethers.js, Vite, etc.) into `node_modules/`.

#### 4. Configure Environment Variables

```bash
cp .env.example .env
```

Edit `.env` with your settings:



```env
# Application
APP_NAME=TrustTender
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=blockchain_bedding_db
DB_USERNAME=root
DB_PASSWORD=

# Timezone (important for blockchain deadline sync)
APP_TIMEZONE=Asia/Riyadh

# Blockchain Configuration
BLOCKCHAIN_ENABLED=true
BLOCKCHAIN_NETWORK=amoy
BLOCKCHAIN_CHAIN_ID=80002
# Use rpc-amoy.polygon.technology (polygon-amoy.drpc.org does NOT support eth_getTransactionReceipt)
BLOCKCHAIN_RPC_URL=https://rpc-amoy.polygon.technology
BLOCKCHAIN_CONTRACT_ADDRESS=paste your address
BLOCKCHAIN_ADMIN_PRIVATE_KEY=your_private_key_here
```

#### 5. Generate Application Key

```bash
php artisan key:generate
```

This creates a unique encryption key stored in `APP_KEY` (used by Laravel's encryption).

#### 6. Run Database Migrations

```bash
php artisan migrate
```

This creates all database tables defined in `database/migrations/`.

#### 7. Create Storage Symlink

```bash
php artisan storage:link
```

This creates a symbolic link from `public/storage` to `storage/app/public` for file access.

#### 8. Build Frontend Assets

```bash
npm run build
```

For development with hot reload:

```bash
npm run dev
```

#### 9. Start the Development Server

```bash
php artisan serve
```

Visit `http://localhost:8000` in your browser.

### Laragon Setup (Windows)

If using Laragon:

1. Place the project in `C:\laragon\www\bedding\`
2. Configure a virtual host: `bedding.test`
3. Start Apache/Nginx and MySQL from Laragon
4. Access via `http://bedding.test`

---

## 3. Request Flow (MVC Pattern)

Laravel follows the **Model-View-Controller (MVC)** architectural pattern. Here's how a user request flows through the system:

```
User Request → Route → Middleware → Controller → Model → View → Response
```

### Detailed Example: Creating a Project

Let's trace the flow when a client creates a new project:

#### Step 1: Route Definition (`routes/web.php`)

```php
Route::group(['prefix' => 'client', 'as' => 'client.'], function () {
    // Protected routes (authenticated client only)
    Route::middleware(['auth.client', 'verify.client'])->group(function () {
        Route::group(['prefix' => 'projects', 'as' => 'projects.'], function () {
            Route::get('/create', [ClientProjectController::class, 'create'])->name('create');
            Route::post('/prepare', [ClientProjectController::class, 'prepareProject'])->name('prepare');
            Route::post('/store', [ClientProjectController::class, 'store'])->name('store');
        });
    });
});
```

**Explanation:**
- `Route::get('/create', ...)` - When someone visits `/client/projects/create`, call the `create` method
- `middleware(['auth.client', 'verify.client'])` - First check if user is logged in and verified
- `->name('create')` - Give this route a name for use in code: `route('client.projects.create')`

#### Step 2: Middleware (`app/Http/Middleware/AuthenticateClient.php`)

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateClient
{
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is logged in as a client
        if (!Auth::guard('client')->check()) {
            return redirect()->route('welcome');
        }
        
        // If authenticated, continue to the controller
        return $next($request);
    }
}
```

**Explanation:**
- Middleware acts as a "gatekeeper" before the request reaches the controller
- `Auth::guard('client')->check()` verifies the user is logged in using the 'client' guard
- If not authenticated, redirect to welcome page; otherwise, proceed

#### Step 3: Controller (`app/Http/Controllers/Client/ProjectController.php`)

```php
<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    /**
     * Show the form for creating a new project.
     */
    public function create()
    {
        // Get configuration data for the form
        $conditions = \App\Helpers\ConfigHelper::getConditions();
        $majors = \App\Helpers\ConfigHelper::getMajors();
        $categories = \App\Helpers\ConfigHelper::getCategories();

        // Return a view with the data
        return view('client-views.pages.projects.create', [
            'title' => translate('create_project'),
            'conditions' => $conditions,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }

    /**
     * Store a newly created project in storage.
     */
    public function store(Request $request)
    {
        // Get the authenticated client
        $client = Auth::guard('client')->user();

        // Validate the incoming request data
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'deadline' => 'required|date',
            'conditions' => 'required|json',
            'min_amount' => 'required|numeric|min:0',
            'max_amount' => 'required|numeric|min:0',
        ]);

        // Create the project in the database
        $project = new Project();
        $project->title = $validated['title'];
        $project->description = $validated['description'];
        $project->deadline = $validated['deadline'];
        $project->client_id = $client->id;
        $project->status = Project::STATUS_ACTIVE;
        $project->transaction_hash = $validated['transaction_hash'];
        $project->save();

        // Return JSON response or redirect
        return response()->json([
            'success' => true,
            'message' => translate('project_created_successfully'),
            'redirect' => route('client.projects.list')
        ]);
    }
}
```

**Key Concepts:**
- `Auth::guard('client')->user()` - Get the currently logged-in client
- `$request->validate([...])` - Validate input data with rules
- `new Project()` / `$project->save()` - Create and save to database
- `return view(...)` - Render a Blade template
- `return response()->json(...)` - Return JSON for AJAX requests

#### Step 4: Blade View (`resources/views/client-views/pages/projects/create.blade.php`)

```blade
@extends('layouts.client')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('create_project')" />
    
    <div class="space-y-6" x-data="projectForm()">
        <form method="POST" action="{{ route('client.projects.prepare') }}" 
              enctype="multipart/form-data" 
              @submit="submitForm($event)">
            @csrf
            
            <!-- Title -->
            <div>
                <label class="mb-1.5 block text-sm font-medium">
                    {{ translate('project_title') }}<span class="text-error-500">*</span>
                </label>
                <input type="text" name="title" value="{{ old('title') }}" 
                    placeholder="{{ translate('enter_project_title') }}"
                    class="h-11 w-full rounded-lg border px-4 py-2.5" 
                    required />
                @error('title')
                    <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                @enderror
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="bg-brand-500 rounded-lg px-6 py-3">
                {{ translate('create_project') }}
            </button>
        </form>
    </div>
@endsection
```

**Blade Syntax Explained:**
- `@extends('layouts.client')` - Use the client layout as the base template
- `@section('content')` - Define content for the 'content' section in the layout
- `{{ route('client.projects.prepare') }}` - Generate URL from route name
- `@csrf` - Include CSRF token for security (required for all POST forms)
- `{{ translate('project_title') }}` - Call helper function for translation
- `{{ old('title') }}` - Repopulate field with previous value if validation fails
- `@error('title')` - Display validation error for the 'title' field
- `x-data="projectForm()"` - Initialize Alpine.js component

---

## 4. Data Management (Eloquent ORM)

Eloquent is Laravel's **Object-Relational Mapper (ORM)**. It lets you work with database tables as PHP objects.

### Model Definition (`app/Models/Project.php`)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    // Fields that can be mass-assigned
    protected $fillable = [
        'title',
        'description',
        'deadline',
        'conditions',
        'min_amount',
        'max_amount',
        'client_id',
        'status',
        'on_chain_id',
        'transaction_hash',
    ];

    // Automatic type casting
    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',  // Convert to Carbon date object
            'status' => 'integer',
        ];
    }

    // Status constants
    const STATUS_ACTIVE = 1;
    const STATUS_TECHNICAL_EVALUATION = 2;
    const STATUS_READY_FOR_OPENING = 3;
    const STATUS_COMPLETED = 10;

    // Relationship: A project belongs to a client
    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    // Relationship: A project has many bids
    public function bids()
    {
        return $this->hasMany(Bid::class, 'project_id');
    }

    // Custom accessor (computed property)
    public function getWinnerBidAttribute()
    {
        return $this->bids()
            ->where("technical_status", Bid::TECHNICAL_STATUS_MATCHED)
            ->where("status", Bid::TECHNICAL_STATUS_MATCHED)
            ->first();
    }

    // Helper method
    public function deadlineHasPassed(): bool
    {
        return \Carbon\Carbon::now()->greaterThan($this->deadline);
    }
}
```

### Common Eloquent Operations

#### Creating Records

```php
// Method 1: Create and save in one step
$project = Project::create([
    'title' => 'New Project',
    'description' => 'Description here',
    'client_id' => $client->id,
    'status' => Project::STATUS_ACTIVE,
]);

// Method 2: Create instance, set properties, then save
$project = new Project();
$project->title = 'New Project';
$project->client_id = $client->id;
$project->save();
```

#### Reading Records

```php
// Find by ID
$project = Project::find($id);           // Returns null if not found
$project = Project::findOrFail($id);     // Throws 404 if not found

// Query with conditions
$projects = Project::where('status', Project::STATUS_ACTIVE)
    ->where('client_id', $client->id)
    ->orderBy('created_at', 'desc')
    ->get();

// Get first matching record
$project = Project::where('title', 'like', '%test%')->first();

// Check if record exists
$exists = Project::where('id', $projectId)->exists();
```

#### Updating Records

```php
// Method 1: Find and update
$project = Project::findOrFail($id);
$project->update([
    'status' => Project::STATUS_COMPLETED,
    'winner_tx_hash' => $transactionHash,
]);

// Method 2: Set properties and save
$project->status = Project::STATUS_COMPLETED;
$project->save();

// Bulk update
Project::where('status', Project::STATUS_ACTIVE)
    ->where('deadline', '<', now())
    ->update(['status' => Project::STATUS_TECHNICAL_EVALUATION]);
```

#### Working with Relationships

```php
// Eager loading (prevents N+1 query problem)
$projects = Project::with(['client', 'bids.contractor'])
    ->where('status', Project::STATUS_ACTIVE)
    ->get();

// Access relationship
$project = Project::with('client')->find($id);
echo $project->client->company_name;  // Access client data

// Query through relationship (whereHas)
$projectsWithBids = Project::whereHas('bids', function($query) use ($contractorId) {
    $query->where('contractor_id', $contractorId)
          ->where('technical_status', Bid::TECHNICAL_STATUS_MATCHED);
})
->with(['bids' => function($query) use ($contractorId) {
    $query->where('contractor_id', $contractorId);
}])
->get();

// Count related records
$projectsWithBidCounts = Project::withCount('bids')
    ->orderByDesc('bids_count')
    ->limit(5)
    ->get();

// Exclude records that have a relationship
$availableProjects = Project::where('status', Project::STATUS_ACTIVE)
    ->whereDoesntHave('bids', function($q) use ($contractor) {
        $q->where('contractor_id', $contractor->id);
    })
    ->get();
```

#### Complex Query Example

```php
// Dashboard statistics with grouping
$topMajors = Project::query()
    ->select(['major', DB::raw('COUNT(*) as projects_count')])
    ->whereNotNull('major')
    ->where('major', '!=', '')
    ->groupBy('major')
    ->orderByDesc('projects_count')
    ->limit(5)
    ->get();

// Search with multiple conditions
$query->where(function($q) use ($search) {
    $q->where('title', 'like', "%{$search}%")
      ->orWhere('description', 'like', "%{$search}%")
      ->orWhereHas('client', function($clientQuery) use ($search) {
          $clientQuery->where('company_name', 'like', "%{$search}%");
      });
});
```

---

## 5. Blockchain Integration

The platform integrates with the **Polygon blockchain** to ensure transparency and immutability in the bidding process.

### Architecture Overview

```
┌──────────────────────────────────────────────────────────────────┐
│                        Laravel Backend                            │
│  ┌─────────────────┐    ┌─────────────────┐                      │
│  │ BlockchainService│───▶│ Node.js Scripts │──────┐              │
│  │     (PHP)       │    │   (ethers.js)   │      │              │
│  └─────────────────┘    └─────────────────┘      │              │
└──────────────────────────────────────────────────┼──────────────┘
                                                   │
┌──────────────────────────────────────────────────┼──────────────┐
│                     Browser/Client                │              │
│  ┌─────────────────┐    ┌─────────────────┐      │              │
│  │  Web3Service.js │───▶│    MetaMask     │──────┼──────────────┤
│  │   (ethers.js)   │    │    (Wallet)     │      │              │
│  └─────────────────┘    └─────────────────┘      │              │
└──────────────────────────────────────────────────┼──────────────┘
                                                   ▼
                                    ┌─────────────────────────┐
                                    │   Polygon Blockchain    │
                                    │   (TrustTender Smart    │
                                    │      Contract)          │
                                    └─────────────────────────┘
```

### Backend Service (`app/Services/BlockchainService.php`)

The `BlockchainService` acts as a bridge between Laravel and the blockchain:

```php
<?php

namespace App\Services;

class BlockchainService
{
    private $contractAddress;
    private $isConnected = false;

    public function __construct()
    {
        $this->contractAddress = config('blockchain.contract.address');
        $this->isConnected = config('blockchain.enabled', false);
    }

    /**
     * Read on-chain project state using the public `projects(projectId)` mapping.
     */
    public function getProjectState(int $projectId): array
    {
        $rpcUrl = $this->getRpcUrl();
        $abiPath = config('blockchain.abi_path');

        // Call Node.js script to interact with blockchain
        $payload = $this->runNodeScript(
            base_path('scripts/blockchain/getProjectState.mjs'),
            [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
            ]
        );

        return [
            'projectId' => (int) $payload['projectId'],
            'deadline' => (int) $payload['deadline'],
            'minAmount' => (string) $payload['minAmount'],
            'maxAmount' => (string) $payload['maxAmount'],
            'isOpened' => (bool) $payload['isOpened'],
            'bidsCount' => (int) $payload['bidsCount'],
            'winner' => (string) $payload['winner'],
        ];
    }

    /**
     * Create a project on the blockchain
     */
    public function createProject(
        int $projectId,
        string $clientAddress,
        int $deadlineTimestamp,
        int $minAmount,
        int $maxAmount,
        string $projectInfoHash
    ): string {
        $payload = $this->runNodeScript(
            base_path('scripts/blockchain/createProject.mjs'),
            [
                '--rpcUrl', $this->getRpcUrl(),
                '--privateKey', $this->getAdminPrivateKey(),
                '--contractAddress', $this->contractAddress,
                '--projectId', (string) $projectId,
                '--clientAddress', $clientAddress,
                '--deadline', (string) $deadlineTimestamp,
                '--minAmount', (string) $minAmount,
                '--maxAmount', (string) $maxAmount,
                '--projectInfoHash', $projectInfoHash,
            ]
        );

        return $payload['transactionHash'];
    }

    /**
     * Verify transaction receipts on-chain
     */
    public function verifyBidSubmissionTransaction(
        int $projectId,
        string $transactionHash,
        ?string $bidderEvmAddress = null
    ): array {
        $payload = $this->runNodeScript(
            base_path('scripts/blockchain/getBidSubmissionReceipt.mjs'),
            [
                '--transactionHash', $transactionHash,
                '--projectId', (string) $projectId,
                '--bidder', $bidderEvmAddress,
            ]
        );

        return [
            'success' => !empty($payload['success']),
            'projectId' => (int) $payload['projectId'],
            'bidder' => $payload['bidder'] ?? null,
        ];
    }

    /**
     * Run a Node.js script and parse JSON output.
     */
    private function runNodeScript(string $scriptPath, array $args): array
    {
        $nodeBin = $this->resolveNodeBin();
        $cmdParts = array_merge([$nodeBin, $scriptPath], $args);
        $cmd = implode(' ', array_map('escapeshellarg', $cmdParts));

        // Execute the command and capture output
        $process = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path());

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new Exception('Node script failed');
        }

        return json_decode($stdout, true);
    }

    /**
     * Sync server time with blockchain time
     */
    public function syncAndGetBlockchainTime(int $thresholdSeconds = 60): array
    {
        $serverTime = time();
        $blockchainTime = $this->getBlockchainTimestamp();
        
        $driftSigned = $serverTime - $blockchainTime;
        
        // Cache the drift for deadline calculations
        Cache::store('file')->put('blockchain.time_drift', $driftSigned, 300);

        return [
            'blockchain_timestamp' => $blockchainTime,
            'server_timestamp' => $serverTime,
            'drift_seconds' => abs($driftSigned),
        ];
    }
}
```

### Node.js Scripts (`scripts/blockchain/`)

The PHP backend calls Node.js scripts because ethers.js (the Ethereum library) runs in JavaScript:

**Example: `scripts/blockchain/submitBid.mjs`**

```javascript
import { ethers } from 'ethers';
import fs from 'fs';

// Parse command line arguments
const args = process.argv.slice(2);
const rpcUrl = getArg('--rpcUrl');
const privateKey = getArg('--privateKey');
const contractAddress = getArg('--contractAddress');
const abiPath = getArg('--abiPath');
const projectId = getArg('--projectId');
const bidHash = getArg('--bidHash');
const amount = getArg('--amount');

// Connect to blockchain
const provider = new ethers.JsonRpcProvider(rpcUrl);
const wallet = new ethers.Wallet(privateKey, provider);

// Load contract ABI
const abi = JSON.parse(fs.readFileSync(abiPath, 'utf8'));
const contract = new ethers.Contract(contractAddress, abi, wallet);

// Send transaction
const tx = await contract.submitBid(
    BigInt(projectId),
    bidHash,
    technicalHash,
    BigInt(amount)
);

// Wait for confirmation
const receipt = await tx.wait();

// Output result as JSON for PHP to parse
console.log(JSON.stringify({
    transactionHash: tx.hash,
    blockNumber: receipt.blockNumber,
    status: receipt.status,
}));
```

### Smart Contract Functions

The TrustTender smart contract (`contract.sol`) provides these main functions:

| Function | Description | Called By |
|----------|-------------|-----------|
| `createProject()` | Register a new project on-chain | Client |
| `submitBid()` | Submit encrypted bid hash | Contractor |
| `updateTechnicalEvaluation()` | Mark bid as compliant/non-compliant | Client |
| `openProjectAndSelectWinner()` | Open project and auto-select winner | Client |

---

## 6. Encryption & Security Logic

### CryptoService (`app/Services/CryptoService.php`)

The platform uses **hybrid encryption** (RSA + AES-256) to protect bid files:

```php
<?php

namespace App\Services;

class CryptoService
{
    private const AES_CIPHER = 'aes-256-cbc';
    private const AES_KEY_LENGTH = 32;  // 256 bits
    private const IV_LENGTH = 16;        // 128 bits

    /**
     * Create a new wallet with RSA public/private key pair
     */
    public function createWallet(): array
    {
        // Generate 2048-bit RSA key pair
        $config = [
            "digest_alg" => "sha256",
            "private_key_bits" => 2048,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        ];

        $resource = openssl_pkey_new($config);
        
        // Export private key
        openssl_pkey_export($resource, $privateKey);
        
        // Get public key
        $keyDetails = openssl_pkey_get_details($resource);
        $publicKey = $keyDetails['key'];
        
        // Generate address from public key hash
        $address = $this->hashData($publicKey);

        return [
            'address' => $address,
            'public_key' => $publicKey,
            'private_key' => $privateKey,
        ];
    }

    /**
     * Encrypt data using hybrid encryption
     * 
     * Why hybrid? RSA can only encrypt small data. So we:
     * 1. Generate random AES key
     * 2. Encrypt the actual data with AES (fast, unlimited size)
     * 3. Encrypt the AES key with RSA (secure key exchange)
     */
    public function encryptData(string $data, string $recipientPublicKey): array
    {
        // Generate random AES key and IV
        $aesKey = random_bytes(self::AES_KEY_LENGTH);
        $iv = random_bytes(self::IV_LENGTH);

        // Encrypt data with AES-256-CBC
        $encryptedContent = openssl_encrypt(
            $data,
            self::AES_CIPHER,
            $aesKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        // Encrypt the AES key with recipient's RSA public key
        $publicKeyResource = openssl_pkey_get_public($recipientPublicKey);
        openssl_public_encrypt($aesKey, $encryptedKey, $publicKeyResource);

        return [
            'encrypted_content' => base64_encode($encryptedContent),
            'encrypted_key' => base64_encode($encryptedKey),
            'iv' => base64_encode($iv),
        ];
    }

    /**
     * Decrypt data using hybrid decryption
     */
    public function decryptData(
        string $encryptedContent,
        string $encryptedKey,
        string $iv,
        string $recipientPrivateKey
    ): string {
        // Decode base64 values
        $encryptedContentRaw = base64_decode($encryptedContent);
        $encryptedKeyRaw = base64_decode($encryptedKey);
        $ivRaw = base64_decode($iv);

        // Decrypt AES key with private key
        $privateKeyResource = openssl_pkey_get_private($recipientPrivateKey);
        openssl_private_decrypt($encryptedKeyRaw, $aesKey, $privateKeyResource);

        // Decrypt content with AES
        $decryptedData = openssl_decrypt(
            $encryptedContentRaw,
            self::AES_CIPHER,
            $aesKey,
            OPENSSL_RAW_DATA,
            $ivRaw
        );

        return $decryptedData;
    }

    /**
     * Hash data using SHA-256
     */
    public function hashData(string $content): string
    {
        return hash('sha256', $content);
    }
}
```

### How Bid Encryption Works

```
┌─────────────────────────────────────────────────────────────────┐
│                     BID SUBMISSION FLOW                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  1. Contractor uploads bid file                                  │
│                    ▼                                             │
│  2. Backend reads file content                                   │
│                    ▼                                             │
│  3. Encrypt file with CLIENT's public key                        │
│     ┌─────────────────────────────────────────┐                 │
│     │ CryptoService::encryptData(             │                 │
│     │   $fileContent,                         │                 │
│     │   $client->public_key                   │                 │
│     │ )                                       │                 │
│     └─────────────────────────────────────────┘                 │
│                    ▼                                             │
│  4. Store encrypted file + encrypted key + IV in database        │
│                    ▼                                             │
│  5. Hash the encrypted content → bidHash (for blockchain)        │
│                    ▼                                             │
│  6. Submit bidHash to smart contract                             │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

### Middleware Security

**Authentication Middleware:**

```php
// app/Http/Middleware/AuthenticateClient.php
public function handle(Request $request, Closure $next): Response
{
    if (!Auth::guard('client')->check()) {
        return redirect()->route('welcome');
    }
    return $next($request);
}

// app/Http/Middleware/VerifyClient.php
public function handle(Request $request, Closure $next): Response
{
    $client = Auth::guard('client')->user();
    
    // Check if client is verified by admin
    if ($client && !$client->is_verified) {
        Auth::guard('client')->logout();
        return redirect()->route('client.login')
            ->with('error', 'Your account is pending verification.');
    }

    return $next($request);
}
```

### Password Hashing

Laravel uses bcrypt for password hashing:

```php
// During registration
$contractor = Contractor::create([
    'email' => $validated['email'],
    'password' => Hash::make($validated['password']),  // Bcrypt hash
]);

// During login verification
if (Hash::check($request->password, $contractor->password)) {
    // Password matches
    Auth::guard('contractor')->login($contractor);
}

// Models automatically hash password using 'hashed' cast
protected function casts(): array
{
    return [
        'password' => 'hashed',  // Auto-hash when setting
    ];
}
```

---

## 7. Frontend & JavaScript Role

### JavaScript Architecture

The frontend uses:
- **Alpine.js** - Lightweight reactive framework (like Vue but simpler)
- **ethers.js** - Ethereum/Polygon blockchain interaction
- **Vite** - Build tool for compiling assets

### Alpine.js Components

Alpine.js is used for dynamic UI interactions without a full framework:

**Wallet Connection Component (`resources/js/app.js`):**

```javascript
import Alpine from 'alpinejs';

// Define wallet connection component
Alpine.data('walletConnect', () => ({
    connected: false,
    address: '',
    configUrl: '/api/blockchain-config',
    checkWalletUrl: '/api/check-wallet',
    
    async init() {
        // Check if wallet was previously connected
        if (window.ethereum && window.ethereum.selectedAddress) {
            this.address = window.ethereum.selectedAddress;
            this.connected = true;
        }
    },
    
    async connect() {
        if (!window.ethereum) {
            alert('Please install MetaMask wallet');
            return;
        }
        
        try {
            // Request wallet connection
            const accounts = await window.ethereum.request({
                method: 'eth_requestAccounts'
            });
            
            this.address = accounts[0];
            this.connected = true;
            
            // Validate network
            const config = await fetch(this.configUrl).then(r => r.json());
            const chainId = await window.ethereum.request({
                method: 'eth_chainId'
            });
            
            if (parseInt(chainId, 16) !== parseInt(config.chainId)) {
                alert('Please switch to ' + config.networkName);
            }
        } catch (error) {
            console.error('Wallet connection failed:', error);
        }
    }
}));

Alpine.start();
```

**Using in Blade Template:**

```blade
<div x-data="walletConnect()">
    <template x-if="!connected">
        <button @click="connect()" class="btn btn-primary">
            Connect Wallet
        </button>
    </template>
    
    <template x-if="connected">
        <div>
            <span>Connected: </span>
            <span x-text="address.slice(0, 6) + '...' + address.slice(-4)"></span>
        </div>
    </template>
</div>
```

### Project Form Component

The project creation form uses Alpine.js for complex interactions:

```javascript
// resources/js/projectForm.js
Alpine.data('projectForm', () => ({
    // State
    isSubmitting: false,
    isPreparing: false,
    awaitingSigning: false,
    addedConditions: [],
    selectedMajor: '',
    selectedCategory: '',
    
    // Initialize from data attribute
    init() {
        const formData = JSON.parse(this.$el.dataset.projectForm || '{}');
        this.conditions = formData.conditions || [];
        this.majors = formData.majors || [];
    },
    
    // Handle form submission with blockchain signing
    async submitForm(event) {
        event.preventDefault();
        this.isPreparing = true;
        
        try {
            // Step 1: Prepare project (validate + get blockchain params)
            const prepareResponse = await fetch('/client/projects/prepare', {
                method: 'POST',
                body: new FormData(event.target),
            }).then(r => r.json());
            
            if (!prepareResponse.success) {
                throw new Error(prepareResponse.message);
            }
            
            // Step 2: Sign transaction in wallet
            this.isPreparing = false;
            this.awaitingSigning = true;
            
            const { createProject, hashProjectInfo } = await import('./Web3Service.js');
            
            const projectInfoHash = await hashProjectInfo(
                prepareResponse.title,
                prepareResponse.description,
                prepareResponse.attachment_urls
            );
            
            const result = await createProject(
                prepareResponse.project_id,
                prepareResponse.client_evm_address,
                prepareResponse.deadline_ts,
                prepareResponse.min_amount,
                prepareResponse.max_amount,
                projectInfoHash
            );
            
            // Step 3: Confirm with backend
            this.awaitingSigning = false;
            this.isSubmitting = true;
            
            const formData = new FormData(event.target);
            formData.append('transaction_hash', result.transactionHash);
            formData.append('project_id', prepareResponse.project_id);
            formData.append('project_info_hash', projectInfoHash);
            
            const storeResponse = await fetch('/client/projects/store', {
                method: 'POST',
                body: formData,
            }).then(r => r.json());
            
            if (storeResponse.success) {
                window.location.href = storeResponse.redirect;
            }
        } catch (error) {
            alert('Error: ' + error.message);
        } finally {
            this.isPreparing = false;
            this.awaitingSigning = false;
            this.isSubmitting = false;
        }
    }
}));
```

---

## 8. Web3 Integration

### Web3Service.js (`resources/js/Web3Service.js`)

This service handles all client-side blockchain interactions:

```javascript
import { BrowserProvider, Contract, sha256, toUtf8Bytes } from 'ethers';

let config = null;

/**
 * Load blockchain config from the backend API
 */
export async function getBlockchainConfig(configUrl = '/api/blockchain-config') {
    if (config) return config;
    
    const res = await fetch(configUrl);
    if (!res.ok) throw new Error('Failed to load blockchain config');
    
    config = await res.json();
    return config;
}

/**
 * Connect to user's wallet (MetaMask)
 */
export async function connectWallet() {
    if (!window.ethereum) {
        throw new Error('No wallet found. Please install MetaMask.');
    }
    
    const provider = new BrowserProvider(window.ethereum);
    const accounts = await provider.send('eth_requestAccounts', []);
    
    if (!accounts || !accounts[0]) {
        throw new Error('No account selected');
    }
    
    const signer = await provider.getSigner();
    return await signer.getAddress();
}

/**
 * Validate the user is on the correct network
 */
export async function validateNetwork(cfg) {
    if (!cfg) cfg = await getBlockchainConfig();
    
    const provider = new BrowserProvider(window.ethereum);
    const network = await provider.getNetwork();
    const currentChainId = Number(network.chainId);
    const expectedChainId = parseInt(cfg.chainId, 10);
    
    if (currentChainId !== expectedChainId) {
        return {
            ok: false,
            message: `Please switch your wallet to ${cfg.networkName}`
        };
    }
    
    return { ok: true };
}

/**
 * Get contract instance connected to user's signer
 */
export async function getContractWithSigner(cfg = null) {
    if (!cfg) cfg = await getBlockchainConfig();
    
    const provider = new BrowserProvider(window.ethereum);
    const signer = await provider.getSigner();
    const contract = new Contract(cfg.contractAddress, cfg.abi, signer);
    
    return { contract, signer };
}

/**
 * Create a project on-chain (client signs)
 */
export async function createProject(
    projectId,
    clientAddress,
    deadline,
    minAmount,
    maxAmount,
    projectInfoHash
) {
    const cfg = await getBlockchainConfig();
    await validateNetworkOrThrow(cfg);
    
    const { contract } = await getContractWithSigner(cfg);
    
    // Call smart contract function
    const tx = await contract.createProject(
        BigInt(projectId),
        clientAddress,
        BigInt(deadline),
        BigInt(minAmount),
        BigInt(maxAmount),
        toBytes32(projectInfoHash)
    );
    
    // Wait for transaction to be mined
    const receipt = await tx.wait();
    
    return {
        transactionHash: tx.hash,
        receipt
    };
}

/**
 * Submit a bid on-chain (contractor signs)
 */
export async function submitBid(projectOnChainId, bidHash, technicalHash, amount) {
    const cfg = await getBlockchainConfig();
    await validateNetworkOrThrow(cfg);
    
    const { contract } = await getContractWithSigner(cfg);
    
    const tx = await contract.submitBid(
        BigInt(projectOnChainId),
        toBytes32(bidHash),
        toBytes32(technicalHash),
        BigInt(amount)
    );
    
    const receipt = await tx.wait();
    
    return {
        transactionHash: tx.hash,
        receipt
    };
}

/**
 * Open project and select winner in a single transaction
 */
export async function openProjectAndSelectWinner(projectOnChainId, projectInfoHash) {
    const cfg = await getBlockchainConfig();
    await validateNetworkOrThrow(cfg);
    
    const { contract } = await getContractWithSigner(cfg);
    
    const tx = await contract.openProjectAndSelectWinner(
        BigInt(projectOnChainId),
        toBytes32(projectInfoHash)
    );
    
    const receipt = await tx.wait();
    
    // Parse WinnerSelected event from receipt
    let winner = null;
    let winningAmount = null;
    
    if (receipt && receipt.logs) {
        const iface = contract.interface;
        for (const log of receipt.logs) {
            try {
                const parsed = iface.parseLog(log);
                if (parsed && parsed.name === 'WinnerSelected') {
                    winner = parsed.args.winner;
                    winningAmount = String(parsed.args.winningAmount);
                    break;
                }
            } catch (_) {}
        }
    }
    
    return {
        transactionHash: tx.hash,
        winner,
        winningAmount
    };
}

/**
 * Hash project info for integrity verification
 */
export async function hashProjectInfo(title, description, attachmentUrls) {
    const payload = {
        title: title || '',
        description: description || '',
        attachments: Array.isArray(attachmentUrls) ? attachmentUrls.slice().sort() : []
    };
    
    const json = JSON.stringify(payload);
    
    // Use Web Crypto API for hashing
    const encoder = new TextEncoder();
    const data = encoder.encode(json);
    const digest = await crypto.subtle.digest('SHA-256', data);
    const hashArray = Array.from(new Uint8Array(digest));
    const hashHex = hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    
    return '0x' + hashHex;
}

// Helper: Normalize hash to bytes32 format
function toBytes32(hash) {
    let h = hash.startsWith('0x') ? hash.slice(2) : hash;
    h = h.toLowerCase().replace(/[^a-f0-9]/g, '');
    if (h.length !== 64) throw new Error('Hash must be 32 bytes');
    return '0x' + h;
}
```

### API Endpoints for Web3

**BlockchainConfigController:**

```php
// app/Http/Controllers/BlockchainConfigController.php
public function __invoke(Request $request)
{
    return response()->json([
        'chainId' => config('blockchain.chain_id'),
        'networkName' => config('blockchain.network'),
        'contractAddress' => config('blockchain.contract.address'),
        'abi' => json_decode(File::get(config('blockchain.abi_path'))),
    ]);
}
```

**CheckWalletController:**

```php
// app/Http/Controllers/CheckWalletController.php
public function __invoke(Request $request)
{
    $address = $request->input('address');
    
    // Check if wallet is already registered
    $existsInClients = Client::where('evm_address', $address)->exists();
    $existsInContractors = Contractor::where('evm_address', $address)->exists();
    
    return response()->json([
        'exists' => $existsInClients || $existsInContractors,
    ]);
}
```

---

## 9. Project Flow Diagrams

### Complete Bidding Process Flow

```mermaid
sequenceDiagram
    participant C as Client
    participant LB as Laravel Backend
    participant BC as Blockchain (Polygon)
    participant CO as Contractor
    
    Note over C,BC: Project Creation Phase
    C->>LB: Create Project Form
    LB->>LB: Validate & Reserve Project ID
    LB-->>C: Return project_id, deadline_ts
    C->>BC: Sign createProject() via MetaMask
    BC-->>C: Transaction Hash
    C->>LB: Confirm with tx_hash
    LB->>BC: Verify transaction receipt
    LB->>LB: Save project to database
    
    Note over CO,BC: Bid Submission Phase
    CO->>LB: View available projects
    LB-->>CO: Project list
    CO->>LB: Submit bid (file + amount)
    LB->>LB: Encrypt bid file with Client's public key
    LB->>LB: Generate bidHash, technicalHash
    LB-->>CO: Return hashes for signing
    CO->>BC: Sign submitBid() via MetaMask
    BC-->>CO: Transaction Hash
    CO->>LB: Confirm with tx_hash
    LB->>BC: Verify BidSubmitted event
    LB->>LB: Save bid to database
    
    Note over C,BC: Technical Evaluation Phase
    C->>LB: View bids for evaluation
    LB-->>C: Anonymous bids (no contractor info)
    C->>LB: Evaluate bid conditions
    C->>BC: Sign updateTechnicalEvaluation()
    BC-->>C: Transaction Hash
    C->>LB: Confirm evaluation
    LB->>BC: Verify TechnicalEvaluationUpdated event
    
    Note over C,BC: Winner Selection Phase
    C->>LB: Request to open project
    LB->>BC: Read project state (deadline check)
    LB-->>C: Confirm deadline passed
    C->>BC: Sign openProjectAndSelectWinner()
    BC->>BC: Auto-select lowest compliant bid
    BC-->>C: WinnerSelected event
    C->>LB: Confirm with tx_hash
    LB->>BC: Verify events & extract winner
    LB->>LB: Update project status & notify winner
```

### User Authentication Flow

```mermaid
sequenceDiagram
    participant U as User
    participant MW as Middleware
    participant C as Controller
    participant DB as Database
    
    U->>MW: Request /client/dashboard
    MW->>MW: Check Auth::guard('client')
    
    alt Not Authenticated
        MW-->>U: Redirect to /welcome
    else Authenticated
        MW->>MW: Check is_verified
        alt Not Verified
            MW-->>U: Redirect to login with error
        else Verified
            MW->>C: Pass request to controller
            C->>DB: Fetch dashboard data
            DB-->>C: Return data
            C-->>U: Render dashboard view
        end
    end
```

### Encryption Flow

```mermaid
flowchart TD
    A[Contractor Uploads Bid File] --> B[Read File Content]
    B --> C[Generate Random AES Key]
    C --> D[Encrypt File with AES-256-CBC]
    D --> E[Encrypt AES Key with Client RSA Public Key]
    E --> F[Store Encrypted File + Encrypted Key + IV]
    F --> G[Hash Encrypted Content → bidHash]
    G --> H[Submit bidHash to Blockchain]
    
    subgraph Decryption by Client
        I[Client Retrieves Encrypted Bid]
        I --> J[Decrypt AES Key with Private RSA Key]
        J --> K[Decrypt File Content with AES Key]
        K --> L[Read Original Bid File]
    end
```

### Project Status State Machine

```mermaid
stateDiagram-v2
    [*] --> Active: Project Created
    Active --> TechnicalEvaluation: Deadline Passed
    TechnicalEvaluation --> ReadyForOpening: All Bids Evaluated
    ReadyForOpening --> Completed: Winner Selected
    Completed --> [*]
    
    note right of Active
        Status = 1
        Contractors can submit bids
    end note
    
    note right of TechnicalEvaluation
        Status = 2
        Client evaluates bids
    end note
    
    note right of ReadyForOpening
        Status = 3
        Ready for on-chain opening
    end note
    
    note right of Completed
        Status = 10
        Winner announced
    end note
```

---

## Quick Reference

### Common Artisan Commands

```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Database
php artisan migrate              # Run migrations
php artisan migrate:rollback     # Undo last migration
php artisan migrate:fresh        # Drop all & re-migrate
php artisan db:seed              # Run seeders

# Development
php artisan serve                # Start dev server
php artisan route:list           # List all routes
php artisan tinker               # Interactive PHP shell

# Generate
php artisan make:controller Name # Create controller
php artisan make:model Name -m   # Create model + migration
php artisan make:middleware Name # Create middleware
```

### Important Files to Know

| File | Purpose |
|------|---------|
| `routes/web.php` | All URL routes |
| `.env` | Environment configuration |
| `config/blockchain.php` | Blockchain settings |
| `app/Services/BlockchainService.php` | Blockchain operations |
| `app/Services/CryptoService.php` | Encryption logic |
| `resources/js/Web3Service.js` | Client-side Web3 |
| `contract.sol` | Smart contract source |

### Debug Tips

```php
// Dump and die (stop execution and show variable)
dd($variable);

// Dump but continue
dump($variable);

// Log to storage/logs/laravel.log
Log::info('Message', ['data' => $data]);
Log::error('Error occurred', ['exception' => $e->getMessage()]);

// In Blade templates
{{ dd($variable) }}
```

---

## Need Help?

1. **Laravel Documentation**: https://laravel.com/docs
2. **Eloquent ORM**: https://laravel.com/docs/eloquent
3. **Blade Templates**: https://laravel.com/docs/blade
4. **Alpine.js**: https://alpinejs.dev/
5. **ethers.js**: https://docs.ethers.org/v6/
6. **Polygon Docs**: https://polygon.technology/developers
