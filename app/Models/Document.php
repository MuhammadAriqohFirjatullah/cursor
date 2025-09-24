<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'original_filename',
        'stored_filename',
        'file_path',
        'mime_type',
        'file_size',
        'file_hash',
        'sensitivity_level',
        'is_encrypted',
        'encryption_key_id',
        'metadata',
        'is_processed',
        'is_clean',
        'scan_result',
        'user_id',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
        'is_processed' => 'boolean',
        'is_clean' => 'boolean',
        'metadata' => 'array',
    ];

    /**
     * Get the user that owns the document.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the document versions.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    /**
     * Get the shared links for the document.
     */
    public function sharedLinks(): HasMany
    {
        return $this->hasMany(SharedLink::class);
    }

    /**
     * Get the latest version of the document.
     */
    public function latestVersion(): HasMany
    {
        return $this->versions()->latest('version_number');
    }

    /**
     * Get the file URL for download.
     */
    public function getFileUrl(): string
    {
        return Storage::url($this->file_path);
    }

    /**
     * Get the file path for storage.
     */
    public function getFilePath(): string
    {
        return storage_path('app/' . $this->file_path);
    }

    /**
     * Check if document is accessible by user.
     */
    public function isAccessibleBy(User $user): bool
    {
        // Owner can always access
        if ($this->user_id === $user->id) {
            return true;
        }

        // Admin can access all documents
        if ($user->isAdmin()) {
            return true;
        }

        // Researcher can access public and internal documents
        if ($user->isResearcher() && in_array($this->sensitivity_level, ['public', 'internal'])) {
            return true;
        }

        // Auditor can only view audit logs, not documents directly
        return false;
    }

    /**
     * Check if document can be downloaded by user.
     */
    public function canBeDownloadedBy(User $user): bool
    {
        // Owner can always download
        if ($this->user_id === $user->id) {
            return true;
        }

        // Admin can download all documents
        if ($user->isAdmin()) {
            return true;
        }

        // Researcher can download public and internal documents
        if ($user->isResearcher() && in_array($this->sensitivity_level, ['public', 'internal'])) {
            return true;
        }

        return false;
    }

    /**
     * Generate a unique filename for storage.
     */
    public static function generateUniqueFilename(string $originalFilename): string
    {
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        $basename = pathinfo($originalFilename, PATHINFO_FILENAME);
        $sanitizedBasename = Str::slug($basename);
        
        return $sanitizedBasename . '_' . uniqid() . '.' . $extension;
    }

    /**
     * Get the file size in human readable format.
     */
    public function getHumanReadableFileSize(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get the file extension.
     */
    public function getFileExtension(): string
    {
        return pathinfo($this->original_filename, PATHINFO_EXTENSION);
    }

    /**
     * Check if file is an image.
     */
    public function isImage(): bool
    {
        return in_array($this->getFileExtension(), ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']);
    }

    /**
     * Check if file is a PDF.
     */
    public function isPdf(): bool
    {
        return $this->getFileExtension() === 'pdf';
    }

    /**
     * Check if file is a document.
     */
    public function isDocument(): bool
    {
        return in_array($this->getFileExtension(), ['doc', 'docx', 'pdf', 'txt', 'rtf']);
    }
}
