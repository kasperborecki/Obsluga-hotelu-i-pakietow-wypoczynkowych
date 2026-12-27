<?php

namespace App\Http\Middleware;

use App\Models\ServiceAccount;
use App\Models\User;
use App\Services\ApiErrors;
use App\Support\ApiPrincipal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeApiOperation
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $operation): Response
    {
        $principal = $request->attributes->get('api.principal');

        if (! $principal instanceof ApiPrincipal || ! $this->allows($principal, $operation)) {
            return ApiErrors::respond('FORBIDDEN', 'Brak uprawnień do tej operacji.', 403);
        }

        return $next($request);
    }

    private function allows(ApiPrincipal $principal, string $operation): bool
    {
        $account = $principal->account;

        if ($account instanceof User) {
            return match ($operation) {
                'create' => $account->role === 'CLIENT',
                'read', 'cancel' => in_array($account->role, ['CLIENT', 'STAFF', 'SUPERADMIN'], true),
                'confirmation' => in_array($account->role, ['CLIENT', 'STAFF', 'SUPERADMIN'], true),
                'staff-list' => in_array($account->role, ['STAFF', 'SUPERADMIN'], true),
                default => false,
            };
        }

        if (! $account instanceof ServiceAccount) {
            return false;
        }

        return match ($operation) {
            'create' => $account->kind === 'D' && $principal->hasScope('reservations:create'),
            'read' => in_array($account->kind, ['A', 'B', 'D'], true) && $principal->hasScope('reservations:read'),
            'confirmation' => $account->kind === 'D' && $principal->hasScope('reservations:read'),
            'cancel' => $account->kind === 'D' && $principal->hasScope('reservations:cancel'),
            'internal-partner-cancel' => $account->kind === 'RESERVATION_MODULE' && $principal->hasScope('internal:partner-cancel'),
            'internal-voucher-redeem' => $account->kind === 'RESERVATION_MODULE' && $principal->hasScope('internal:voucher-redeem'),
            default => false,
        };
    }
}
