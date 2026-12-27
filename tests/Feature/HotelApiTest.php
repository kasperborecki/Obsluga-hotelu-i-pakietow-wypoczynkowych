<?php

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\PackageService;
use App\Models\PartnerOperation;
use App\Models\Reservation;
use App\Models\ReservationPartnerService;
use App\Models\Room;
use App\Models\ServiceAccount;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherReference;
use App\Services\JwtTokenService;
use Database\Seeders\DatabaseSeeder;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Yaml\Yaml;

beforeEach(function (): void {
    $testKey = random_bytes(64);
    $this->testKey = $testKey;
    $this->privateKeyPath = tempnam(sys_get_temp_dir(), 'hotel-jwt-private-');
    $this->publicKeyPath = tempnam(sys_get_temp_dir(), 'hotel-jwt-public-');
    file_put_contents($this->privateKeyPath, $testKey);
    file_put_contents($this->publicKeyPath, $testKey);

    config([
        'services.jwt.issuer' => 'https://hotel.test',
        'services.jwt.audience' => 'hotel-api-test',
        'services.jwt.algorithm' => 'HS256',
        'services.jwt.private_key_path' => $this->privateKeyPath,
        'services.jwt.public_key_path' => $this->publicKeyPath,
        'services.hotel_partners.A.base_url' => 'https://partner-a.test',
        'services.hotel_partners.A.token' => 'test-partner-a-token',
        'services.hotel_partners.B.base_url' => 'https://partner-b.test',
        'services.hotel_partners.B.token' => 'test-partner-b-token',
        'services.hotel_partners.D.base_url' => 'https://partner-d.test',
        'services.hotel_partners.D.token' => 'test-partner-d-token',
    ]);
});

afterEach(function (): void {
    @unlink($this->privateKeyPath);
    @unlink($this->publicKeyPath);
});

function hotelToken(User|ServiceAccount $account, array $scopes = []): string
{
    return app(JwtTokenService::class)->issue($account, $scopes)['access_token'];
}

function reservationPayload(Room $room, array $overrides = []): array
{
    return array_replace([
        'roomId' => $room->public_id,
        'checkIn' => now()->addDays(10)->toDateString(),
        'checkOut' => now()->addDays(12)->toDateString(),
        'guests' => 2,
        'guest' => [
            'firstName' => 'Anna',
            'lastName' => 'Testowa',
            'email' => 'anna.testowa@example.com',
            'phone' => '+48000000000',
        ],
    ], $overrides);
}

test('public catalogs return active rooms and packages and validate availability', function (): void {
    $room = Room::factory()->create([
        'public_id' => 'R-101',
        'number' => '101',
        'amenities' => ['WIFI', 'TV'],
        'price_per_night' => 320,
    ]);
    $inactiveRoom = Room::factory()->create(['is_active' => false]);
    $package = Package::factory()->create(['public_id' => 'P-01']);
    $inactivePackage = Package::factory()->create(['is_active' => false]);
    PackageService::factory()->create([
        'package_id' => $package->id,
        'partner_code' => 'A',
        'service_name' => 'MASAŻ',
    ]);

    $this->getJson('/api/v1/rooms')
        ->assertOk()
        ->assertExactJson(['items' => [[
            'id' => 'R-101',
            'number' => '101',
            'type' => $room->type,
            'capacity' => $room->capacity,
            'amenities' => ['WIFI', 'TV'],
            'pricePerNight' => 320,
            'currency' => 'PLN',
        ]]]);

    $this->getJson('/api/v1/packages')
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.id', 'P-01')
        ->assertJsonPath('items.0.services', ['MASAŻ']);

    $this->getJson('/api/v1/availability?from=2026-12-10&to=2026-12-12&guests=2')
        ->assertOk()
        ->assertJsonPath('items.0.id', 'R-101');

    $this->getJson('/api/v1/availability?from=2026-12-12&to=2026-12-10&guests=2')
        ->assertBadRequest()
        ->assertExactJson([
            'error' => 'VALIDATION_ERROR',
            'message' => 'Nieprawidłowe daty lub liczba gości.',
        ]);

    expect($inactiveRoom->exists)->toBeTrue()
        ->and($inactivePackage->exists)->toBeTrue();
});

