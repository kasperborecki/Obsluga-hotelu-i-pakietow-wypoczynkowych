<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceAccount;
use App\Services\JwtTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OAuthTokenController extends Controller
{
    public function issue(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $validated = $request->validate([
            'grant_type' => ['required', 'in:client_credentials'],
            'client_id' => ['required', 'string'],
            'client_secret' => ['required', 'string'],
            'scope' => ['nullable', 'string'],
        ]);

        $account = ServiceAccount::query()
            ->where('client_id', $validated['client_id'])
            ->where('is_active', true)
            ->first();

        if ($account === null || ! Hash::check($validated['client_secret'], $account->client_secret_hash)) {
            return response()->json([
                'error' => 'INVALID_CLIENT',
                'message' => 'Nieprawidłowe dane klienta OAuth.',
            ], 401);
        }

        $requestedScopes = isset($validated['scope']) && $validated['scope'] !== ''
            ? preg_split('/\s+/', trim($validated['scope']), -1, PREG_SPLIT_NO_EMPTY)
            : ($account->scopes ?? []);

        if (! is_array($requestedScopes) || array_diff($requestedScopes, $account->scopes ?? []) !== []) {
            return response()->json([
                'error' => 'INVALID_SCOPE',
                'message' => 'Żądany zakres nie jest dozwolony.',
            ], 400);
        }

        return response()->json($tokens->issue($account, array_values($requestedScopes)));
    }
}
