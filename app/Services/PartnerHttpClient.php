<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PartnerHttpClient
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(string $partner, string $operation, string $path, array $payload, string $idempotencyKey): array
    {
        $baseUrl = rtrim((string) config("services.hotel_partners.{$partner}.base_url"), '/');
        $token = (string) config("services.hotel_partners.{$partner}.token");

        if ($baseUrl === '' || $token === '') {
            Log::warning('Partner endpoint is not configured.', ['partner' => $partner, 'operation' => $operation]);
            throw new PartnerRequestFailed('Partner endpoint is not configured.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout((int) config('services.hotel_partners.timeout', 5))
                ->withToken($token)
                ->withHeaders(['Idempotency-Key' => $idempotencyKey])
                ->post($baseUrl.'/'.ltrim($path, '/'), $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Partner request failed before a response.', [
                'partner' => $partner,
                'operation' => $operation,
                'exception_type' => $exception::class,
            ]);

            throw new PartnerRequestFailed('Partner did not confirm the operation.', previous: $exception);
        }

        if (! $response->successful()) {
            Log::warning('Partner rejected an operation.', [
                'partner' => $partner,
                'operation' => $operation,
                'status' => $response->status(),
            ]);

            throw new PartnerRequestFailed('Partner did not confirm the operation.');
        }

        $responseData = $response->json();

        return is_array($responseData) ? $responseData : [];
    }
}
