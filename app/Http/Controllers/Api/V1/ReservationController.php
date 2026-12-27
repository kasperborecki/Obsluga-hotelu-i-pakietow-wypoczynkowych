<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPartnerCancellation;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\ReservationPartnerService;
use App\Models\Room;
use App\Models\ServiceAccount;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherReference;
use App\Services\ApiErrors;
use App\Services\PartnerDAdapter;
use App\Services\PartnerRequestFailed;
use App\Support\ApiPrincipal;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class ReservationController extends Controller
{
    public function indexForStaff(Request $request): JsonResponse
    {
        $search = $request->query('search');

        $reservations = Reservation::query()
            ->with('room')
            ->when(is_string($search) && $search !== '', function ($query) use ($search): void {
                $query->where('public_id', 'like', '%'.$search.'%')
                    ->orWhereHas('room', fn ($roomQuery) => $roomQuery->where('number', 'like', '%'.$search.'%'));
            })
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(static fn (Reservation $reservation): array => [
                'id' => $reservation->public_id,
                'status' => $reservation->status,
                'roomId' => $reservation->room->public_id,
                'checkIn' => $reservation->check_in->format('Y-m-d'),
                'checkOut' => $reservation->check_out->format('Y-m-d'),
                'guests' => $reservation->guests,
                'totalPrice' => (float) $reservation->total_price,
                'currency' => $reservation->currency,
            ]);

        return response()->json(['items' => $reservations]);
    }

    public function store(Request $request, PartnerDAdapter $partnerD): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'roomId' => ['required', 'string'],
            'checkIn' => ['required', 'date_format:Y-m-d'],
            'checkOut' => ['required', 'date_format:Y-m-d', 'after:checkIn'],
            'guests' => ['required', 'integer', 'min:1'],
            'guest' => ['required', 'array'],
            'guest.firstName' => ['required', 'string', 'max:255'],
            'guest.lastName' => ['required', 'string', 'max:255'],
            'guest.email' => ['required', 'email', 'max:255'],
            'guest.phone' => ['required', 'string', 'max:64'],
            'packageId' => ['nullable', 'string'],
            'voucherCode' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return ApiErrors::respond('VALIDATION_ERROR', 'Nieprawidłowe dane rezerwacji.', 400);
        }

        $data = $validator->validated();
        $principal = $request->attributes->get('api.principal');

        if (! $principal instanceof ApiPrincipal) {
            return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
        }

        $voucherVerification = null;
        if (! empty($data['voucherCode'])) {
            $partnerBaseUrl = (string) config('services.hotel_partners.D.base_url');

            if ($partnerBaseUrl !== '') {
                try {
                    $partnerResponse = $partnerD->validateVoucher($data['voucherCode']);
                } catch (PartnerRequestFailed) {
                    return ApiErrors::respond('VOUCHER_INVALID', 'Voucher jest nieważny lub wykorzystany.', 422);
                }

                if (($partnerResponse['valid'] ?? false) !== true) {
                    return ApiErrors::respond('VOUCHER_INVALID', 'Voucher jest nieważny lub wykorzystany.', 422);
                }

                $voucherVerification = [
                    'partner_reference' => is_string($partnerResponse['reference'] ?? null) ? $partnerResponse['reference'] : null,
                    'discount_amount' => is_numeric($partnerResponse['discountAmount'] ?? null) ? max(0, (float) $partnerResponse['discountAmount']) : 0,
                    'verified_by_partner' => true,
                ];
            } else {
                if (app()->environment('production')) {
                    return ApiErrors::respond('VOUCHER_INVALID', 'Voucher jest nieważny lub wykorzystany.', 422);
                }

                $localVoucher = Voucher::query()
                    ->where('code_hash', hash('sha256', $data['voucherCode']))
                    ->where('status', 'DOSTEPNY')
                    ->first();

                if ($localVoucher === null) {
                    return ApiErrors::respond('VOUCHER_INVALID', 'Voucher jest nieważny lub wykorzystany.', 422);
                }

                $voucherVerification = [
                    'partner_reference' => $localVoucher->partner_reference,
                    'discount_amount' => (float) $localVoucher->discount_amount,
                ];
            }
        }

        $result = DB::transaction(function () use ($data, $principal, $voucherVerification): JsonResponse|Reservation {
            $room = Room::query()
                ->where('public_id', $data['roomId'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($room === null) {
                return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono pokoju lub pakietu.', 404);
            }

            if ((int) $data['guests'] > $room->capacity) {
                return ApiErrors::respond('VALIDATION_ERROR', 'Nieprawidłowe dane rezerwacji.', 400);
            }

            $package = null;
            if (! empty($data['packageId'])) {
                $package = Package::query()->where('public_id', $data['packageId'])->first();

                if ($package === null) {
                    return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono pokoju lub pakietu.', 404);
                }
            }

            $checkIn = CarbonImmutable::createFromFormat('!Y-m-d', $data['checkIn']);
            $checkOut = CarbonImmutable::createFromFormat('!Y-m-d', $data['checkOut']);
            $nights = (int) $checkIn->diffInDays($checkOut);

            if (
                $package !== null
                && (! $package->is_active || $package->duration_days !== $nights)
            ) {
                return ApiErrors::respond('PACKAGE_NOT_AVAILABLE', 'Pakiet jest niedostępny w tym terminie.', 409);
            }

            $overlaps = Reservation::query()
                ->where('room_id', $room->id)
                ->where('status', 'AKTYWNA')
                ->where('check_in', '<', $data['checkOut'])
                ->where('check_out', '>', $data['checkIn'])
                ->exists();

            if ($overlaps) {
                return ApiErrors::respond('ROOM_NOT_AVAILABLE', 'Pokój jest niedostępny w tym terminie.', 409);
            }

            $voucher = null;
            if (! empty($data['voucherCode'])) {
                $voucher = Voucher::query()
                    ->where('code_hash', hash('sha256', $data['voucherCode']))
                    ->lockForUpdate()
                    ->first();

                if ($voucher !== null && $voucher->status !== 'DOSTEPNY') {
                    return ApiErrors::respond('VOUCHER_INVALID', 'Voucher jest nieważny lub wykorzystany.', 422);
                }

                if ($voucher === null && $voucherVerification !== null) {
                    $voucher = Voucher::query()->create([
                        'service_account_id' => ServiceAccount::query()->where('kind', 'D')->value('id'),
                        'code_hash' => hash('sha256', $data['voucherCode']),
                        'partner_reference' => $voucherVerification['partner_reference'],
                        'status' => 'DOSTEPNY',
                        'discount_amount' => $voucherVerification['discount_amount'],
                    ]);
                } elseif ($voucher !== null && ($voucherVerification['verified_by_partner'] ?? false)) {
                    $voucher->update([
                        'partner_reference' => $voucherVerification['partner_reference'],
                        'discount_amount' => $voucherVerification['discount_amount'],
                    ]);
                }

                if ($voucher === null) {
                    return ApiErrors::respond('VOUCHER_INVALID', 'Voucher jest nieważny lub wykorzystany.', 422);
                }
            }

            $principalAccount = $principal->account;
            $price = ((float) $room->price_per_night * $nights) + ($package === null ? 0 : (float) $package->price);
            if ($voucher !== null) {
                $price = max(0, $price - (float) $voucher->discount_amount);
            }

            $reservation = Reservation::query()->create([
                'room_id' => $room->id,
                'package_id' => $package?->id,
                'user_id' => $principalAccount instanceof User ? $principalAccount->id : null,
                'service_account_id' => $principalAccount instanceof ServiceAccount ? $principalAccount->id : null,
                'voucher_id' => $voucher?->id,
                'check_in' => $data['checkIn'],
                'check_out' => $data['checkOut'],
                'guests' => (int) $data['guests'],
                'status' => 'AKTYWNA',
                'guest_first_name' => $data['guest']['firstName'],
                'guest_last_name' => $data['guest']['lastName'],
                'guest_email' => $data['guest']['email'],
                'guest_phone' => $data['guest']['phone'],
                'total_price' => round($price, 2),
                'currency' => $room->currency,
            ]);

            if ($package !== null) {
                foreach ($package->services as $service) {
                    ReservationPartnerService::query()->create([
                        'reservation_id' => $reservation->id,
                        'partner_code' => $service->partner_code,
                        'service_name' => $service->service_name,
                    ]);
                }
            }

            if ($voucher !== null) {
                $voucher->update(['status' => 'ZAREZERWOWANY']);
                VoucherReference::query()->create([
                    'voucher_id' => $voucher->id,
                    'reservation_id' => $reservation->id,
                    'partner_reference' => $voucher->partner_reference,
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $principalAccount instanceof User ? $principalAccount->id : null,
                'service_account_id' => $principalAccount instanceof ServiceAccount ? $principalAccount->id : null,
                'action' => 'reservation.created',
                'entity_public_id' => $reservation->public_id,
                'metadata' => ['room_id' => $room->public_id],
            ]);

            return $reservation->load(['room', 'package']);
        });

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json([
            'id' => $result->public_id,
            'status' => $result->status,
            'roomId' => $result->room->public_id,
            'checkIn' => $result->check_in->format('Y-m-d'),
            'checkOut' => $result->check_out->format('Y-m-d'),
            'guests' => $result->guests,
            'totalPrice' => (float) $result->total_price,
            'currency' => $result->currency,
        ], 201)->header('Location', '/api/v1/reservations/'.$result->public_id);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $principal = $request->attributes->get('api.principal');
        $reservation = Reservation::query()
            ->with(['room', 'package', 'partnerServices'])
            ->where('public_id', $id)
            ->first();

        if (! $principal instanceof ApiPrincipal || $reservation === null || ! $this->canSee($principal, $reservation)) {
            return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono rezerwacji.', 404);
        }

        $response = [
            'id' => $reservation->public_id,
            'status' => $reservation->status,
            'roomId' => $reservation->room->public_id,
            'checkIn' => $reservation->check_in->format('Y-m-d'),
            'checkOut' => $reservation->check_out->format('Y-m-d'),
            'guests' => $reservation->guests,
            'totalPrice' => (float) $reservation->total_price,
            'currency' => $reservation->currency,
            'packageId' => $reservation->package?->public_id,
        ];

        if (! $principal->account instanceof ServiceAccount || ! in_array($principal->account->kind, ['A', 'B'], true)) {
            $response['guest'] = [
                'firstName' => $reservation->guest_first_name,
                'lastName' => $reservation->guest_last_name,
                'email' => $reservation->guest_email,
                'phone' => $reservation->guest_phone,
            ];
        }

        return response()->json($response);
    }

    public function confirmation(Request $request, string $id): Response
    {
        $principal = $request->attributes->get('api.principal');
        $reservation = Reservation::query()
            ->with(['room', 'package'])
            ->where('public_id', $id)
            ->first();

        if (! $principal instanceof ApiPrincipal || $reservation === null || ! $this->canSee($principal, $reservation)) {
            return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono rezerwacji.', 404);
        }

        return Pdf::loadView('pdf.reservation-confirmation', ['reservation' => $reservation])
            ->setPaper('a4')
            ->download('potwierdzenie-rezerwacji.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $principal = $request->attributes->get('api.principal');

        if (! $principal instanceof ApiPrincipal) {
            return ApiErrors::respond('UNAUTHORIZED', 'Wymagany ważny token.', 401);
        }

        $result = DB::transaction(function () use ($id, $principal): JsonResponse|Reservation {
            $reservation = Reservation::query()
                ->with('partnerServices')
                ->where('public_id', $id)
                ->lockForUpdate()
                ->first();

            if ($reservation === null || ! $this->canSee($principal, $reservation)) {
                return ApiErrors::respond('NOT_FOUND', 'Nie znaleziono rezerwacji.', 404);
            }

            if ($reservation->status !== 'AKTYWNA') {
                return ApiErrors::respond('RESERVATION_NOT_ACTIVE', 'Rezerwacja nie jest aktywna.', 409);
            }

            $reservation->update(['status' => 'ANULOWANA']);
            foreach ($reservation->partnerServices as $service) {
                $reservation->partnerOperations()->firstOrCreate(
                    ['idempotency_key' => $reservation->public_id.':cancel:'.$service->partner_code.':'.$service->id],
                    [
                        'partner_code' => $service->partner_code,
                        'operation' => 'CANCEL_SERVICE',
                        'status' => 'PENDING',
                    ],
                );
                $service->update(['status' => 'ANULOWANIE_OCZEKUJE']);
            }

            $account = $principal->account;
            AuditLog::query()->create([
                'user_id' => $account instanceof User ? $account->id : null,
                'service_account_id' => $account instanceof ServiceAccount ? $account->id : null,
                'action' => 'reservation.cancelled',
                'entity_public_id' => $reservation->public_id,
            ]);

            return $reservation;
        });

        if ($result instanceof JsonResponse) {
            return $result;
        }

        foreach ($result->partnerServices as $service) {
            ProcessPartnerCancellation::dispatch($service->id);
        }

        return response()->json([
            'id' => $result->public_id,
            'status' => $result->status,
        ]);
    }

    private function canSee(ApiPrincipal $principal, Reservation $reservation): bool
    {
        $account = $principal->account;

        if ($account instanceof User) {
            return in_array($account->role, ['STAFF', 'SUPERADMIN'], true) || $reservation->user_id === $account->id;
        }

        return match ($account->kind) {
            'D' => $reservation->service_account_id === $account->id,
            'A', 'B' => $reservation->partnerServices()
                ->where('partner_code', $account->kind)
                ->exists(),
            default => false,
        };
    }
}
