<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('documents.view');
    }

    public function view(User $user, Document $document): bool
    {
        if ($document->is_confidential && !$user->hasAnyRole(['admin', 'hr'])) {
            return false;
        }
        if ($user->employee?->id === $document->employee_id) return true;
        return $user->hasPermissionTo('documents.view');
    }

    public function upload(User $user): bool
    {
        return $user->hasPermissionTo('documents.upload');
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasAnyRole(['admin', 'hr']) || $document->uploaded_by === $user->id;
    }
}
