<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\DocumentEncryptionService;
use App\Services\ClamAvService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class ProcessDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300; // 5 minutes
    public int $tries = 3;

    private Document $document;
    private bool $shouldEncrypt;

    /**
     * Create a new job instance.
     */
    public function __construct(Document $document, bool $shouldEncrypt = true)
    {
        $this->document = $document;
        $this->shouldEncrypt = $shouldEncrypt;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('Starting document processing', [
                'document_id' => $this->document->id,
                'filename' => $this->document->original_filename,
                'should_encrypt' => $this->shouldEncrypt
            ]);

            $filePath = $this->document->getFilePath();

            // Step 1: Virus scan with ClamAV
            $this->performVirusScan($filePath);

            // Step 2: Generate file hash
            $this->generateFileHash($filePath);

            // Step 3: Encrypt file if required
            if ($this->shouldEncrypt) {
                $this->encryptFile($filePath);
            }

            // Step 4: Generate thumbnail for images
            if ($this->document->isImage()) {
                $this->generateThumbnail($filePath);
            }

            // Step 5: Mark document as processed
            $this->document->update([
                'is_processed' => true,
            ]);

            Log::info('Document processing completed successfully', [
                'document_id' => $this->document->id,
                'filename' => $this->document->original_filename
            ]);

        } catch (Exception $e) {
            Log::error('Document processing failed', [
                'document_id' => $this->document->id,
                'filename' => $this->document->original_filename,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Mark document as failed processing
            $this->document->update([
                'is_processed' => false,
                'scan_result' => 'Processing failed: ' . $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Perform virus scan using ClamAV.
     */
    private function performVirusScan(string $filePath): void
    {
        $clamAvService = new ClamAvService();
        
        if (!$clamAvService->isAvailable()) {
            Log::warning('ClamAV is not available, skipping virus scan', [
                'document_id' => $this->document->id
            ]);
            
            $this->document->update([
                'is_clean' => true,
                'scan_result' => 'ClamAV unavailable - file accepted',
            ]);
            
            return;
        }

        $scanResult = $clamAvService->scanFile($filePath);

        $this->document->update([
            'is_clean' => $scanResult['is_clean'],
            'scan_result' => $scanResult['scan_result'],
        ]);

        if (!$scanResult['is_clean']) {
            Log::warning('Virus detected in document', [
                'document_id' => $this->document->id,
                'threats' => $scanResult['threats']
            ]);

            // Optionally delete the infected file
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
    }

    /**
     * Generate SHA-256 hash of the file.
     */
    private function generateFileHash(string $filePath): void
    {
        $encryptionService = new DocumentEncryptionService();
        $hash = $encryptionService->generateFileHash($filePath);

        $this->document->update([
            'file_hash' => $hash,
        ]);
    }

    /**
     * Encrypt the file using AES-256-GCM.
     */
    private function encryptFile(string $filePath): void
    {
        $encryptionService = new DocumentEncryptionService();
        $encryptionResult = $encryptionService->encryptFile($filePath);

        // Update document with encryption information
        $this->document->update([
            'is_encrypted' => true,
            'encryption_key_id' => 'default', // You can implement key management
            'file_path' => $encryptionResult['encrypted_file_path'],
            'stored_filename' => $encryptionResult['encrypted_filename'],
            'file_size' => $encryptionResult['encrypted_size'],
            'metadata' => array_merge($this->document->metadata ?? [], [
                'encryption_iv' => $encryptionResult['iv'],
                'encryption_tag' => $encryptionResult['tag'],
                'original_size' => $encryptionResult['original_size'],
            ]),
        ]);

        // Remove the original unencrypted file
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        Log::info('File encrypted successfully', [
            'document_id' => $this->document->id,
            'original_size' => $encryptionResult['original_size'],
            'encrypted_size' => $encryptionResult['encrypted_size']
        ]);
    }

    /**
     * Generate thumbnail for image files.
     */
    private function generateThumbnail(string $filePath): void
    {
        try {
            // This would require intervention/image package
            // For now, we'll just log that thumbnail generation is needed
            Log::info('Thumbnail generation needed for image', [
                'document_id' => $this->document->id,
                'file_path' => $filePath
            ]);

            // TODO: Implement thumbnail generation using intervention/image
            // $image = Image::make($filePath);
            // $thumbnail = $image->resize(300, 300, function ($constraint) {
            //     $constraint->aspectRatio();
            //     $constraint->upsize();
            // });
            // 
            // $thumbnailPath = 'thumbnails/' . $this->document->id . '.jpg';
            // $thumbnail->save(storage_path('app/' . $thumbnailPath));
            // 
            // $this->document->update([
            //     'metadata' => array_merge($this->document->metadata ?? [], [
            //         'thumbnail_path' => $thumbnailPath
            //     ])
            // ]);

        } catch (Exception $e) {
            Log::error('Thumbnail generation failed', [
                'document_id' => $this->document->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error('ProcessDocumentJob failed permanently', [
            'document_id' => $this->document->id,
            'filename' => $this->document->original_filename,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);

        // You might want to notify administrators or take other actions
        // when document processing fails permanently
    }
}
