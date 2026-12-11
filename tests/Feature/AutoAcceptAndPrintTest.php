<?php

use App\Actions\Orders\AcceptOrder;
use App\Actions\Settings\SaveOrderSettings;
use App\Models\Category;
use App\Models\Dish;
use App\Models\DishStatus;
use App\Models\Order;
use App\Models\RestaurantOrderSetting;
use App\Models\User;
use App\Services\Printing\PrintQueue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Aceite automático e impressão dos pedidos aceitos (estação de impressão da loja).
 */
beforeEach(function () {
    seedReferenceData();
    $this->dono = User::factory()->create();
    $this->restaurant = $this->dono->restaurant;
    $this->settings = RestaurantOrderSetting::factory()->create([
        'restaurant_id' => $this->restaurant->id,
        'whatsapp_number' => '5569996041447',
        'pix_key' => 'teste@docin.com.br', 'pix_holder' => 'Docin', 'pix_city' => 'Porto Velho',
        'auto_print_since' => now()->subMinute(),
    ]);
    $this->category = Category::factory()->create(['restaurant_id' => $this->restaurant->id]);
    $this->dish = Dish::factory()->create([
        'restaurant_id' => $this->restaurant->id, 'category_id' => $this->category->id,
        'status_id' => DishStatus::idFor('ativo'), 'name' => 'X-Bacon', 'price' => '28.90',
    ]);
});

function checkoutPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'items' => [['dish_id' => test()->dish->id, 'quantity' => 1]],
        'fulfillment' => 'retirada',
        'customer' => ['name' => 'Ana Teste', 'phone' => '(69) 99999-0000'],
        'payment_method' => 'pix',
    ], $overrides);
}

function acceptedOrder(array $attributes = []): Order
{
    return Order::factory()->status('em_preparo')->create(array_merge([
        'restaurant_id' => test()->restaurant->id, 'accepted_at' => now(),
    ], $attributes));
}

function stationToken(): string
{
    $token = app(PrintQueue::class)->newToken();
    test()->settings->update(['print_station_token' => $token, 'auto_print' => true, 'auto_print_since' => now()->subMinute()]);

    return $token;
}

it('leaves the order new when auto accept is off', function () {
    $response = $this->postJson(route('feed.orders.store', $this->restaurant), checkoutPayload())->assertCreated();

    expect(Order::query()->where('code', $response->json('code'))->firstOrFail()->statusSlug())->toBe('novo');
});

it('accepts a new order by itself when auto accept is on', function () {
    $this->settings->update(['auto_accept' => true]);

    $response = $this->postJson(route('feed.orders.store', $this->restaurant), checkoutPayload())->assertCreated();
    $order = Order::query()->where('code', $response->json('code'))->firstOrFail();

    expect($order->statusSlug())->toBe('em_preparo')
        ->and($order->accepted_at)->not->toBeNull()
        ->and($order->history)->toHaveCount(2);
});

it('keeps an order with the delivery fee still to be agreed waiting for the dono', function () {
    $this->settings->update(['auto_accept' => true, 'delivery_mode' => 'a_combinar']);

    $response = $this->postJson(route('feed.orders.store', $this->restaurant), checkoutPayload([
        'fulfillment' => 'entrega',
        'address' => ['street' => 'Rua A', 'number' => '1', 'neighborhood' => 'Centro'],
    ]))->assertCreated();

    $order = Order::query()->where('code', $response->json('code'))->firstOrFail();

    expect($order->delivery_fee_pending)->toBeTrue()
        ->and($order->statusSlug())->toBe('novo');
});

it('validates the automation settings and starts printing from the moment it is switched on', function () {
    $this->settings->update(['auto_print' => false, 'auto_print_since' => null]);

    app(SaveOrderSettings::class)->handle($this->restaurant, ['auto_print' => true, 'print_copies' => 2, 'print_layout' => 'cozinha']);

    $settings = $this->settings->fresh();
    expect($settings->auto_print)->toBeTrue()
        ->and($settings->print_copies)->toBe(2)
        ->and($settings->print_layout)->toBe('cozinha')
        ->and($settings->auto_print_since)->not->toBeNull();

    expect(fn () => app(SaveOrderSettings::class)->handle($this->restaurant, ['print_copies' => 9]))
        ->toThrow(ValidationException::class);
});

it('creates the station link when the dono saves the automation card', function () {
    Livewire::actingAs($this->dono)->test('pages::panel.settings')
        ->set('auto_print', true)->set('auto_accept', true)
        ->call('saveAutomation')->assertHasNoErrors();

    $settings = $this->settings->fresh();
    expect($settings->auto_accept)->toBeTrue()
        ->and($settings->print_station_token)->toHaveLength(48);
});

