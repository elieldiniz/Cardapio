<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantOrderSetting;
use App\Services\Printing\PrintQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The print station of a store: a page left open on the computer next to the printer. It is
 * reached by a private link (token) instead of a login, so it keeps working when the dono's
 * session expires, and the token opens nothing but this store's tickets.
 */
class PrintStationController extends Controller
{
    public function __construct(private readonly PrintQueue $queue) {}

    public function show(string $token): View
    {
        $settings = $this->settings($token);

        return view('print-station', ['restaurant' => $settings->restaurant, 'token' => $token]);
    }

    /** Sign of life plus the orders to print now (each one reserved for this station). */
    public function pending(string $token): JsonResponse
    {
        $settings = $this->settings($token);
        $settings->forceFill(['print_station_seen_at' => now()])->save();

        $restaurant = $settings->restaurant;

        $orders = $this->queue->claimPending($restaurant)->map(fn (Order $order) => [
            'id' => $order->id,
            'code' => $order->code,
            'copies' => (int) $settings->print_copies,
            'ticket_url' => route('print-station.ticket', [$token, $order]),
        ]);

        return response()->json(['enabled' => (bool) $settings->auto_print, 'orders' => $orders]);
    }

    public function ticket(string $token, Order $order): View
    {
        $settings = $this->settings($token);
        abort_unless($order->restaurant_id === $settings->restaurant_id, 404);

        $order->load(['items', 'status', 'paymentMethod', 'restaurant']);

        return view('panel.ticket', ['order' => $order, 'restaurant' => $order->restaurant, 'sample' => false, 'station' => true, 'layout' => $settings->print_layout]);
    }

    public function printed(Request $request, string $token, Order $order): JsonResponse
    {
        $settings = $this->settings($token);
        abort_unless($order->restaurant_id === $settings->restaurant_id, 404);

        $this->queue->markPrinted($order);

        return response()->json(['ok' => true]);
    }

    /** A failed print gives the order back to the queue at once. */
    public function failed(string $token, Order $order): JsonResponse
    {
        $settings = $this->settings($token);
        abort_unless($order->restaurant_id === $settings->restaurant_id, 404);

        $order->forceFill(['print_claimed_at' => null])->save();

        return response()->json(['ok' => true]);
    }

    private function settings(string $token): RestaurantOrderSetting
    {
        abort_if(strlen($token) < 32, 404);

        $settings = RestaurantOrderSetting::query()->where('print_station_token', $token)->with('restaurant')->first();
        abort_if($settings === null || ! $settings->restaurant instanceof Restaurant || ! $settings->restaurant->hasFeature('orders'), 404);

        return $settings;
    }
}
