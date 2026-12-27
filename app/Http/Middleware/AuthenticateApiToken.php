<?php

namespace App\Http\Middleware;

use App\Models\ServiceAccount;
use App\Models\User;
use App\Services\ApiErrors;
use App\Support\ApiPrincipal;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
        }

        $publicKeyPath = (string) config('services.jwt.public_key_path');
        $resolvedPublicKeyPath = $this->resolveKeyPath($publicKeyPath);
        $publicKey = $resolvedPublicKeyPath !== null ? file_get_contents($resolvedPublicKeyPath) : false;

        if ($publicKey === false) {
            throw new \RuntimeException('JWT public key is not configured or cannot be read.');
        }

        try {
            $claims = JWT::decode($token, new Key($publicKey, (string) config('services.jwt.algorithm', 'RS256')));
            $now = time();
            $issuer = (string) config('services.jwt.issuer');
            $audience = (string) config('services.jwt.audience');
            $claimAudiences = is_array($claims->aud ?? null) ? $claims->aud : [$claims->aud ?? null];

            if (
                ! isset($claims->iss, $claims->sub, $claims->exp, $claims->principal_type)
                || ! is_numeric($claims->exp)
                || (int) $claims->exp <= $now
                || $issuer === ''
                || ($claims->iss ?? null) !== $issuer
                || $audience === ''
                || ! in_array($audience, $claimAudiences, true)
            ) {
                return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
            }

            if ($claims->principal_type === 'user') {
                $user = User::query()->whereKey($claims->sub)->where('is_active', true)->first();

                if ($user === null) {
                    return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
                }

                $principal = new ApiPrincipal($user);
            } elseif ($claims->principal_type === 'service') {
                $clientId = (string) ($claims->client_id ?? $claims->sub);
                $account = ServiceAccount::query()->where('client_id', $clientId)->where('is_active', true)->first();

                if ($account === null) {
                    return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
                }

                $tokenScopes = $claims->scope ?? [];
                $tokenScopes = is_string($tokenScopes) ? preg_split('/\s+/', trim($tokenScopes), -1, PREG_SPLIT_NO_EMPTY) : $tokenScopes;
                $scopes = array_values(array_intersect($account->scopes ?? [], is_array($tokenScopes) ? $tokenScopes : []));
                $principal = new ApiPrincipal($account, $scopes);
            } else {
                return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
            }
        } catch (Throwable $exception) {
            Log::notice('API bearer token rejected.', ['exception_type' => $exception::class]);

            return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
        }

        $request->attributes->set('api.principal', $principal);

        return $next($request);
    }

    private function resolveKeyPath(string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path));
    }
}
