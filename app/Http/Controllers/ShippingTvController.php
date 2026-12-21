<?php

namespace App\Http\Controllers;

use App\Services\VesselWeatherService;
use Illuminate\Http\Request;

class ShippingTvController extends DashboardController
{
    public function map()
    {
        abort_unless(auth()->user()->is_shipping_tv, 403);

        return response()->view('shipping.tv.map', ['tracks' => $this->shippingVoyageTracks()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function feed()
    {
        abort_unless(auth()->user()->is_shipping_tv, 403);

        return $this->shippingLiveFleet('Villa Shipping Lines');
    }

    public function weather(Request $request, VesselWeatherService $weatherService)
    {
        abort_unless(auth()->user()->is_shipping_tv, 403);

        return $this->shippingWeather($request, 'Villa Shipping Lines', $weatherService);
    }
}
