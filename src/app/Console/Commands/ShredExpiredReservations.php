<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use Illuminate\Console\Command;

class ShredExpiredReservations extends Command
{
    protected $signature = 'yap:shred-reservations';

    protected $description = 'Permanently shred expired encrypted guest PII from completed/past reservations while keeping anonymous statistics';

    public function handle(): int
    {
        $count = Reservation::shredExpired();
        $this->info("Shredded PII from {$count} expired reservation(s).");
        return self::SUCCESS;
    }
}