it('prints only orders accepted after printing was switched on, and each one once', function () {
    $token = stationToken();
    $old = acceptedOrder(['accepted_at' => now()->subHour()]);
    $new = acceptedOrder(['code' => 'D-NOVO1']);
    $fresh = Order::factory()->status('novo')->create(['restaurant_id' => $this->restaurant->id]);

    $first = $this->getJson(route('print-station.pending', $token))->assertOk()->json();
    expect($first['enabled'])->toBeTrue()
        ->and(collect($first['orders'])->pluck('id')->all())->toBe([$new->id]);

    // reserved: a second poll does not hand the same order again
    expect($this->getJson(route('print-station.pending', $token))->json('orders'))->toBe([]);

    $this->postJson(route('print-station.printed', [$token, $new]))->assertOk();
    expect($new->fresh())->printed_at->not->toBeNull()->print_count->toBe(1);

    expect($this->getJson(route('print-station.pending', $token))->json('orders'))->toBe([])
        ->and($old->fresh()->printed_at)->toBeNull()
        ->and($fresh->fresh()->printed_at)->toBeNull();
});

it('gives the order back to the queue when the station fails to print', function () {
    $token = stationToken();
    $order = acceptedOrder();

    $this->getJson(route('print-station.pending', $token))->assertJsonCount(1, 'orders');
    $this->postJson(route('print-station.failed', [$token, $order]))->assertOk();

    $this->getJson(route('print-station.pending', $token))->assertJsonCount(1, 'orders');
});

it('queues an order accepted by hand just like an automatic one', function () {
    $token = stationToken();
    $order = Order::factory()->status('novo')->create(['restaurant_id' => $this->restaurant->id]);

    $this->getJson(route('print-station.pending', $token))->assertJsonCount(0, 'orders');

    app(AcceptOrder::class)->handle($order, '0,00', $this->dono);

    $this->getJson(route('print-station.pending', $token))->assertJsonCount(1, 'orders');
});

it('prints nothing while auto print is off and marks the station as seen', function () {
    $token = stationToken();
    $this->settings->update(['auto_print' => false]);
    acceptedOrder();

    $this->getJson(route('print-station.pending', $token))->assertJson(['enabled' => false, 'orders' => []]);

    expect($this->settings->fresh()->printStationOnline())->toBeTrue();
});

it('renders the ticket for the station without toolbar, and without prices in the kitchen layout', function () {
    $token = stationToken();
    $order = acceptedOrder();
    $order->items()->create(['name' => 'X-Bacon', 'quantity' => 1, 'unit_price' => '40.00', 'total' => '40.00']);

    $this->get(route('print-station.ticket', [$token, $order]))->assertOk()
        ->assertSee('X-Bacon')->assertSee('TOTAL')->assertDontSee('data-ticket-print', false);

    $this->settings->update(['print_layout' => 'cozinha']);

    $this->get(route('print-station.ticket', [$token, $order]))->assertOk()
        ->assertSee('X-Bacon')->assertDontSee('TOTAL')->assertDontSee('R$ 40,00');
});

it('rejects a wrong token and never serves an order of another store', function () {
    $token = stationToken();
    $foreign = Order::factory()->status('em_preparo')->create(['accepted_at' => now()]);

    $this->getJson(route('print-station.pending', str_repeat('a', 48)))->assertNotFound();
    $this->get(route('print-station.show', 'curto'))->assertNotFound();
    $this->get(route('print-station.ticket', [$token, $foreign]))->assertNotFound();
    $this->postJson(route('print-station.printed', [$token, $foreign]))->assertNotFound();
    expect($foreign->fresh()->printed_at)->toBeNull();

    $this->get(route('print-station.show', $token))->assertOk()->assertSee('Impressão automática');
});

it('warns on the order manager when auto print is on but no station is connected, and offers a reprint', function () {
    $token = stationToken();
    $order = acceptedOrder();

    Livewire::actingAs($this->dono)->test('pages::panel.orders')
        ->assertSeeHtml('data-station-warning')->assertSeeHtml('data-badge="print-waiting"');

    $this->getJson(route('print-station.pending', $token));
    $this->postJson(route('print-station.printed', [$token, $order]));

    Livewire::actingAs($this->dono)->test('pages::panel.orders')
        ->assertDontSeeHtml('data-station-warning')->assertSeeHtml('data-badge="printed"')
        ->call('reprint', $order->id);

    expect($order->fresh()->printed_at)->toBeNull();
});

it('reports today\'s prints to the station panel and serves a test ticket', function () {
    $token = stationToken();
    $order = acceptedOrder(['code' => 'D-IMPR1']);
    $this->postJson(route('print-station.printed', [$token, $order]))->assertOk();

    $this->getJson(route('print-station.pending', $token))
        ->assertJsonPath('printed_today', 1)->assertJsonPath('last.code', 'D-IMPR1');

    $this->get(route('print-station.sample', $token))->assertOk()
        ->assertSee('COMANDA DE TESTE')->assertDontSee('data-ticket-print', false);

    $this->get(route('print-station.sample', 'curto'))->assertNotFound();
});
