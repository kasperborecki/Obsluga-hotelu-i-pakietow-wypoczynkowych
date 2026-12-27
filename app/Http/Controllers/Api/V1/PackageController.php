<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Services\ApiErrors;
use Illuminate\Http\JsonResponse;
use Throwable;

class PackageController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            $packages = Package::query()
                ->where('is_active', true)
                ->with(['services' => fn ($query) => $query->orderBy('partner_code')->orderBy('service_name')])
                ->orderBy('name')
                ->get()
                ->map(static fn (Package $package): array => [
                    'id' => $package->public_id,
                    'name' => $package->name,
                    'description' => $package->description,
                    'price' => (float) $package->price,
                    'currency' => $package->currency,
                    'durationDays' => $package->duration_days,
                    'services' => $package->services->pluck('service_name')->all(),
                ]);
        } catch (Throwable) {
            return ApiErrors::respond('INTERNAL_ERROR', 'Wystąpił wewnętrzny błąd serwera.', 500);
        }

        return response()->json(['items' => $packages]);
    }
}
