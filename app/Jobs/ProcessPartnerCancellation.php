<?php

namespace App\Jobs;

use App\Models\ReservationPartnerService;
use App\Services\PartnerCancellationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class ProcessPartnerCancellation implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [1, 5, 30];

    public function __construct(public int $partnerServiceId) {}

    public function handle(PartnerCancellationService $cancellations): void
    {
        $service = ReservationPartnerService::query()->with('reservation')->findOrFail($this->partnerServiceId);

        if (! $cancellations->cancel($service)) {
            throw new RuntimeException('Partner cancellation was not confirmed.');
        }
    }
}
