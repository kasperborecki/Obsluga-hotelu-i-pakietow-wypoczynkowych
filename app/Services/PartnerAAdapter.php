<?php

namespace App\Services;

use App\Models\ReservationPartnerService;

class PartnerAAdapter
{
    public function __construct(private PartnerHttpClient $client) {}

    public function cancel(ReservationPartnerService $service, string $idempotencyKey): void
    {
        $service->loadMissing('reservation');
        $reference = $service->external_reference ?: $service->reservation->public_id;
        $this->client->post(
            'A',
            'cancel',
            'reservations/'.rawurlencode($reference).'/cancel',
            ['reservationId' => $service->reservation->public_id],
            $idempotencyKey,
        );
    }
}
