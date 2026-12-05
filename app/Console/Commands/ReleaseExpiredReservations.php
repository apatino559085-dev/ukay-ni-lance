<?php

namespace App\Console\Commands;

use App\Services\InventoryService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'ukay:release-expired-reservations';

    protected $description = 'Release expired unpaid checkout inventory reservations.';

    public function handle(InventoryService $inventoryService): int
    {
        $released = $inventoryService->releaseExpiredReservations();
        $this->info("Released {$released} expired reservation(s).");

        return self::SUCCESS;
    }
}
