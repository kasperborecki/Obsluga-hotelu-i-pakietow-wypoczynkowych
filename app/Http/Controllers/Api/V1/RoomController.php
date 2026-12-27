<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\ApiErrors;
use Illuminate\Http\JsonResponse;
use Throwable;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            $rooms = Room::query()
                ->where('is_active', true)
                ->orderBy('number')
                ->get()
                ->map(static fn (Room $room): array => [
                    'id' => $room->public_id,
                    'number' => $room->number,
                    'type' => $room->type,
                    'capacity' => $room->capacity,
                    'amenities' => $room->amenities,
                    'pricePerNight' => (float) $room->price_per_night,
                    'currency' => $room->currency,
                ]);
        } catch (Throwable) {
            return ApiErrors::respond('INTERNAL_ERROR', 'Wystąpił wewnętrzny błąd serwera.', 500);
        }

        return response()->json(['items' => $rooms]);
    }
}
