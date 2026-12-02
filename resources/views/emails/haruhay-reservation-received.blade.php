<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Reservation received</title></head>
<body style="font-family:Arial,sans-serif;color:#183f32;line-height:1.6;background:#f5f7f5;padding:24px">
<main style="max-width:600px;margin:auto;background:white;padding:28px;border-radius:16px">
    <p style="font-weight:bold">HARUHAY SPACE</p>
    <h1 style="font-size:24px">We received your reservation request</h1>
    <p>Hello {{ $reservation['name'] }},</p>
    <p>Thank you for choosing Haruhay. Our team will review your request.</p>
    <p><strong>Reference:</strong> {{ $reservation['reference'] }}<br>
    <strong>Location:</strong> {{ $reservation['property'] }}<br>
    <strong>Room:</strong> {{ $reservation['room'] }}<br>
    <strong>Requested move-in:</strong> {{ $reservation['starts_on'] }}<br>
    <strong>Duration:</strong> {{ $reservation['duration_months'] }} month(s)<br>
    <strong>Occupants:</strong> {{ $reservation['occupant_count'] }}</p>
    <p><strong>This acknowledges your request; your reservation is not yet confirmed and no room is held yet.</strong> Wait for staff approval and official payment instructions before sending any payment.</p>
    <p><a href="{{ $reservation['tracking_url'] }}" style="color:#176346;font-weight:bold">Track your reservation</a> using the reference above and the private tracking code saved from the website or sent by SMS. Keep your code private.</p>
    <p>If you did not make this request, contact the Haruhay team through our official website.</p>
</main>
</body>
</html>
