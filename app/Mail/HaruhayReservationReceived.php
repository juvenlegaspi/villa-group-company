<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class HaruhayReservationReceived extends Mailable
{
    public function __construct(public array $reservation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Haruhay Space | Reservation received | '.$this->reservation['reference']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.haruhay-reservation-received');
    }
}