test('customers create own reservations with server-side prices and cannot read someone else’s reservation', function (): void {
    $client = User::factory()->create();
    $otherClient = User::factory()->create();
    $room = Room::factory()->create(['price_per_night' => 320]);
    $token = hotelToken($client);
    $payload = reservationPayload($room);

    $created = $this->withToken($token)
        ->postJson('/api/v1/reservations', $payload)
        ->assertCreated()
        ->assertJsonPath('status', 'AKTYWNA')
        ->assertJsonPath('totalPrice', 640)
        ->assertHeader('Location');

    $reservationId = $created->json('id');
    $this->withToken($token)
        ->getJson('/api/v1/reservations/'.$reservationId)
        ->assertOk()
        ->assertJsonPath('guest.email', 'anna.testowa@example.com');

    $this->withToken(hotelToken($otherClient))
        ->getJson('/api/v1/reservations/'.$reservationId)
        ->assertNotFound()
        ->assertExactJson([
            'error' => 'NOT_FOUND',
            'message' => 'Nie znaleziono rezerwacji.',
        ]);
});

test('reservation confirmation is a private PDF available only to authorized principals', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $staff = User::factory()->create(['role' => 'STAFF']);
    $reservation = Reservation::factory()->create(['user_id' => $owner->id]);
    $url = '/api/v1/reservations/'.$reservation->public_id.'/confirmation';

    $this->getJson($url)->assertUnauthorized();
    $this->withToken(hotelToken($other))->getJson($url)->assertNotFound();

    $partner = ServiceAccount::factory()->create(['kind' => 'A', 'scopes' => ['reservations:read']]);
    $this->withToken(hotelToken($partner, ['reservations:read']))->getJson($url)->assertForbidden();

    foreach ([$owner, $staff] as $user) {
        $response = $this->withToken(hotelToken($user))->get($url);
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('cache-control', 'no-store, private');
        expect($response->getContent())->toStartWith('%PDF-');
    }

    $serviceD = ServiceAccount::factory()->create(['kind' => 'D', 'scopes' => ['reservations:read']]);
    $this->withToken(hotelToken($serviceD, ['reservations:read']))->getJson($url)->assertNotFound();
    $reservation->update(['user_id' => null, 'service_account_id' => $serviceD->id, 'status' => 'ANULOWANA']);
    $this->withToken(hotelToken($serviceD, ['reservations:read']))
        ->get($url)
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('expired bearer tokens return the exact unauthorized response', function (): void {
    $client = User::factory()->create();
    $expiredToken = JWT::encode([
        'iss' => 'https://hotel.test',
        'aud' => 'hotel-api-test',
        'iat' => time() - 120,
        'exp' => time() - 60,
        'sub' => (string) $client->getKey(),
        'principal_type' => 'user',
    ], $this->testKey, 'HS256');

    $this->withToken($expiredToken)
        ->getJson('/api/v1/reservations/RES-not-found')
        ->assertUnauthorized()
        ->assertExactJson([
            'error' => 'UNAUTHORIZED',
            'message' => 'Wymagany ważny token.',
        ]);
});

test('service D can create, read, and cancel only reservations it owns', function (): void {
    $serviceD = ServiceAccount::factory()->create([
        'kind' => 'D',
        'scopes' => ['reservations:create', 'reservations:read', 'reservations:cancel'],
    ]);
    $otherServiceD = ServiceAccount::factory()->create(['kind' => 'D']);
    $token = hotelToken($serviceD, ['reservations:create', 'reservations:read', 'reservations:cancel']);
    $room = Room::factory()->create();

    $created = $this->withToken($token)
        ->postJson('/api/v1/reservations', reservationPayload($room))
        ->assertCreated();
    $createdReservation = Reservation::query()->where('public_id', $created->json('id'))->firstOrFail();

    expect($createdReservation->service_account_id)->toBe($serviceD->id)
        ->and($createdReservation->user_id)->toBeNull();

    $otherReservation = Reservation::factory()->create([
        'service_account_id' => $otherServiceD->id,
        'user_id' => null,
    ]);

    $this->withToken($token)
        ->getJson('/api/v1/reservations/'.$createdReservation->public_id)
        ->assertOk()
        ->assertJsonPath('guest.email', 'anna.testowa@example.com');

    $this->withToken($token)
        ->getJson('/api/v1/reservations/'.$otherReservation->public_id)
        ->assertNotFound();

    $this->withToken($token)
        ->deleteJson('/api/v1/reservations/'.$otherReservation->public_id)
        ->assertNotFound();

    $this->withToken($token)
        ->deleteJson('/api/v1/reservations/'.$createdReservation->public_id)
        ->assertOk()
        ->assertJsonPath('status', 'ANULOWANA');
});

test('staff, services A and B, and the reservation module cannot create reservations', function (): void {
    $room = Room::factory()->create();
    $payload = reservationPayload($room);
    $accounts = [
        [User::factory()->create(['role' => 'STAFF']), []],
        [ServiceAccount::factory()->create(['kind' => 'A', 'scopes' => ['reservations:create']]), ['reservations:create']],
        [ServiceAccount::factory()->create(['kind' => 'B', 'scopes' => ['reservations:create']]), ['reservations:create']],
        [ServiceAccount::factory()->create(['kind' => 'RESERVATION_MODULE', 'scopes' => ['reservations:create']]), ['reservations:create']],
    ];

    foreach ($accounts as [$account, $scopes]) {
        $this->withToken(hotelToken($account, $scopes))
            ->postJson('/api/v1/reservations', $payload)
            ->assertForbidden()
            ->assertExactJson([
                'error' => 'FORBIDDEN',
                'message' => 'Brak uprawnień do tej operacji.',
            ]);
    }

    $partnerA = ServiceAccount::factory()->create([
        'kind' => 'A',
        'scopes' => ['reservations:read', 'reservations:cancel'],
    ]);
    $reservation = Reservation::factory()->create();

    $this->withToken(hotelToken($partnerA, ['reservations:cancel']))
        ->deleteJson('/api/v1/reservations/'.$reservation->public_id)
        ->assertForbidden();
});

test('reservation creation rejects capacity, unavailable packages, overlapping dates, and invalid vouchers', function (): void {
    $client = User::factory()->create();
    $token = hotelToken($client);
    $room = Room::factory()->create(['capacity' => 1]);
    $payload = reservationPayload($room, [
        'checkIn' => now()->addDays(20)->toDateString(),
        'checkOut' => now()->addDays(22)->toDateString(),
        'guests' => 2,
    ]);

    $this->withToken($token)
        ->postJson('/api/v1/reservations', $payload)
        ->assertBadRequest()
        ->assertExactJson([
            'error' => 'VALIDATION_ERROR',
            'message' => 'Nieprawidłowe dane rezerwacji.',
        ]);

    $payload['guests'] = 1;
    $package = Package::factory()->create(['duration_days' => 3]);
    $this->withToken($token)
        ->postJson('/api/v1/reservations', [...$payload, 'packageId' => $package->public_id])
        ->assertStatus(409)
        ->assertExactJson([
            'error' => 'PACKAGE_NOT_AVAILABLE',
            'message' => 'Pakiet jest niedostępny w tym terminie.',
        ]);

    Reservation::factory()->create([
        'room_id' => $room->id,
        'check_in' => $payload['checkIn'],
        'check_out' => $payload['checkOut'],
    ]);
    $this->withToken($token)
        ->postJson('/api/v1/reservations', $payload)
        ->assertStatus(409)
        ->assertExactJson([
            'error' => 'ROOM_NOT_AVAILABLE',
            'message' => 'Pokój jest niedostępny w tym terminie.',
        ]);

    $this->withToken($token)
        ->postJson('/api/v1/reservations', [...$payload, 'voucherCode' => 'not-a-valid-voucher'])
        ->assertStatus(422)
        ->assertExactJson([
            'error' => 'VOUCHER_INVALID',
            'message' => 'Voucher jest nieważny lub wykorzystany.',
        ]);
});

test('service A sees only reservations with its service and receives no guest data', function (): void {
    $serviceA = ServiceAccount::factory()->create([
        'kind' => 'A',
        'scopes' => ['reservations:read'],
    ]);
    $room = Room::factory()->create();
    $visible = Reservation::factory()->create([
        'room_id' => $room->id,
        'user_id' => User::factory(),
    ]);
    ReservationPartnerService::factory()->create([
        'reservation_id' => $visible->id,
        'partner_code' => 'A',
        'service_name' => 'MASAŻ',
    ]);
    $hidden = Reservation::factory()->create();
    $token = hotelToken($serviceA, ['reservations:read']);

    $this->withToken($token)
        ->getJson('/api/v1/reservations/'.$visible->public_id)
        ->assertOk()
        ->assertJsonMissingPath('guest')
        ->assertJsonMissingPath('email')
        ->assertJsonMissingPath('phone');

    $this->withToken($token)
        ->getJson('/api/v1/reservations/'.$hidden->public_id)
        ->assertNotFound();

    $serviceB = ServiceAccount::factory()->create([
        'kind' => 'B',
        'scopes' => ['reservations:read'],
    ]);
    $visibleToB = Reservation::factory()->create();
    ReservationPartnerService::factory()->create([
        'reservation_id' => $visibleToB->id,
        'partner_code' => 'B',
        'service_name' => 'TRENING',
    ]);
    $tokenB = hotelToken($serviceB, ['reservations:read']);

    $this->withToken($tokenB)
        ->getJson('/api/v1/reservations/'.$visibleToB->public_id)
        ->assertOk()
        ->assertJsonMissingPath('guest')
        ->assertJsonMissingPath('email')
        ->assertJsonMissingPath('phone');

    $this->withToken($tokenB)
        ->getJson('/api/v1/reservations/'.$visible->public_id)
        ->assertNotFound();
});

test('missing tokens return 401 and an authenticated service without scope returns 403', function (): void {
    $this->getJson('/api/v1/reservations/RES-not-found')
        ->assertUnauthorized()
        ->assertExactJson([
            'error' => 'UNAUTHORIZED',
            'message' => 'Wymagany ważny token.',
        ]);

    $service = ServiceAccount::factory()->create([
        'kind' => 'A',
        'scopes' => [],
    ]);

    $this->withToken(hotelToken($service))
        ->getJson('/api/v1/reservations/RES-not-found')
        ->assertForbidden()
        ->assertExactJson([
            'error' => 'FORBIDDEN',
            'message' => 'Brak uprawnień do tej operacji.',
        ]);
});

test('internal operations reject the wrong principal kind and missing scopes', function (): void {
    $moduleWithoutScopes = ServiceAccount::factory()->create([
        'kind' => 'RESERVATION_MODULE',
        'scopes' => [],
    ]);
    $serviceA = ServiceAccount::factory()->create([
        'kind' => 'A',
        'scopes' => ['internal:partner-cancel', 'internal:voucher-redeem'],
    ]);
    $operations = [
        [
            '/internal/v1/reservations/RES-not-found/partner-cancellations',
            'internal:partner-cancel',
        ],
        [
            '/internal/v1/reservations/RES-not-found/voucher-redemption',
            'internal:voucher-redeem',
        ],
    ];

    foreach ($operations as [$path, $scope]) {
        $this->withToken(hotelToken($moduleWithoutScopes))
            ->postJson($path)
            ->assertForbidden();

        $this->withToken(hotelToken($serviceA, [$scope]))
            ->postJson($path)
            ->assertForbidden();
    }
});

test('staff may cancel any active reservation and cancellation releases availability', function (): void {
    Queue::fake();
    $staff = User::factory()->create(['role' => 'STAFF']);
    $room = Room::factory()->create();
    $reservation = Reservation::factory()->create([
        'room_id' => $room->id,
        'check_in' => now()->addDays(10)->toDateString(),
        'check_out' => now()->addDays(12)->toDateString(),
    ]);
    $token = hotelToken($staff);
    $query = '?from='.now()->addDays(10)->toDateString().'&to='.now()->addDays(12)->toDateString().'&guests=2';

    $this->withToken($token)
        ->getJson('/api/v1/reservations/'.$reservation->public_id)
        ->assertOk();

    $this->getJson('/api/v1/availability'.$query)
        ->assertOk()
        ->assertJsonMissing(['id' => $room->public_id]);

    $this->withToken($token)
        ->deleteJson('/api/v1/reservations/'.$reservation->public_id)
        ->assertOk()
        ->assertExactJson(['id' => $reservation->public_id, 'status' => 'ANULOWANA']);

    $this->withToken($token)
        ->deleteJson('/api/v1/reservations/'.$reservation->public_id)
        ->assertStatus(409)
        ->assertExactJson([
            'error' => 'RESERVATION_NOT_ACTIVE',
            'message' => 'Rezerwacja nie jest aktywna.',
        ]);

    $this->getJson('/api/v1/availability'.$query)
        ->assertOk()
        ->assertJsonFragment(['id' => $room->public_id]);
});

test('W-01 confirms only linked partner services and maps partner failures to 502', function (): void {
    Http::fake(['https://partner-a.test/*' => Http::response([], 200)]);
    $module = ServiceAccount::factory()->create([
        'kind' => 'RESERVATION_MODULE',
        'scopes' => ['internal:partner-cancel'],
    ]);
    $reservation = Reservation::factory()->create(['status' => 'ANULOWANA']);
    ReservationPartnerService::factory()->create([
        'reservation_id' => $reservation->id,
        'partner_code' => 'A',
        'service_name' => 'MASAŻ',
    ]);
    $token = hotelToken($module, ['internal:partner-cancel']);

    $this->withToken($token)
        ->postJson('/internal/v1/reservations/'.$reservation->public_id.'/partner-cancellations')
        ->assertOk()
        ->assertExactJson([
            'reservationId' => $reservation->public_id,
            'cancellations' => [['partner' => 'A', 'status' => 'ANULOWANA']],
        ]);

    $failedReservation = Reservation::factory()->create(['status' => 'ANULOWANA']);
    $service = ReservationPartnerService::factory()->create([
        'reservation_id' => $failedReservation->id,
        'partner_code' => 'B',
        'service_name' => 'TRENING',
    ]);
    config(['services.hotel_partners.B.base_url' => 'https://partner-b.test']);
    Http::fake(['https://partner-b.test/*' => Http::response([], 503)]);

    $this->withToken($token)
        ->postJson('/internal/v1/reservations/'.$failedReservation->public_id.'/partner-cancellations')
        ->assertStatus(502)
        ->assertExactJson([
            'error' => 'PARTNER_ERROR',
            'message' => 'Partner nie potwierdził anulowania.',
        ]);

    expect($service->fresh()->status)->toBe('AKTYWNA');

    $timeoutReservation = Reservation::factory()->create(['status' => 'ANULOWANA']);
    ReservationPartnerService::factory()->create([
        'reservation_id' => $timeoutReservation->id,
        'partner_code' => 'A',
        'service_name' => 'MASAŻ',
    ]);
    Http::fake([
        'https://partner-a.test/*' => fn () => throw new ConnectionException('Partner request timed out.'),
    ]);

    $this->withToken($token)
        ->postJson('/internal/v1/reservations/'.$timeoutReservation->public_id.'/partner-cancellations')
        ->assertStatus(502)
        ->assertExactJson([
            'error' => 'PARTNER_ERROR',
            'message' => 'Partner nie potwierdził anulowania.',
        ]);
});

test('W-02 requires a completed stay and a voucher before calling partner D', function (): void {
    $module = ServiceAccount::factory()->create([
        'kind' => 'RESERVATION_MODULE',
        'scopes' => ['internal:voucher-redeem'],
    ]);
    $token = hotelToken($module, ['internal:voucher-redeem']);
    $withoutVoucher = Reservation::factory()->create([
        'check_in' => now()->subDays(3)->toDateString(),
        'check_out' => now()->subDay()->toDateString(),
        'checked_out_at' => now()->subDay(),
    ]);

    $this->withToken($token)
        ->postJson('/internal/v1/reservations/'.$withoutVoucher->public_id.'/voucher-redemption')
        ->assertStatus(409)
        ->assertExactJson([
            'error' => 'REDEMPTION_NOT_ALLOWED',
            'message' => 'Nie można potwierdzić wykorzystania vouchera.',
        ]);

    $voucher = Voucher::factory()->create(['partner_reference' => 'voucher-ref-1']);
    $reservation = Reservation::factory()->create([
        'voucher_id' => $voucher->id,
        'check_in' => now()->subDays(3)->toDateString(),
        'check_out' => now()->subDay()->toDateString(),
        'checked_out_at' => now()->subDay(),
    ]);
    $reference = VoucherReference::factory()->create([
        'voucher_id' => $voucher->id,
        'reservation_id' => $reservation->id,
        'partner_reference' => 'voucher-ref-1',
    ]);
    Http::fakeSequence('https://partner-d.test/*')
        ->push([], 200)
        ->push([], 503);

    $this->withToken($token)
        ->postJson('/internal/v1/reservations/'.$reservation->public_id.'/voucher-redemption')
        ->assertOk()
        ->assertExactJson([
            'reservationId' => $reservation->public_id,
            'voucherStatus' => 'WYKORZYSTANY',
        ]);

    expect($reference->fresh()->status)->toBe('WYKORZYSTANY');

    $failedVoucher = Voucher::factory()->create(['partner_reference' => 'voucher-ref-2']);
    $failedReservation = Reservation::factory()->create([
        'voucher_id' => $failedVoucher->id,
        'check_in' => now()->subDays(3)->toDateString(),
        'check_out' => now()->subDay()->toDateString(),
        'checked_out_at' => now()->subDay(),
    ]);
    VoucherReference::factory()->create([
        'voucher_id' => $failedVoucher->id,
        'reservation_id' => $failedReservation->id,
        'partner_reference' => 'voucher-ref-2',
    ]);
    $this->withToken($token)
        ->postJson('/internal/v1/reservations/'.$failedReservation->public_id.'/voucher-redemption')
        ->assertStatus(502)
        ->assertExactJson([
            'error' => 'PARTNER_ERROR',
            'message' => 'System D nie potwierdził operacji.',
        ]);
});

test('database seeder fills the hotel domain tables with linked demo data', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(ServiceAccount::query()->count())->toBeGreaterThanOrEqual(4)
        ->and(Room::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(Package::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(PackageService::query()->count())->toBeGreaterThanOrEqual(4)
        ->and(Reservation::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(ReservationPartnerService::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(Voucher::query()->count())->toBeGreaterThanOrEqual(1)
        ->and(VoucherReference::query()->count())->toBeGreaterThanOrEqual(1)
        ->and(PartnerOperation::query()->count())->toBeGreaterThanOrEqual(1)
        ->and(AuditLog::query()->count())->toBeGreaterThanOrEqual(3);
});

test('superadmin Artisan command creates or updates an active superadmin', function (): void {
    $this->artisan(
        'hotel:create-super-admin',
        [
            'email' => 'superadmin-test@example.com',
            '--name' => 'Test Superadmin',
            '--password' => 'SuperAdminTest123!',
        ],
    )->assertExitCode(0);

    expect(
        User::query()
            ->where('email', 'superadmin-test@example.com')
            ->where('role', 'SUPERADMIN')
            ->where('is_active', true)
            ->exists(),
    )->toBeTrue();
});

test('generated OpenAPI document contains all eight contract operations', function (): void {
    $document = Yaml::parseFile(base_path('docs/openapi.yaml'));
    $contract = [
        'GET /api/v1/rooms',
        'GET /api/v1/packages',
        'GET /api/v1/availability',
        'POST /api/v1/reservations',
        'GET /api/v1/reservations/{id}',
        'DELETE /api/v1/reservations/{id}',
        'POST /internal/v1/reservations/{id}/partner-cancellations',
        'POST /internal/v1/reservations/{id}/voucher-redemption',
    ];
    $operations = [];

    foreach ($document['paths'] as $path => $methods) {
        foreach (['get', 'post', 'delete'] as $method) {
            if (isset($methods[$method])) {
                $operations[] = strtoupper($method).' '.$path;
            }
        }
    }

    expect($document['openapi'])->toBe('3.1.0')
        ->and($operations)->toContain(...$contract)
        ->and($document['paths'])->toHaveKey('/oauth/token');
});
