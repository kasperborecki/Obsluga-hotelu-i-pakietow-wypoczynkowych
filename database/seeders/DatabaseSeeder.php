<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\PartnerOperation;
use App\Models\Reservation;
use App\Models\ReservationPartnerService;
use App\Models\Room;
use App\Models\ServiceAccount;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherReference;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $rooms = [
            'R-101' => [
                'number' => '101',
                'type' => 'DWUOSOBOWY',
                'capacity' => 2,
                'amenities' => ['WIFI', 'TV'],
                'price_per_night' => 320.00,
            ],
            'R-102' => [
                'number' => '102',
                'type' => 'JEDNOOSOBOWY',
                'capacity' => 1,
                'amenities' => ['WIFI', 'TV', 'BIURKO'],
                'price_per_night' => 240.00,
            ],
            'R-201' => [
                'number' => '201',
                'type' => 'RODZINNY',
                'capacity' => 4,
                'amenities' => ['WIFI', 'TV', 'MINIBAR'],
                'price_per_night' => 480.00,
            ],
        ];

        $roomModels = [];
        foreach ($rooms as $publicId => $attributes) {
            $roomModels[$publicId] = Room::query()->updateOrCreate(
                ['public_id' => $publicId],
                [...$attributes, 'currency' => 'PLN', 'is_active' => true],
            );
        }

        $packages = [
            'P-01' => [
                'name' => 'Weekend SPA',
                'description' => 'Pobyt z masażem i treningiem',
                'price' => 890.00,
                'duration_days' => 2,
                'services' => [
                    ['partner_code' => 'A', 'service_name' => 'MASAŻ'],
                    ['partner_code' => 'B', 'service_name' => 'TRENING'],
                ],
            ],
            'P-02' => [
                'name' => 'Romantyczny weekend',
                'description' => 'Pobyt dla par z masażem',
                'price' => 760.00,
                'duration_days' => 2,
                'services' => [['partner_code' => 'A', 'service_name' => 'MASAŻ']],
            ],
            'P-03' => [
                'name' => 'Active Stay',
                'description' => 'Pobyt z treningiem personalnym',
                'price' => 420.00,
                'duration_days' => 1,
                'services' => [['partner_code' => 'B', 'service_name' => 'TRENING']],
            ],
        ];

        $packageModels = [];
        foreach ($packages as $publicId => $attributes) {
            $services = $attributes['services'];
            unset($attributes['services']);
            $packageModels[$publicId] = Package::query()->updateOrCreate(
                ['public_id' => $publicId],
                [...$attributes, 'currency' => 'PLN', 'is_active' => true],
            );

            foreach ($services as $service) {
                $packageModels[$publicId]->services()->updateOrCreate($service);
            }
        }

        $demoUsers = [
            ['role' => 'CLIENT', 'email' => env('DEMO_CLIENT_EMAIL'), 'password' => env('DEMO_CLIENT_PASSWORD'), 'fallbackEmail' => 'klient@example.com', 'fallbackPassword' => 'DemoKlient123!', 'name' => 'Klient Hotelowy'],
            ['role' => 'STAFF', 'email' => env('DEMO_STAFF_EMAIL'), 'password' => env('DEMO_STAFF_PASSWORD'), 'fallbackEmail' => 'staff@example.com', 'fallbackPassword' => 'DemoStaff123!', 'name' => 'Personel Hotelu'],
            ['role' => 'SUPERADMIN', 'email' => env('DEMO_SUPERADMIN_EMAIL'), 'password' => env('DEMO_SUPERADMIN_PASSWORD'), 'fallbackEmail' => 'superadmin@example.com', 'fallbackPassword' => 'DemoSuper123!', 'name' => 'Super Administrator'],
        ];

        $userModels = [];
        foreach ($demoUsers as $demoUser) {
            if (! app()->isProduction()) {
                $demoUser['email'] = is_string($demoUser['email']) && $demoUser['email'] !== '' ? $demoUser['email'] : $demoUser['fallbackEmail'];
                $demoUser['password'] = is_string($demoUser['password']) && $demoUser['password'] !== '' ? $demoUser['password'] : $demoUser['fallbackPassword'];
            }

            if (! is_string($demoUser['email']) || $demoUser['email'] === '' || ! is_string($demoUser['password']) || $demoUser['password'] === '') {
                continue;
            }

            $userModels[$demoUser['role']] = User::query()->updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'name' => $demoUser['name'],
                    'password' => Hash::make($demoUser['password']),
                    'role' => $demoUser['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }

        $demoServices = [
            ['kind' => 'A', 'name' => 'Partner masażu', 'scopes' => ['reservations:read']],
            ['kind' => 'B', 'name' => 'Partner treningów', 'scopes' => ['reservations:read']],
            ['kind' => 'D', 'name' => 'Partner voucherów', 'scopes' => ['reservations:create', 'reservations:read', 'reservations:cancel']],
            ['kind' => 'RESERVATION_MODULE', 'name' => 'Moduł rezerwacji', 'scopes' => ['internal:partner-cancel', 'internal:voucher-redeem']],
        ];

        $serviceModels = [];
        foreach ($demoServices as $service) {
            $envKey = 'DEMO_OAUTH_SECRET_'.str_replace('RESERVATION_MODULE', 'MODULE', $service['kind']);
            $secret = env($envKey);

            if (app()->isProduction() && (! is_string($secret) || $secret === '')) {
                continue;
            }

            if (! is_string($secret) || $secret === '') {
                $secret = 'Demo'.strtoupper($service['kind']).'Secret123!';
            }

            if (! is_string($secret) || $secret === '') {
                continue;
            }

            $serviceModels[$service['kind']] = ServiceAccount::query()->updateOrCreate(
                ['client_id' => 'hotel-'.strtolower($service['kind'])],
                [
                    'name' => $service['name'],
                    'kind' => $service['kind'],
                    'client_secret_hash' => Hash::make($secret),
                    'scopes' => $service['scopes'],
                    'is_active' => true,
                ],
            );
        }

        $client = $userModels['CLIENT'] ?? User::query()->where('role', 'CLIENT')->first();
        $serviceD = $serviceModels['D'] ?? ServiceAccount::query()->where('kind', 'D')->first();

        $activeReservation = Reservation::query()->updateOrCreate(
            ['public_id' => 'RES-TEST-AKTYWNA'],
            [
                'room_id' => $roomModels['R-101']->id,
                'package_id' => $packageModels['P-01']->id,
                'user_id' => $client?->id,
                'service_account_id' => null,
                'check_in' => now()->addDays(10)->toDateString(),
                'check_out' => now()->addDays(12)->toDateString(),
                'guests' => 2,
                'status' => 'AKTYWNA',
                'guest_first_name' => 'Anna',
                'guest_last_name' => 'Testowa',
                'guest_email' => 'anna.testowa@example.com',
                'guest_phone' => '+48000000000',
                'total_price' => 1540.00,
                'currency' => 'PLN',
            ],
        );

        foreach ([
            ['partner_code' => 'A', 'service_name' => 'MASAŻ'],
            ['partner_code' => 'B', 'service_name' => 'TRENING'],
        ] as $service) {
            ReservationPartnerService::query()->updateOrCreate([
                'reservation_id' => $activeReservation->id,
                ...$service,
            ], ['status' => 'AKTYWNA']);
        }

        $cancelledReservation = Reservation::query()->updateOrCreate(
            ['public_id' => 'RES-TEST-ANULOWANA'],
            [
                'room_id' => $roomModels['R-102']->id,
                'package_id' => null,
                'user_id' => $client?->id,
                'service_account_id' => null,
                'check_in' => now()->addDays(20)->toDateString(),
                'check_out' => now()->addDays(22)->toDateString(),
                'guests' => 1,
                'status' => 'ANULOWANA',
                'guest_first_name' => 'Jan',
                'guest_last_name' => 'Testowy',
                'guest_email' => 'jan.testowy@example.com',
                'guest_phone' => '+48111111111',
                'total_price' => 480.00,
                'currency' => 'PLN',
            ],
        );

        $cancelledPartnerService = ReservationPartnerService::query()->updateOrCreate([
            'reservation_id' => $cancelledReservation->id,
            'partner_code' => 'A',
            'service_name' => 'MASAŻ',
        ], ['status' => 'ANULOWANIE_OCZEKUJE']);

        PartnerOperation::query()->updateOrCreate(
            ['idempotency_key' => 'RES-TEST-ANULOWANA:cancel:A:'.$cancelledPartnerService->id],
            [
                'reservation_id' => $cancelledReservation->id,
                'partner_code' => 'A',
                'operation' => 'CANCEL_SERVICE',
                'status' => 'PENDING',
                'attempts' => 0,
            ],
        );

        $voucher = Voucher::query()->updateOrCreate(
            ['code_hash' => hash('sha256', 'VCH-TEST-0001')],
            [
                'service_account_id' => $serviceD?->id,
                'partner_reference' => 'D-TEST-VOUCHER-0001',
                'status' => 'ZAREZERWOWANY',
                'discount_amount' => 100.00,
            ],
        );

        $dReservation = Reservation::query()->updateOrCreate(
            ['public_id' => 'RES-TEST-D'],
            [
                'room_id' => $roomModels['R-201']->id,
                'package_id' => $packageModels['P-02']->id,
                'user_id' => null,
                'service_account_id' => $serviceD?->id,
                'voucher_id' => $voucher->id,
                'check_in' => now()->subDays(3)->toDateString(),
                'check_out' => now()->subDay()->toDateString(),
                'guests' => 2,
                'status' => 'AKTYWNA',
                'guest_first_name' => 'Ewa',
                'guest_last_name' => 'Partner',
                'guest_email' => 'ewa.partner@example.com',
                'guest_phone' => '+48222222222',
                'total_price' => 1420.00,
                'currency' => 'PLN',
                'checked_out_at' => now()->subDay(),
            ],
        );

        VoucherReference::query()->updateOrCreate(
            ['reservation_id' => $dReservation->id],
            [
                'voucher_id' => $voucher->id,
                'partner_reference' => 'D-TEST-VOUCHER-0001',
                'status' => 'ZAREZERWOWANY',
            ],
        );

        foreach ([$activeReservation, $cancelledReservation, $dReservation] as $reservation) {
            AuditLog::query()->updateOrCreate(
                [
                    'action' => 'reservation.seeded',
                    'entity_public_id' => $reservation->public_id,
                ],
                [
                    'user_id' => $reservation->user_id,
                    'service_account_id' => $reservation->service_account_id,
                    'metadata' => ['seed' => 'DatabaseSeeder', 'room_id' => $reservation->room->public_id],
                ],
            );
        }
    }
}
