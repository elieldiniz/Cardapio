<?php

namespace App\Services\Printing;

use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The orders waiting for the kitchen printer (the "print station" of the store). An order is
 * printable once the dono accepted it (by hand or automatically) and it has not come out yet.
 * `claim` reserves an order for one station for CLAIM_SECONDS, so two stations (or two polls)
 * never print the same ticket; a station that dies halfway gives the order back by itself.
 */
class PrintQueue
{
    public const CLAIM_SECONDS = 60;

    /** An order accepted longer ago than this is not printed on its own any more (a stale backlog). */
    public const MAX_AGE_HOURS = 12;

    public function pendingQuery(Restaurant $restaurant): Builder
    {
        $settings = $restaurant->orderSettings();

        return Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereNotNull('accepted_at')
            ->whereNull('printed_at')
            ->where('accepted_at', '>=', max($settings->auto_print_since ?? now(), now()->subHours(self::MAX_AGE_HOURS)))
            ->whereHas('status', fn ($status) => $status->whereIn('slug', ['em_preparo', 'em_rota']));
    }

    /**
     * Orders to print now: reserved for the caller before they are returned.
     *
     * @return Collection<int, Order>
     */
    public function claimPending(Restaurant $restaurant, int $limit = 5): Collection
    {
        if (! $restaurant->orderSettings()->auto_print) {
            return collect();
        }

        return $this->pendingQuery($restaurant)
            ->where(fn ($query) => $query->whereNull('print_claimed_at')->orWhere('print_claimed_at', '<', now()->subSeconds(self::CLAIM_SECONDS)))
            ->orderBy('accepted_at')
            ->limit($limit)
            ->get()
            ->filter(fn (Order $order) => $this->claim($order))
            ->values();
    }

    /** Atomic: only one caller gets true for the same order inside the claim window. */
    public function claim(Order $order): bool
    {
        return Order::query()
            ->whereKey($order->id)
            ->whereNull('printed_at')
            ->where(fn ($query) => $query->whereNull('print_claimed_at')->orWhere('print_claimed_at', '<', now()->subSeconds(self::CLAIM_SECONDS)))
            ->update(['print_claimed_at' => now()]) === 1;
    }

    public function markPrinted(Order $order): void
    {
        $order->forceFill(['printed_at' => now(), 'print_count' => $order->print_count + 1, 'print_claimed_at' => null])->save();
    }

    /** A manual reprint puts the order back in the queue. */
    public function requeue(Order $order): void
    {
        $order->forceFill(['printed_at' => null, 'print_claimed_at' => null])->save();
    }

    /** Accepted orders (in the window) that have not come out of the printer. */
    public function waitingCount(Restaurant $restaurant): int
    {
        return $this->pendingQuery($restaurant)->count();
    }

    public function newToken(): string
    {
        return Str::random(48);
    }
}
