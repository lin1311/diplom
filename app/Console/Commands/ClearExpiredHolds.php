<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;

class ClearExpiredHolds extends Command
{
    protected $signature = 'bookings:clear-expired';
    protected $description = 'Cancel all HOLD bookings that have expired';

    public function handle(): int
    {
        $count = Booking::where('status', 'HOLD')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'CANCELLED']);

        $this->info("Cancelled expired holds: {$count}");

        return self::SUCCESS;
    }
}