<?php

namespace App\Services;

use App\Models\ServiceAccount;
use App\Models\User;
use Firebase\JWT\JWT;
use RuntimeException;

class JwtTokenService
{
    /**
     * @param  list<string>  $scopes
     * @return array{access_token: string, token_type: string, expires_in: int, scope: string}
     */
    public function issue(User|ServiceAccount $account, array $scopes = []): array
    {
        $privateKeyPath = (string) config('services.jwt.private_key_path');
        $resolvedPrivateKeyPath = $this->resolveKeyPath($privateKeyPath);
        $privateKey = $resolvedPrivateKeyPath !== null ? file_get_contents($resolvedPrivateKeyPath) : false;

        if ($privateKey === false) {
            throw new RuntimeException('JWT private key is not configured or cannot be read.');
        }

        $expiresIn = (int) config('services.jwt.access_token_ttl', 900);
        $now = time();
        $subject = $account instanceof User ? (string) $account->getKey() : $account->client_id;
        $claims = [
            'iss' => (string) config('services.jwt.issuer'),
            'aud' => (string) config('services.jwt.audience'),
            'iat' => $now,
            'exp' => $now + $expiresIn,
            'sub' => $subject,
            'principal_type' => $account instanceof User ? 'user' : 'service',
        ];

        if ($account instanceof ServiceAccount) {
            $claims['client_id'] = $account->client_id;
            $claims['scope'] = implode(' ', $scopes);
        }

        return [
            'access_token' => JWT::encode($claims, $privateKey, (string) config('services.jwt.algorithm', 'RS256')),
            'token_type' => 'Bearer',
            'expires_in' => $expiresIn,
            'scope' => implode(' ', $scopes),
        ];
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
