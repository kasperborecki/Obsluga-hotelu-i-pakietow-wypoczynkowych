<?php

namespace App\Services;

use App\Models\PartnerOperation;
use App\Models\ReservationPartnerService;
use Illuminate\Support\Facades\DB;

class PartnerCancellationService
{
    public function __construct(
        private PartnerAAdapter $partnerA,
        private PartnerBAdapter $partnerB,
    ) {}

    public function cancel(ReservationPartnerService $service): bool
    {
        $idempotencyKey = $service->reservation->public_id.':cancel:'.$service->partner_code.':'.$service->id;
        $operation = PartnerOperation::query()->firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'reservation_id' => $service->reservation_id,
                'partner_code' => $service->partner_code,
                'operation' => 'CANCEL_SERVICE',
                'status' => 'PENDING',
            ],
        );

        if ($operation->status === 'COMPLETED') {
            return true;
        }

        $claimed = DB::transaction(function () use ($operation): bool {
            $lockedOperation = PartnerOperation::query()->lockForUpdate()->findOrFail($operation->id);

            if ($lockedOperation->status === 'COMPLETED') {
                return false;
            }

            $lockedOperation->update([
                'status' => 'PROCESSING',
                'attempts' => $lockedOperation->attempts + 1,
                'last_error' => null,
            ]);

            return true;
        });

        if (! $claimed) {
            return true;
        }

        try {
            match ($service->partner_code) {
                'A' => $this->partnerA->cancel($service, $idempotencyKey),
                'B' => $this->partnerB->cancel($service, $idempotencyKey),
                default => throw new PartnerRequestFailed('Unsupported partner.'),
            };
        } catch (PartnerRequestFailed $exception) {
            $operation->update([
                'status' => 'FAILED',
                'last_error' => 'Partner did not confirm cancellation.',
            ]);

            return false;
        }

        DB::transaction(function () use ($operation, $service): void {
            $operation->update(['status' => 'COMPLETED', 'completed_at' => now()]);
            $service->update(['status' => 'ANULOWANA']);
        });

        return true;
    }
}
