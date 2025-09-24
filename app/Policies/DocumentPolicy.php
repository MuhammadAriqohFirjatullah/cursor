<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DocumentPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any documents.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Researcher', 'Auditor']);
    }

    /**
     * Determine whether the user can view the document.
     */
    public function view(User $user, Document $document): bool
    {
        // Owner can always view
        if ($document->user_id === $user->id) {
            return true;
        }

        // Admin can view all documents
        if ($user->hasRole('Admin')) {
            return true;
        }

        // Researcher can view public and internal documents
        if ($user->hasRole('Researcher') && in_array($document->sensitivity_level, ['public', 'internal'])) {
            return true;
        }

        // Auditor cannot view documents directly
        return false;
    }

    /**
     * Determine whether the user can create documents.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Researcher']);
    }

    /**
     * Determine whether the user can update the document.
     */
    public function update(User $user, Document $document): bool
    {
        // Owner can update their own documents
        if ($document->user_id === $user->id) {
            return true;
        }

        // Admin can update all documents
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can delete the document.
     */
    public function delete(User $user, Document $document): bool
    {
        // Owner can delete their own documents
        if ($document->user_id === $user->id) {
            return true;
        }

        // Admin can delete all documents
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can download the document.
     */
    public function download(User $user, Document $document): bool
    {
        // Owner can always download
        if ($document->user_id === $user->id) {
            return true;
        }

        // Admin can download all documents
        if ($user->hasRole('Admin')) {
            return true;
        }

        // Researcher can download public and internal documents
        if ($user->hasRole('Researcher') && in_array($document->sensitivity_level, ['public', 'internal'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can share the document.
     */
    public function share(User $user, Document $document): bool
    {
        // Owner can share their own documents
        if ($document->user_id === $user->id) {
            return true;
        }

        // Admin can share all documents
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can restore the document.
     */
    public function restore(User $user, Document $document): bool
    {
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can permanently delete the document.
     */
    public function forceDelete(User $user, Document $document): bool
    {
        return $user->hasRole('Admin');
    }
}
