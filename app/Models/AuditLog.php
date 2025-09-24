<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
        'metadata',
        'session_id',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * Get the user that performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the target model.
     */
    public function target(): MorphTo
    {
        return $this->morphTo('target', 'target_type', 'target_id');
    }

    /**
     * Log an action.
     */
    public static function log(
        ?User $user,
        string $action,
        string $targetType,
        ?int $targetId = null,
        array $metadata = [],
        ?string $sessionId = null
    ): self {
        return self::create([
            'user_id' => $user?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'metadata' => $metadata,
            'session_id' => $sessionId ?? session()->getId(),
        ]);
    }

    /**
     * Get the action description.
     */
    public function getActionDescription(): string
    {
        $descriptions = [
            'upload' => 'Uploaded document',
            'download' => 'Downloaded document',
            'view' => 'Viewed document',
            'delete' => 'Deleted document',
            'update' => 'Updated document',
            'share' => 'Shared document',
            'login' => 'Logged in',
            'logout' => 'Logged out',
            'register' => 'Registered account',
            'password_reset' => 'Reset password',
            'role_assigned' => 'Assigned role',
            'role_removed' => 'Removed role',
            'permission_granted' => 'Granted permission',
            'permission_revoked' => 'Revoked permission',
        ];

        return $descriptions[$this->action] ?? ucfirst($this->action);
    }

    /**
     * Get the target description.
     */
    public function getTargetDescription(): string
    {
        if (!$this->target_id) {
            return 'System';
        }

        $target = $this->target;
        if (!$target) {
            return "{$this->target_type} #{$this->target_id}";
        }

        switch ($this->target_type) {
            case 'App\\Models\\Document':
                return "Document: {$target->title}";
            case 'App\\Models\\User':
                return "User: {$target->name}";
            case 'App\\Models\\SharedLink':
                return "Shared Link: {$target->token}";
            default:
                return "{$this->target_type} #{$this->target_id}";
        }
    }

    /**
     * Scope for filtering by action.
     */
    public function scopeAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope for filtering by user.
     */
    public function scopeForUser($query, User $user)
    {
        return $query->where('user_id', $user->id);
    }

    /**
     * Scope for filtering by target.
     */
    public function scopeForTarget($query, string $targetType, int $targetId)
    {
        return $query->where('target_type', $targetType)
                    ->where('target_id', $targetId);
    }

    /**
     * Scope for filtering by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}
