<?php

namespace App\Services;

use App\Mail\HaruhayReservationReceived;
use App\Models\HaruhayReservation;
use App\Models\HaruhayReservationEmail;

class HaruhayReservationEmailService
{
    public function enqueue(HaruhayReservation $reservation): void
    {
        $reservation->loadMissing('unit.property');
        HaruhayReservationEmail::firstOrCreate(['reservation_id' => $reservation->id], [
            'recipient' => $reservation->email,
            'payload' => [
                'reference' => $reservation->reference,
                'name' => $reservation->name,
                'property' => $reservation->unit->property->name,
                'room' => $reservation->unit->unit_no,
                'starts_on' => $reservation->starts_on->format('M d, Y'),
                'duration_months' => $reservation->duration_months,
                'occupant_count' => $reservation->occupant_count,
                'tracking_url' => rtrim(config('haruhay_notifications.website_url'), '/').'/track',
            ],
        ]);
    }

    public function sendPending(): int
    {
        return app(HaruhayNotificationSender::class)->sendPending(
            HaruhayReservationEmail::class,
            fn ($row) => $row->reservation ? null : 'Reservation no longer available.',
            fn ($payload) => new HaruhayReservationReceived($payload),
            fn () => '',
            ['email' => config('haruhay_notifications.reservation_email_enabled')],
        );
    }
}
