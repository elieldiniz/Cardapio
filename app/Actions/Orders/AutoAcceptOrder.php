<?php

namespace App\Actions\Orders;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Accepts a freshly placed order on its own when the dono switched "aceitar automaticamente" on.
 * Only what the dono would accept without looking is accepted: an order whose delivery fee is
 * still "a combinar" needs the dono to set it, so it stays "novo". It reuses AcceptOrder, so the
 * history, the lock and the status rules are the same as a tap on "Aceitar". A failure here never
 * fails the customer's order: it simply stays "novo" for the dono.
 */
class AutoAcceptOrder
{
    public function __construct(private readonly AcceptOrder $accept) {}

    public function handle(Order $order): Order
    {
        $settings = $order->restaurant->orderSettings();

        if (! $settings->auto_accept || $order->status->slug !== 'novo' || $order->delivery_fee_pending) {
            return $order;
        }

        try {
            return $this->accept->handle($order)->load(['items', 'paymentMethod', 'status']);
        } catch (Throwable $exception) {
            Log::warning('Auto-accept failed, the order stays new.', ['order_id' => $order->id, 'error' => $exception->getMessage()]);

            return $order;
        }
    }
}
