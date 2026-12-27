<?php

namespace App\Services;

use App\Models\VoucherReference;

class PartnerDAdapter
{
    public function __construct(private PartnerHttpClient $client) {}

    /**
     * @return array<string, mixed>
     */
    public function validateVoucher(string $code): array
    {
        return $this->client->post('D', 'validate-voucher', 'vouchers/validate', ['code' => $code], hash('sha256', 'voucher:'.$code));
    }

    public function redeem(VoucherReference $reference, string $idempotencyKey): void
    {
        $path = $reference->partner_reference !== null
            ? 'vouchers/'.rawurlencode($reference->partner_reference).'/redeem'
            : 'vouchers/redeem';

        $this->client->post(
            'D',
            'redeem-voucher',
            $path,
            ['reservationId' => $reference->reservation->public_id],
            $idempotencyKey,
        );
    }
}
