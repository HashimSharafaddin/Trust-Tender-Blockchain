<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class CryptoService
{
    /**
     * RSA key configuration for wallet generation
     */
    private const RSA_KEY_CONFIG = [
        "digest_alg" => "sha256",
        "private_key_bits" => 2048,
        "private_key_type" => OPENSSL_KEYTYPE_RSA,
    ];

    /**
     * Temporary config file created for OpenSSL (for cleanup)
     */
    private ?string $tempConfigFile = null;

    /**
     * Temporary directory created for OpenSSL config (for cleanup)
     */
    private ?string $tempConfigDir = null;


    private function getOpenSslConfigPath(): ?string
    {
        // Check if OPENSSL_CONF environment variable is set
        $envConfig = getenv('OPENSSL_CONF');
        if ($envConfig && file_exists($envConfig) && is_readable($envConfig)) {
            return realpath($envConfig) ?: $envConfig;
        }

        // Check PHP installation directories (where OpenSSL config might be bundled with PHP)
        $phpDir = PHP_BINDIR;
        if ($phpDir) {
            $phpBaseDir = dirname($phpDir);
            $phpConfigPaths = [
                $phpBaseDir . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                $phpBaseDir . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'openssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                $phpBaseDir . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            ];
            foreach ($phpConfigPaths as $phpConfigPath) {
                if (file_exists($phpConfigPath) && is_readable($phpConfigPath)) {
                    return realpath($phpConfigPath) ?: $phpConfigPath;
                }
            }
        }

        // Check Laragon's PHP extras directories (if they exist)
        $laragonRoot = getenv('LARAGON_ROOT') ?: 'C:\\laragon';
        if ($laragonRoot && is_dir($laragonRoot)) {
            $phpVersions = [PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, (string)PHP_MAJOR_VERSION];
            foreach ($phpVersions as $phpVer) {
                $laragonPhpPath = $laragonRoot . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'php' . DIRECTORY_SEPARATOR . 'php' . $phpVer . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf';
                if (file_exists($laragonPhpPath) && is_readable($laragonPhpPath)) {
                    return realpath($laragonPhpPath) ?: $laragonPhpPath;
                }
            }
        }

        // Check standalone OpenSSL installations (if user installed separately)
        $standalonePaths = [
            'C:\\OpenSSL-Win64\\bin\\openssl.cnf',
            'C:\\OpenSSL-Win32\\bin\\openssl.cnf',
            'C:\\Program Files\\OpenSSL-Win64\\bin\\openssl.cnf',
            'C:\\Program Files (x86)\\OpenSSL-Win32\\bin\\openssl.cnf',
        ];
        foreach ($standalonePaths as $path) {
            if (file_exists($path) && is_readable($path)) {
                return realpath($path) ?: $path;
            }
        }

        // No existing config file found - we'll create a temporary one
        // Return null so the code will create a temp config file
        return null;
    }

    /**
     * Get OpenSSL error messages
     *
     * @return string
     */
    private function getOpenSslErrors(): string
    {
        $errors = [];
        while (($error = openssl_error_string()) !== false) {
            $errors[] = $error;
        }
        return !empty($errors) ? implode('; ', array_reverse($errors)) : 'Unknown OpenSSL error';
    }


    private function createTempOpenSslConfig(): ?string
    {
        try {
            $dirCandidates = [];

            // Prefer Laravel storage (usually writable on Windows/Laragon)
            if (function_exists('storage_path')) {
                $dirCandidates[] = storage_path('app' . DIRECTORY_SEPARATOR . 'openssl');
                $dirCandidates[] = storage_path('framework' . DIRECTORY_SEPARATOR . 'cache');
                $dirCandidates[] = storage_path('framework' . DIRECTORY_SEPARATOR . 'sessions');
            }

            // Fallback to system temp
            $dirCandidates[] = sys_get_temp_dir();

            $baseDir = null;
            foreach ($dirCandidates as $candidate) {
                if (!$candidate) {
                    continue;
                }
                if (!is_dir($candidate)) {
                    @mkdir($candidate, 0777, true);
                }
                if (is_dir($candidate) && is_writable($candidate)) {
                    $baseDir = $candidate;
                    break;
                }
            }

            if (!$baseDir) {
                return null;
            }

            // Create a unique subdirectory for this operation
            $configDir = $baseDir . DIRECTORY_SEPARATOR . 'openssl_' . uniqid('', true);
            if (!@mkdir($configDir, 0777, true) && !is_dir($configDir)) {
                return null;
            }

            $configDirAbsolute = realpath($configDir) ?: $configDir;

            // Create the randfile in the HOME directory (as specified in config)
            // On Windows, OpenSSL often expects an existing writable file.
            $randFile = $configDirAbsolute . DIRECTORY_SEPARATOR . '.rnd';
            $randOk = false;
            try {
                $handle = @fopen($randFile, 'wb');
                if ($handle) {
                    @fclose($handle);
                    $randOk = is_writable($randFile);
                }
            } catch (\Throwable $e) {
                $randOk = false;
            }

            $configFile = $configDirAbsolute . DIRECTORY_SEPARATOR . 'openssl.cnf';

            // Use forward slashes in config content (often safer for OpenSSL on Windows)
            $configDirForConfig = PHP_OS_FAMILY === 'Windows'
                ? str_replace('\\', '/', $configDirAbsolute)
                : $configDirAbsolute;

            $configContent = null;
            if ($randOk) {
                $randFileForConfig = PHP_OS_FAMILY === 'Windows'
                    ? str_replace('\\', '/', $randFile)
                    : $randFile;

                $configContent = sprintf(<<<'CONFIG'
HOME = %s
RANDFILE = %s

[ req ]
default_bits = 2048
distinguished_name = req_distinguished_name
prompt = no

[ req_distinguished_name ]
countryName = US
stateOrProvinceName = State
localityName = City
organizationName = Organization
organizationalUnitName = Unit
commonName = localhost
emailAddress = admin@localhost
CONFIG,
                    $configDirForConfig,
                    $randFileForConfig
                );
            } else {
                // Minimal config without RANDFILE
                $configContent = sprintf(<<<'CONFIG'
HOME = %s

[ req ]
default_bits = 2048
distinguished_name = req_distinguished_name
prompt = no

[ req_distinguished_name ]
countryName = US
stateOrProvinceName = State
localityName = City
organizationName = Organization
organizationalUnitName = Unit
commonName = localhost
emailAddress = admin@localhost
CONFIG,
                    $configDirForConfig
                );
            }

            $written = @file_put_contents($configFile, $configContent);
            if ($written === false || !file_exists($configFile)) {
                // Cleanup on failure
                if (is_string($randFile) && file_exists($randFile)) {
                    @unlink($randFile);
                }
                if (is_dir($configDir)) {
                    @rmdir($configDir);
                }
                return null;
            }

            // Make sure it's readable
            if (!is_readable($configFile)) {
                // On Windows chmod is a no-op; still fine to try.
                @chmod($configFile, 0644);
            }

            // File sanity check (very small file implies write failure)
            $size = @filesize($configFile);
            if ($size !== false && $size < 20) {
                @unlink($configFile);
                if (is_string($randFile) && file_exists($randFile)) {
                    @unlink($randFile);
                }
                if (is_dir($configDir)) {
                    @rmdir($configDir);
                }
                return null;
            }

            $this->tempConfigFile = realpath($configFile) ?: $configFile;
            $this->tempConfigDir = $configDir;

            return $this->tempConfigFile;
        } catch (\Throwable $e) {
            Log::warning('Failed to create temporary OpenSSL config', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * AES encryption cipher method
     */
    private const AES_CIPHER = 'aes-256-cbc';

    /**
     * AES key length in bytes (256 bits = 32 bytes)
     */
    private const AES_KEY_LENGTH = 32;

    /**
     * IV length in bytes for AES-256-CBC (16 bytes)
     */
    private const IV_LENGTH = 16;

    /**
     * Create a new wallet with public/private key pair and address
     *
     * @return array{address: string, public_key: string, private_key: string}
     * @throws Exception
     */
    public function createWallet(): array
    {
        $tempConfigFile = null;
        $originalOpenSslConf = getenv('OPENSSL_CONF');

        try {
            // Try multiple approaches to generate the key pair (Windows/Laragon compatibility)
            $resource = false;
            $lastError = '';

            // Approach 1: Try with explicit config file path
            $configPath = $this->getOpenSslConfigPath();
            if ($configPath !== null) {
                $config = self::RSA_KEY_CONFIG;
                $config['config'] = $configPath;
                // Also set environment variable for consistency
                putenv('OPENSSL_CONF=' . $configPath);
                $resource = @openssl_pkey_new($config);
                if ($resource === false) {
                    $lastError = $this->getOpenSslErrors();
                }
            }

            // Approach 2: Try with minimal config (no config file specified)
            if ($resource === false) {
                // Clear environment variable to use defaults
                if ($originalOpenSslConf !== false) {
                    putenv('OPENSSL_CONF=' . $originalOpenSslConf);
                } else {
                    putenv('OPENSSL_CONF');
                }
                $config = self::RSA_KEY_CONFIG;
                // Don't set config key - let OpenSSL use system defaults
                $resource = @openssl_pkey_new($config);
                if ($resource === false) {
                    $lastError = $this->getOpenSslErrors();
                }
            }

            // Approach 3: Try with even simpler config
            if ($resource === false) {
                $resource = @openssl_pkey_new([
                    'private_key_bits' => 2048,
                    'private_key_type' => OPENSSL_KEYTYPE_RSA,
                ]);
                if ($resource === false) {
                    $lastError = $this->getOpenSslErrors();
                }
            }

            // Approach 4: Create a temporary minimal config file for Windows
            // This is especially important when no OpenSSL installation exists (like in Laragon)
            if ($resource === false && PHP_OS_FAMILY === 'Windows') {
                $tempConfigFile = $this->createTempOpenSslConfig();
                if ($tempConfigFile && file_exists($tempConfigFile)) {
                    // Get absolute path - critical for Windows
                    $absoluteConfigPath = realpath($tempConfigFile);
                    if (!$absoluteConfigPath) {
                        // If realpath fails, use the original path but verify it exists
                        $absoluteConfigPath = $tempConfigFile;
                        if (!file_exists($absoluteConfigPath)) {
                            $lastError = 'Temp config file was created but cannot be accessed';
                            $this->cleanupTempConfig();
                            // Will fall through to throw exception below
                        }
                    }

                    // Verify file is readable
                    if (!is_readable($absoluteConfigPath)) {
                        @chmod($absoluteConfigPath, 0644);
                    }

                    // Set environment variable BEFORE generating key (critical for Windows)
                    // Use native Windows path format (backslashes) for environment variable
                    putenv('OPENSSL_CONF=' . $absoluteConfigPath);
                    $_ENV['OPENSSL_CONF'] = $absoluteConfigPath;
                    $_SERVER['OPENSSL_CONF'] = $absoluteConfigPath;

                    // Also pass config in the array (use forward slashes in config array)
                    $config = self::RSA_KEY_CONFIG;
                    $configPathForArray = str_replace('\\', '/', $absoluteConfigPath);
                    $config['config'] = $configPathForArray;

                    $resource = @openssl_pkey_new($config);
                    if ($resource === false) {
                        $lastError = $this->getOpenSslErrors();
                        // Clean up on failure
                        $this->cleanupTempConfig();
                        if ($originalOpenSslConf !== false) {
                            putenv('OPENSSL_CONF=' . $originalOpenSslConf);
                            $_ENV['OPENSSL_CONF'] = $originalOpenSslConf;
                            $_SERVER['OPENSSL_CONF'] = $originalOpenSslConf;
                        } else {
                            putenv('OPENSSL_CONF');
                            unset($_ENV['OPENSSL_CONF']);
                            unset($_SERVER['OPENSSL_CONF']);
                        }
                    } else {
                        // Success! Keep the temp config file for export
                        // Don't cleanup yet - we need it for export
                    }
                } else {
                    $lastError = 'Failed to create temporary OpenSSL config file';
                }
            }

            if ($resource === false) {
                $this->cleanupTempConfig();
                if ($originalOpenSslConf !== false) {
                    putenv('OPENSSL_CONF=' . $originalOpenSslConf);
                } else {
                    putenv('OPENSSL_CONF');
                }
                throw new Exception('Failed to generate key pair: ' . ($lastError ?: 'Unknown OpenSSL error. Please ensure OpenSSL extension is properly installed.'));
            }

            // Export private key
            // On Windows, openssl_pkey_export can be problematic with config files
            // We'll try multiple approaches
            $privateKey = '';
            $exportSuccess = false;

            // Clear any previous OpenSSL errors first
            while (openssl_error_string() !== false) {}

            // Approach 1: Try export with explicit configargs if we have temp config
            if ($tempConfigFile && file_exists($tempConfigFile) && is_readable($tempConfigFile)) {
                // Use absolute path - verify it exists and is readable
                $actualConfigPath = realpath($tempConfigFile);
                if (!$actualConfigPath) {
                    $actualConfigPath = $tempConfigFile;
                }

                // On Windows, use native path format (backslashes) for environment variable
                // OpenSSL on Windows sometimes expects native format
                $envConfigPath = PHP_OS_FAMILY === 'Windows'
                    ? $actualConfigPath  // Keep native format for Windows
                    : $actualConfigPath;

                // Ensure environment variable is set with native path
                putenv('OPENSSL_CONF=' . $envConfigPath);
                $_ENV['OPENSSL_CONF'] = $envConfigPath;
                $_SERVER['OPENSSL_CONF'] = $envConfigPath;

                // Verify the environment variable was set correctly
                $verifyEnv = getenv('OPENSSL_CONF');

                // Try with configargs parameter (4th parameter)
                // Some PHP versions support passing config in configargs
                try {
                    // Use forward slashes in configargs array (OpenSSL expects this in config)
                    $configForArgs = str_replace('\\', '/', $actualConfigPath);
                    $exportSuccess = @openssl_pkey_export($resource, $privateKey, null, ['config' => $configForArgs]);
                } catch (\Exception $e) {
                    // configargs might not be supported, continue to next approach
                    Log::debug('openssl_pkey_export with configargs failed', ['error' => $e->getMessage()]);
                }

                // If that didn't work, try with native path format
                if (!$exportSuccess) {
                    while (openssl_error_string() !== false) {}
                    try {
                        $exportSuccess = @openssl_pkey_export($resource, $privateKey, null, ['config' => $actualConfigPath]);
                    } catch (\Exception $e) {
                        Log::debug('openssl_pkey_export with native path failed', ['error' => $e->getMessage()]);
                    }
                }
            }

            // Approach 2: Try export with environment variable (should be set from approach 1)
            if (!$exportSuccess) {
                while (openssl_error_string() !== false) {}
                $exportSuccess = @openssl_pkey_export($resource, $privateKey);
            }

            // Approach 3: Try exporting to a temporary file, then read it
            // This sometimes works better on Windows when direct export fails
            if (!$exportSuccess && $tempConfigFile && file_exists($tempConfigFile)) {
                while (openssl_error_string() !== false) {}

                $tempKeyFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'private_key_' . uniqid() . '.pem';

                // Try using openssl_pkey_export_to_file if available (PHP 8.0+)
                if (function_exists('openssl_pkey_export_to_file')) {
                    try {
                        $actualConfigPath = realpath($tempConfigFile) ?: $tempConfigFile;
                        putenv('OPENSSL_CONF=' . $actualConfigPath);
                        $_ENV['OPENSSL_CONF'] = $actualConfigPath;
                        $_SERVER['OPENSSL_CONF'] = $actualConfigPath;

                        $fileExportSuccess = @openssl_pkey_export_to_file($resource, $tempKeyFile, null, ['config' => $actualConfigPath]);
                        if (!$fileExportSuccess) {
                            $fileExportSuccess = @openssl_pkey_export_to_file($resource, $tempKeyFile);
                        }

                        if ($fileExportSuccess && file_exists($tempKeyFile) && is_readable($tempKeyFile)) {
                            $privateKey = file_get_contents($tempKeyFile);
                            if (!empty($privateKey)) {
                                $exportSuccess = true;
                                @unlink($tempKeyFile);
                            }
                        }
                    } catch (\Exception $e) {
                        // File export failed, continue
                    }
                    if (file_exists($tempKeyFile)) {
                        @unlink($tempKeyFile);
                    }
                }
            }

            // Approach 4: Keep config file available and try one more time
            // Sometimes OpenSSL needs the file to exist even if it's not being actively used
            if (!$exportSuccess && $tempConfigFile && file_exists($tempConfigFile)) {
                while (openssl_error_string() !== false) {}

                // Ensure environment variable is definitely set with absolute path
                $absoluteConfigPath = realpath($tempConfigFile) ?: $tempConfigFile;
                putenv('OPENSSL_CONF=' . $absoluteConfigPath);
                $_ENV['OPENSSL_CONF'] = $absoluteConfigPath;
                $_SERVER['OPENSSL_CONF'] = $absoluteConfigPath;

                // Verify file exists and is readable
                if (is_readable($absoluteConfigPath)) {
                    // Try export one more time with verified config
                    $exportSuccess = @openssl_pkey_export($resource, $privateKey);
                }
            }

            // Approach 5: Final attempt - try without config (resource should be self-contained)
            if (!$exportSuccess) {
                while (openssl_error_string() !== false) {}

                // Save current config
                $currentConf = getenv('OPENSSL_CONF');

                // Completely clear all config references
                putenv('OPENSSL_CONF');
                unset($_ENV['OPENSSL_CONF']);
                unset($_SERVER['OPENSSL_CONF']);

                // Try export without any config file
                // The resource should contain everything needed
                $exportSuccess = @openssl_pkey_export($resource, $privateKey);

                // Restore config even if it failed (for cleanup)
                if ($currentConf !== false) {
                    putenv('OPENSSL_CONF=' . $currentConf);
                    $_ENV['OPENSSL_CONF'] = $currentConf;
                    $_SERVER['OPENSSL_CONF'] = $currentConf;
                }
            }

            if (!$exportSuccess) {
                $this->cleanupTempConfig();
                if ($originalOpenSslConf !== false) {
                    putenv('OPENSSL_CONF=' . $originalOpenSslConf);
                    $_ENV['OPENSSL_CONF'] = $originalOpenSslConf;
                    $_SERVER['OPENSSL_CONF'] = $originalOpenSslConf;
                } else {
                    putenv('OPENSSL_CONF');
                    unset($_ENV['OPENSSL_CONF']);
                    unset($_SERVER['OPENSSL_CONF']);
                }
                throw new Exception('Failed to export private key: ' . $this->getOpenSslErrors());
            }

            // Keep temp config available until we're completely done
            // Don't cleanup yet - we still need it potentially

            // Get public key details
            $keyDetails = openssl_pkey_get_details($resource);
            if ($keyDetails === false) {
                throw new Exception('Failed to get key details: ' . openssl_error_string());
            }

            $publicKey = $keyDetails['key'];

            // Generate wallet address from public key hash
            $address = $this->hashData($publicKey);

            // Clean up the resource
            @openssl_free_key($resource);

            // Final cleanup - ensure temp config is removed
            $this->cleanupTempConfig();

            // Restore original environment variable one more time to be sure
            if ($originalOpenSslConf !== false) {
                putenv('OPENSSL_CONF=' . $originalOpenSslConf);
                $_ENV['OPENSSL_CONF'] = $originalOpenSslConf;
            } else {
                putenv('OPENSSL_CONF');
                unset($_ENV['OPENSSL_CONF']);
            }

            return [
                'address' => $address,
                'public_key' => $publicKey,
                'private_key' => $privateKey,
            ];
        } catch (Exception $e) {
            // Ensure cleanup happens even on exception
            $this->cleanupTempConfig();
            if (isset($originalOpenSslConf)) {
                if ($originalOpenSslConf !== false) {
                    putenv('OPENSSL_CONF=' . $originalOpenSslConf);
                    $_ENV['OPENSSL_CONF'] = $originalOpenSslConf;
                } else {
                    putenv('OPENSSL_CONF');
                    unset($_ENV['OPENSSL_CONF']);
                }
            }
            Log::error('CryptoService::createWallet failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Wallet creation failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Encrypt data using hybrid encryption (AES-256 for data, RSA for key encryption)
     *
     * @param string $data The data to encrypt
     * @param string $recipientPublicKey The recipient's public key (PEM format)
     * @return array{encrypted_content: string, encrypted_key: string, iv: string}
     * @throws Exception
     */
    public function encryptData(string $data, string $recipientPublicKey): array
    {
        try {
            // Validate recipient public key
            $publicKeyResource = openssl_pkey_get_public($recipientPublicKey);
            if ($publicKeyResource === false) {
                throw new Exception('Invalid recipient public key: ' . openssl_error_string());
            }

            // Generate random AES-256 key
            $aesKey = random_bytes(self::AES_KEY_LENGTH);

            // Generate random IV for AES-256-CBC
            $iv = random_bytes(self::IV_LENGTH);

            // Encrypt data using AES-256-CBC
            $encryptedContent = openssl_encrypt(
                $data,
                self::AES_CIPHER,
                $aesKey,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($encryptedContent === false) {
                openssl_free_key($publicKeyResource);
                throw new Exception('AES encryption failed: ' . openssl_error_string());
            }

            // Encrypt the AES key using recipient's public key (RSA)
            $encryptedKey = '';
            if (!openssl_public_encrypt($aesKey, $encryptedKey, $publicKeyResource)) {
                openssl_free_key($publicKeyResource);
                throw new Exception('RSA encryption failed: ' . openssl_error_string());
            }

            // Clean up
            openssl_free_key($publicKeyResource);

            // Return base64 encoded values for safe storage/transmission
            return [
                'encrypted_content' => base64_encode($encryptedContent),
                'encrypted_key' => base64_encode($encryptedKey),
                'iv' => base64_encode($iv),
            ];
        } catch (Exception $e) {
            Log::error('CryptoService::encryptData failed', [
                'error' => $e->getMessage(),
                'data_length' => strlen($data),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Data encryption failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Decrypt data using hybrid decryption (RSA to decrypt AES key, then AES to decrypt data)
     *
     * @param string $encryptedContent Base64 encoded encrypted content
     * @param string $encryptedKey Base64 encoded encrypted AES key
     * @param string $iv Base64 encoded initialization vector
     * @param string $recipientPrivateKey The recipient's private key (PEM format)
     * @return string Decrypted raw content
     * @throws Exception
     */
    public function decryptData(
        string $encryptedContent,
        string $encryptedKey,
        string $iv,
        string $recipientPrivateKey
    ): string {
        try {
            // Validate recipient private key
            $privateKeyResource = openssl_pkey_get_private($recipientPrivateKey);
            if ($privateKeyResource === false) {
                throw new Exception('Invalid recipient private key: ' . openssl_error_string());
            }

            // Decode base64 values
            $encryptedContentRaw = base64_decode($encryptedContent, true);
            $encryptedKeyRaw = base64_decode($encryptedKey, true);
            $ivRaw = base64_decode($iv, true);

            // Validate base64 decoding
            if ($encryptedContentRaw === false || $encryptedKeyRaw === false || $ivRaw === false) {
                openssl_free_key($privateKeyResource);
                throw new Exception('Failed to decode base64 values');
            }

            // Validate IV length
            if (strlen($ivRaw) !== self::IV_LENGTH) {
                openssl_free_key($privateKeyResource);
                throw new Exception('Invalid IV length');
            }

            // Decrypt the AES key using recipient's private key (RSA)
            $aesKey = '';
            if (!openssl_private_decrypt($encryptedKeyRaw, $aesKey, $privateKeyResource)) {
                openssl_free_key($privateKeyResource);
                throw new Exception('RSA decryption failed: ' . openssl_error_string());
            }

            // Validate AES key length
            if (strlen($aesKey) !== self::AES_KEY_LENGTH) {
                openssl_free_key($privateKeyResource);
                $len = strlen($aesKey);
                $hint = ($len === 256) // RSA-2048 block size - wrong key produces full block
                    ? ' (likely key mismatch: private key does not match the public key used to encrypt)'
                    : " (got {$len} bytes, expected " . self::AES_KEY_LENGTH . ')';
                throw new Exception('Invalid AES key length after decryption' . $hint);
            }

            // Decrypt content using AES-256-CBC
            $decryptedData = openssl_decrypt(
                $encryptedContentRaw,
                self::AES_CIPHER,
                $aesKey,
                OPENSSL_RAW_DATA,
                $ivRaw
            );

            if ($decryptedData === false) {
                openssl_free_key($privateKeyResource);
                throw new Exception('AES decryption failed: ' . openssl_error_string());
            }

            // Clean up
            openssl_free_key($privateKeyResource);

            return $decryptedData;
        } catch (Exception $e) {
            Log::error('CryptoService::decryptData failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Data decryption failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Hash data using SHA-256 algorithm
     *
     * @param string $content The content to hash
     * @return string SHA-256 hash (hex encoded)
     */
    public function hashData(string $content): string
    {
        return hash('sha256', $content);
    }

    /**
     * Encrypt private key for secure storage
     *
     * @param string $privateKey The private key to encrypt
     * @param string $password The password for encryption
     * @return array{encrypted_private_key: string, iv: string}
     * @throws Exception
     */
    public function encryptPrivateKey(string $privateKey, string $password): array
    {
        try {
            // Derive key from password using PBKDF2
            $salt = random_bytes(16);
            $derivedKey = hash_pbkdf2('sha256', $password, $salt, 10000, self::AES_KEY_LENGTH, true);

            // Generate random IV
            $iv = random_bytes(self::IV_LENGTH);

            // Encrypt private key
            $encrypted = openssl_encrypt(
                $privateKey,
                self::AES_CIPHER,
                $derivedKey,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($encrypted === false) {
                throw new Exception('Private key encryption failed: ' . openssl_error_string());
            }

            return [
                'encrypted_private_key' => base64_encode($encrypted),
                'iv' => base64_encode($iv),
                'salt' => base64_encode($salt),
            ];
        } catch (Exception $e) {
            Log::error('CryptoService::encryptPrivateKey failed', [
                'error' => $e->getMessage(),
            ]);
            throw new Exception('Private key encryption failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Decrypt private key from secure storage
     *
     * @param string $encryptedPrivateKey Base64 encoded encrypted private key
     * @param string $iv Base64 encoded initialization vector
     * @param string $salt Base64 encoded salt
     * @param string $password The password for decryption
     * @return string Decrypted private key
     * @throws Exception
     */
    public function decryptPrivateKey(
        string $encryptedPrivateKey,
        string $iv,
        string $salt,
        string $password
    ): string {
        try {
            // Decode base64 values
            $encryptedRaw = base64_decode($encryptedPrivateKey, true);
            $ivRaw = base64_decode($iv, true);
            $saltRaw = base64_decode($salt, true);

            if ($encryptedRaw === false || $ivRaw === false || $saltRaw === false) {
                throw new Exception('Failed to decode base64 values');
            }

            // Derive key from password using PBKDF2
            $derivedKey = hash_pbkdf2('sha256', $password, $saltRaw, 10000, self::AES_KEY_LENGTH, true);

            // Decrypt private key
            $decrypted = openssl_decrypt(
                $encryptedRaw,
                self::AES_CIPHER,
                $derivedKey,
                OPENSSL_RAW_DATA,
                $ivRaw
            );

            if ($decrypted === false) {
                throw new Exception('Private key decryption failed: ' . openssl_error_string());
            }

            return $decrypted;
        } catch (Exception $e) {
            Log::error('CryptoService::decryptPrivateKey failed', [
                'error' => $e->getMessage(),
            ]);
            throw new Exception('Private key decryption failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Clean up temporary OpenSSL configuration file and directory
     *
     * @return void
     */
    private function cleanupTempConfig(): void
    {
        try {
            // Clean up config file
            if ($this->tempConfigFile && file_exists($this->tempConfigFile)) {
                @unlink($this->tempConfigFile);
                $this->tempConfigFile = null;
            }

            // Clean up directory and any remaining files
            if ($this->tempConfigDir && is_dir($this->tempConfigDir)) {
                $files = glob($this->tempConfigDir . DIRECTORY_SEPARATOR . '*');
                if ($files) {
                    foreach ($files as $file) {
                        if (is_file($file)) {
                            @unlink($file);
                        }
                    }
                }
                @rmdir($this->tempConfigDir);
                $this->tempConfigDir = null;
            }
        } catch (\Exception $e) {
            // Silently fail cleanup - temp files will be cleaned by system eventually
            Log::debug('Failed to cleanup temp OpenSSL config', [
                'file' => $this->tempConfigFile,
                'dir' => $this->tempConfigDir,
                'error' => $e->getMessage()
            ]);
        }
    }
}

