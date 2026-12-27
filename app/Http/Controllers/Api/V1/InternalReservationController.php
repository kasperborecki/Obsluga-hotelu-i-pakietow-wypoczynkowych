<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PartnerOperation;
use App\Models\Reservation;
use App\Services\ApiErrors;
use App\Services\PartnerCancellationService;
use App\Services\PartnerDAdapter;
use App\Services\PartnerRequestFailed;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InternalReservationController extends Controller
{
    public function cancelPartnerServices(string $id, PartnerCancellationService $cancellations): JsonResponse
    {
        $reservation = Reservation::query()
            ->with(['partnerServices.reservation'])
            ->where('public_id', $id)
            ->first();

        if ($reservation === null) {
            return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono rezerwacji.', 404);
        }

        if ($reservation->status !== 'ANULOWANA') {
            return ApiErrors::respond('RESERVATION_NOT_CANCELLED', 'Najpierw anuluj rezerwację.', 409);
        }

        $partners = [];
        foreach ($reservation->partnerServices as $service) {
            if (! $cancellations->cancel($service)) {
                return ApiErrors::respond('PARTNER_ERROR', 'Partner nie potwierdził anulowania.', 502);
            }

            $partners[$service->partner_code] = [
                'partner' => $service->partner_code,
                'status' => 'ANULOWANA',
            ];
        }

        return response()->json([
            'reservationId' => $reservation->public_id,
            'cancellations' => array_values($partners),
        ]);
    }

    public function redeemVoucher(string $id, PartnerDAdapter $partnerD): JsonResponse
    {
        $reservation = Reservation::query()
            ->with('voucherReference.voucher')
            ->where('public_id', $id)
            ->first();

        if ($reservation === null) {
            return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono rezerwacji.', 404);
        }

        $reference = $reservation->voucherReference;
        if (
            $reference === null
            || $reservation->checked_out_at === null
            || $reservation->checked_out_at->isFuture()
            || $reservation->check_out->isFuture()
        ) {
            return ApiErrors::respond('REDEMPTION_NOT_ALLOWED', 'Nie można potwierdzić wykorzystania vouchera.', 409);
        }

        if ($reference->status === 'WYKORZYSTANY') {
            return response()->json([
                'reservationId' => $reservation->public_id,
                'voucherStatus' => 'WYKORZYSTANY',
            ]);
        }

        $idempotencyKey = $reservation->public_id.':voucher-redemption';
        $operation = PartnerOperation::query()->firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'reservation_id' => $reservation->id,
                'partner_code' => 'D',
                'operation' => 'REDEEM_VOUCHER',
                'status' => 'PENDING',
            ],
        );
        $operation->increment('attempts');

        try {
            $partnerD->redeem($reference->load('reservation'), $idempotencyKey);
        } catch (PartnerRequestFailed) {
            $operation->update([
                'status' => 'FAILED',
                'last_error' => 'System D did not confirm voucher redemption.',
            ]);

            return ApiErrors::respond('PARTNER_ERROR', 'System D nie potwierdził operacji.', 502);
        }

        DB::transaction(function () use ($reference, $operation, $reservation): void {
            $reference->update([
                'status' => 'WYKORZYSTANY',
                'redeemed_at' => now(),
            ]);
            $reference->voucher()->update(['status' => 'WYKORZYSTANY']);
            $operation->update(['status' => 'COMPLETED', 'completed_at' => now()]);

            AuditLog::query()->create([
                'action' => 'voucher.redeemed',
                'entity_public_id' => $reservation->public_id,
            ]);
        });

        return response()->json([
            'reservationId' => $reservation->public_id,
            'voucherStatus' => 'WYKORZYSTANY',
        ]);
    }
}
