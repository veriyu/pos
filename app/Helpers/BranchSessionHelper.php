<?php

namespace App\Helpers;

class BranchSessionHelper
{
    /**
     * Get the active branch ID for the current authenticated user context.
     * Returns null if "All Branches" (Consolidated) is selected or for global admins.
     */
    public static function getActiveBranchId(): ?int
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        if ($user->hasAnyRole(['super_admin', 'owner'])) {
            $sessionVal = session('active_branch_id');
            // If session is 'all' or empty, treat as consolidated (null)
            if ($sessionVal === 'all' || empty($sessionVal)) {
                return null;
            }
            return (int) $sessionVal;
        }

        return $user->branch_id;
    }
}
