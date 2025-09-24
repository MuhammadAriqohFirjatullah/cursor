<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SharedLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'token',
        'document_id',
        'created_by',
        'password',
        'max_downloads',
        'download_count',
        'expires_at',
        'is_active',
        'permissions',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'permissions' => 'array',
    ];

    /**
     * Get the document that is shared.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the user who created the shared link.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a unique token for the shared link.
     */
    public static function generateUniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /**
     * Check if the shared link is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if the shared link has reached download limit.
     */
    public function hasReachedDownloadLimit(): bool
    {
        return $this->max_downloads && $this->download_count >= $this->max_downloads;
    }

    /**
     * Check if the shared link is valid (active, not expired, not over limit).
     */
    public function isValid(): bool
    {
        return $this->is_active && 
               !$this->isExpired() && 
               !$this->hasReachedDownloadLimit();
    }

    /**
     * Check if the shared link requires a password.
     */
    public function requiresPassword(): bool
    {
        return !empty($this->password);
    }

    /**
     * Verify the password for the shared link.
     */
    public function verifyPassword(string $password): bool
    {
        return $this->password && hash_equals($this->password, $password);
    }

    /**
     * Increment the download count.
     */
    public function incrementDownloadCount(): void
    {
        $this->increment('download_count');
    }

    /**
     * Get the full URL for the shared link.
     */
    public function getUrl(): string
    {
        return url("/shared/{$this->token}");
    }

    /**
     * Check if a specific permission is granted.
     */
    public function hasPermission(string $permission): bool
    {
        if (!$this->permissions) {
            return true; // No specific permissions means all permissions
        }

        return in_array($permission, $this->permissions);
    }

    /**
     * Get the remaining downloads.
     */
    public function getRemainingDownloads(): ?int
    {
        if (!$this->max_downloads) {
            return null; // Unlimited
        }

        return max(0, $this->max_downloads - $this->download_count);
    }

    /**
     * Scope for active shared links.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for non-expired shared links.
     */
    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope for valid shared links.
     */
    public function scopeValid($query)
    {
        return $query->active()->notExpired();
    }
}
