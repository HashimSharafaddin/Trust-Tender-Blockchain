<?php

namespace App\Http\Controllers\Client\Auth;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ArchivedDocument;
use App\Services\CryptoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller{

    // The crypto service instance.

    /** @var CryptoService */
    protected $cryptoService;



    public function __construct(CryptoService $cryptoService){
        $this->cryptoService = $cryptoService;
    }


    // Show the client registration form.
    public function showRegistrationForm(){
        return view('client-views.pages.auth.register', ['title' => 'Client Registration']);
    }

    /**
     * Handle a client registration request.
     */
    public function register(Request $request){
        $blockchainEnabled = (bool) config('blockchain.enabled', false);
        $rules = [
            'email' => 'required|string|email|max:255|unique:clients',
            'password' => ['required', 'confirmed', Password::defaults()],
            'phone_number' => 'nullable|string|max:255',
            'mobile_number' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'person_name' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'license_number' => 'nullable|string|max:255',
            'license_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
        if ($blockchainEnabled) {
            $rules['evm_address'] = [
                'required',
                'string',
                'max:255',
                'regex:/^0x[a-fA-F0-9]{40}$/',
                function ($attribute, $value, $fail) {
                    $addr = strtolower(trim($value));
                    if (Client::whereRaw('LOWER(evm_address) = ?', [$addr])->exists()) {
                        $fail(translate('wallet_already_registered'));
                    }
                },
            ];
        }
        $validated = $request->validate($rules);

        // Generate wallet before creating the client (non-EVM, for app use - used to encrypt/decrypt bid files)
        $wallet = $this->cryptoService->createWallet();
        if (empty($wallet['private_key']) || empty($wallet['public_key'])) {
            throw new \RuntimeException('Failed to generate encryption keys. Please try again.');
        }

        // Encrypt RSA private key for secure storage (used to decrypt bid files after project opening)
        $encryptedPrivateKey = Crypt::encryptString($wallet['private_key']);

        // EVM address from Connect Wallet (client-side); no server-side private key stored
        $evmAddress = $blockchainEnabled ? trim($validated['evm_address']) : null;

        // Create the client
        $client = Client::create([
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone_number' => $validated['phone_number'] ?? null,
            'mobile_number' => $validated['mobile_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'person_name' => $validated['person_name'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'license_number' => $validated['license_number'] ?? null,
            'evm_address' => $evmAddress,
            'evm_encrypted_private_key' => null, // Client-side wallet only; user signs in browser
            'public_key' => $wallet['public_key'],
            'encrypted_private_key' => $encryptedPrivateKey,
            'verification_status' => 0, // Unapproved by default
            'verified_at' => null,
        ]);



        $data = [
            'title' =>  'new_client',
            'description' => 'new client is registered',
            'client_id' => $client->id,
            'person_name' => $client->person_name,
            'company_name' => $client->company_name,
            'type' => 'new_client',
        ];

        DB::table('notifications')->insert([
            'for_admin' => true,
            'data' => json_encode($data),
            'client_id' => $client->id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Handle license image upload
        if ($request->hasFile('license_image') && $request->file('license_image')->isValid()) {
            $file = $request->file('license_image');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();

            // Ensure the directory exists
            $directory = 'licenses/clients';
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory);
            }

            // On some Windows/PHP setups, UploadedFile::getRealPath() can be empty and break storeAs().
            // Use the temp pathname directly and stream it into the public disk.
            $tmpPath = method_exists($file, 'getPathname') ? $file->getPathname() : null;
            if (!$tmpPath || !is_file($tmpPath)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'license_image' => 'Upload failed. Please re-select the license image and try again.',
                    ]);
            }

            $storedRelativePath = trim($directory, '/').'/'.$filename;
            $stream = @fopen($tmpPath, 'rb');
            if (!$stream) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'license_image' => 'Upload failed (cannot read the uploaded file). Please try again.',
                    ]);
            }

            try {
                $stored = Storage::disk('public')->put($storedRelativePath, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $path = $stored ? $storedRelativePath : null;

            // Save to archived_documents only if path is valid
            if ($path) {
                ArchivedDocument::create([
                    'type' => 'license',
                    'file_path' => $path,
                    'client_id' => $client->id,
                    'contractor_id' => null,
                    'admin_id' => null,
                    'project_id' => null,
                ]);
            }
        }

        // Log in the client
        Auth::guard('client')->login($client);
        return redirect()->route('client.dashboard')->with('success', 'Registration successful! Your account is pending approval.');
    }
}
