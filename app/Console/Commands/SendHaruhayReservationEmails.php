<?php

namespace App\Console\Commands;

use App\Services\HaruhayReservationEmailService;
use Illuminate\Console\Command;

class SendHaruhayReservationEmails extends Command
{
    protected $signature = 'haruhay:send-reservation-emails';

    protected $description = 'Send pending reservation acknowledgement emails once';

    public function handle(HaruhayReservationEmailService $service): int
    {
        $this->info($service->sendPending().' reservation email(s) processed.');

        return self::SUCCESS;
    }
}
