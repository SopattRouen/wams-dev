<?php

namespace App\Support;

use App\Models\Master\Branch;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * The branch the current request works in, or null for "all branches".
 *
 * - A user assigned to branches (branch_user, home = users.branch_id) works
 *   in one of them: the one picked in the branch switcher (X-Branch-Id
 *   header) when it is theirs, else the home branch.
 * - A user without a branch (admin, root) sees every branch, or the one
 *   picked in the app's branch switcher (sent as the X-Branch-Id header).
 * - No signed-in user (console, seeders, public routes): null.
 *
 * Models using BelongsToBranch filter their queries with it, so lists,
 * options, route model binding and reports only see that branch's rows.
 */
class CurrentBranch
{
    private const ATTRIBUTE = 'current_branch_id';

    public static function id(): ?int
    {
        $request = request();
        if ($request->attributes->has(self::ATTRIBUTE)) {
            return $request->attributes->get(self::ATTRIBUTE);
        }

        $id = null;
        $user = self::user();
        if ($user) {
            $picked = ctype_digit((string) $request->header('X-Branch-Id'))
                ? (int) $request->header('X-Branch-Id') : null;
            if ($user->branch_id) {
                $id = $picked && in_array($picked, self::allowedIds(), true) ? $picked : (int) $user->branch_id;
            } elseif ($picked) {
                $id = Branch::whereKey($picked)->exists() ? $picked : null;
            }
        }

        $request->attributes->set(self::ATTRIBUTE, $id);

        return $id;
    }

    // True when the user is tied to their branches (can't see every branch).
    public static function locked(): bool
    {
        return (bool) self::user()?->branch_id;
    }

    /** The branches the user may work in; [] = every branch (not locked). */
    public static function allowedIds(): array
    {
        $request = request();
        $key = 'allowed_branch_ids';
        if (!$request->attributes->has($key)) {
            $request->attributes->set($key, self::user()?->branchIds() ?? []);
        }

        return $request->attributes->get($key);
    }

    // True when the user may work in this branch.
    public static function allows(?int $branchId): bool
    {
        return !self::locked() || ($branchId && in_array($branchId, self::allowedIds(), true));
    }

    /**
     * The branches to give a user or employee being saved: the ones asked
     * (first = home branch), limited to the current user's own when they are
     * tied to branches (none left = the current branch).
     */
    public static function assignable(array $branchIds): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($branchIds))));
        if (self::locked()) {
            $ids = array_values(array_filter($ids, fn ($id) => in_array($id, self::allowedIds(), true)));
            $ids = $ids ?: array_filter([self::id()]);
        }

        return $ids;
    }

    /** Fails when a zone picked is in none of these branches. */
    public static function checkZones(array $zoneIds, array $branchIds, string $field = 'zone_ids'): void
    {
        if (!$zoneIds || !$branchIds) {
            return;
        }
        $outside = \App\Models\Master\Zone::withoutGlobalScopes()->whereIn('id', $zoneIds)
            ->whereNotIn('branch_id', $branchIds)->exists();
        if ($outside) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => __('A zone picked is not in the branches of this staff member.'),
            ]);
        }
    }

    public static function branch(): ?Branch
    {
        $id = self::id();

        return $id ? Branch::find($id) : null;
    }

    private static function user()
    {
        try {
            return JWTAuth::user() ?: (JWTAuth::getToken() ? JWTAuth::parseToken()->authenticate() : null);
        } catch (\Throwable) {
            return null;
        }
    }
}
