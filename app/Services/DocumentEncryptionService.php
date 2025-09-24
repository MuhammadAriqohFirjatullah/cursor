<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Exception;

class DocumentEncryptionService
{
    private string $encryptionKey;
    private string $cipher = 'aes-256-gcm';

    public function __construct()
    {
        $this->encryptionKey = config('app.key');
        
        if (empty($this->encryptionKey)) {
            throw new Exception('Application encryption key is not set');
        }
    }

    /**
     * Encrypt a file using AES-256-GCM.
     */
    public function encryptFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        $fileContent = file_get_contents($filePath);
        if ($fileContent === false) {
            throw new Exception("Failed to read file: {$filePath}");
        }

        // Generate a random IV (Initialization Vector)
        $iv = random_bytes(12); // 96 bits for GCM mode

        // Encrypt the file content
        $encryptedContent = openssl_encrypt(
            $fileContent,
            $this->cipher,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($encryptedContent === false) {
            throw new Exception('Encryption failed');
        }

        // Combine IV, tag, and encrypted content
        $encryptedData = $iv . $tag . $encryptedContent;

        // Generate a unique filename for the encrypted file
        $originalFilename = basename($filePath);
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        $encryptedFilename = Str::random(32) . '.enc';

        // Save the encrypted file
        $encryptedFilePath = 'encrypted/' . $encryptedFilename;
        Storage::put($encryptedFilePath, $encryptedData);

        return [
            'encrypted_file_path' => $encryptedFilePath,
            'encrypted_filename' => $encryptedFilename,
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'original_size' => strlen($fileContent),
            'encrypted_size' => strlen($encryptedData),
        ];
    }

    /**
     * Decrypt a file using AES-256-GCM.
     */
    public function decryptFile(string $encryptedFilePath, string $iv, string $tag): string
    {
        if (!Storage::exists($encryptedFilePath)) {
            throw new Exception("Encrypted file not found: {$encryptedFilePath}");
        }

        $encryptedData = Storage::get($encryptedFilePath);
        if ($encryptedData === false) {
            throw new Exception("Failed to read encrypted file: {$encryptedFilePath}");
        }

        // Decode IV and tag
        $iv = base64_decode($iv);
        $tag = base64_decode($tag);

        if ($iv === false || $tag === false) {
            throw new Exception('Invalid IV or tag format');
        }

        // Extract the encrypted content (remove IV and tag from the data)
        $ivLength = strlen($iv);
        $tagLength = strlen($tag);
        $encryptedContent = substr($encryptedData, $ivLength + $tagLength);

        // Decrypt the content
        $decryptedContent = openssl_decrypt(
            $encryptedContent,
            $this->cipher,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($decryptedContent === false) {
            throw new Exception('Decryption failed - invalid key, IV, tag, or corrupted data');
        }

        return $decryptedContent;
    }

    /**
     * Generate a SHA-256 hash of the file content.
     */
    public function generateFileHash(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        $hash = hash_file('sha256', $filePath);
        if ($hash === false) {
            throw new Exception("Failed to generate hash for file: {$filePath}");
        }

        return $hash;
    }

    /**
     * Verify file integrity using SHA-256 hash.
     */
    public function verifyFileIntegrity(string $filePath, string $expectedHash): bool
    {
        try {
            $actualHash = $this->generateFileHash($filePath);
            return hash_equals($expectedHash, $actualHash);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Create a temporary decrypted file for processing.
     */
    public function createTemporaryDecryptedFile(string $encryptedFilePath, string $iv, string $tag): string
    {
        $decryptedContent = $this->decryptFile($encryptedFilePath, $iv, $tag);
        
        $tempPath = tempnam(sys_get_temp_dir(), 'decrypted_');
        if ($tempPath === false) {
            throw new Exception('Failed to create temporary file');
        }

        if (file_put_contents($tempPath, $decryptedContent) === false) {
            throw new Exception('Failed to write decrypted content to temporary file');
        }

        return $tempPath;
    }

    /**
     * Clean up temporary file.
     */
    public function cleanupTemporaryFile(string $tempPath): void
    {
        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    /**
     * Get encryption information for a file.
     */
    public function getEncryptionInfo(string $encryptedFilePath): array
    {
        if (!Storage::exists($encryptedFilePath)) {
            throw new Exception("Encrypted file not found: {$encryptedFilePath}");
        }

        $encryptedData = Storage::get($encryptedFilePath);
        $ivLength = 12; // 96 bits for GCM mode
        $tagLength = 16; // 128 bits for GCM mode

        $iv = substr($encryptedData, 0, $ivLength);
        $tag = substr($encryptedData, $ivLength, $tagLength);
        $encryptedContent = substr($encryptedData, $ivLength + $tagLength);

        return [
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'encrypted_size' => strlen($encryptedData),
            'content_size' => strlen($encryptedContent),
        ];
    }

    /**
     * Check if a file is encrypted.
     */
    public function isEncrypted(string $filePath): bool
    {
        try {
            $this->getEncryptionInfo($filePath);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
