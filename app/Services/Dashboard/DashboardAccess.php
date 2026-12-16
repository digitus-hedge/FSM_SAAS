<?php

namespace App\Services\Dashboard;

use App\Models\User;
use App\Services\Permissions\PermissionLevel;

/**
 * Which dashboard a user gets (Role-Dashboards spec D10). Decided by the permission, never by a role code:
 *   dashboard.company full or grantable -> company (Company Admin, Operations Manager)
 *   dashboard.company view_only         -> finance
 *   dashboard.team record_level         -> team (Team Lead)
 *   dashboard.team view_own             -> technician (a field technician) or front_desk
 * A client role gets the portal. A user with none of the keys gets null (the 403 page).
 * The route cannot use `level:`: that gate never lets view_own through, and Front Desk and Technician hold view_own.
 */
class DashboardAccess
{
    public const CLIENT_CODES = ['client_user', 'client_admin', 'client_viewer'];

    public static function boardFor(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if (in_array($user->role?->code, self::CLIENT_CODES, true)) {
            return 'client';
        }

        $company = PermissionLevel::levelOf($user, 'dashboard.company');
        if (in_array($company, ['full', 'grantable'], true)) {
            return 'company';
        }
        if ($company === 'view_only') {
            return 'finance';
        }

        $team = PermissionLevel::levelOf($user, 'dashboard.team');
        if ($team === 'record_level') {
            return 'team';
        }
        if ($team === 'view_own') {
            return $user->role?->code === 'field_technician' ? 'technician' : 'front_desk';
        }

        return null;
    }

    /** The money cards of the company dashboard: Company Admin level on invoices or payments (an override can grant it). */
    public static function seesMoneyCards(?User $user): bool
    {
        return PermissionLevel::isFull($user, 'invoice.manage', 'payment.record');
    }

    /** The cards that spec 5.1 marks "CA": the Company Admin (no permission key exists for them, as for the other role-code checks in CLAUDE.md). */
    public static function isCompanyAdmin(?User $user): bool
    {
        return $user?->role?->code === 'company_admin';
    }
}
