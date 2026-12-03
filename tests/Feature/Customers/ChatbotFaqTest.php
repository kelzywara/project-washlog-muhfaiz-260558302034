<?php

use App\Livewire\Customers\Chatbot;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

function chatbotService(array $overrides = []): Service
{
    return Service::query()->create(array_merge([
        'name' => 'Cuci Kiloan',
        'description' => 'Cuci pakaian per kilogram',
        'unit' => 'kg',
        'price' => '7000.00',
        'estimated_duration_hours' => 24,
        'is_active' => true,
    ], $overrides));
}

function fakeGroqIntent(string $intent, array $serviceIds = []): void
{
    config(['services.groq.key' => 'test-groq-secret', 'services.groq.model' => 'test-model']);

    Http::preventStrayRequests();
    Http::fake([
        'api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['intent' => $intent, 'service_ids' => $serviceIds])]]],
        ]),
    ]);
}

it('provides the customer full-page chatbot and requires authentication', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);

    $this->get(route('pelanggan.chatbot.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('pelanggan.chatbot.index'))
        ->assertOk()
        ->assertSee('wire:id', false)
        ->assertSee('Chatbot FAQ')
        ->assertSee('Asisten Washlog')
        ->assertSee('Pertanyaan cepat')
        ->assertSee('Berapa harga layanan cuci kiloan?');
});

it('rejects owners and cashiers from the customer chatbot and livewire actions', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('pelanggan.chatbot.index'))->assertForbidden();
    Livewire::actingAs($user)->test(Chatbot::class)->assertForbidden();
})->with(['owner' => 'owner', 'cashier' => 'kasir']);

it('answers service prices directly from active database data without requiring Groq', function () {
    chatbotService(['price' => '8750.50']);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    config(['services.groq.key' => 'test-groq-secret', 'services.groq.model' => 'test-model']);
    Http::preventStrayRequests();
    Http::fake(['api.groq.com/*' => Http::response([], 500)]);

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Berapa harga laundry per kilo?')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSee('Rp 8.750,50 per kg')
        ->assertDontSee('test-groq-secret');

    Http::assertNothingSent();
});

it('does not offer inactive services in list answers or send them to Groq', function () {
    chatbotService();
    $inactiveService = chatbotService(['name' => 'Cuci Khusus', 'is_active' => false, 'price' => '99000.00']);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('list');

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Layanan apa saja yang tersedia?')
        ->call('sendMessage')
        ->assertSee('Cuci Kiloan')
        ->assertDontSee('Cuci Khusus');

    expect($inactiveService->is_active)->toBeFalse();
    Http::assertNothingSent();
});

it('does not invent an estimate when the service duration is missing', function () {
    $service = chatbotService(['estimated_duration_hours' => null]);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('duration', [$service->id]);

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Berapa estimasi pengerjaan cuci kiloan?')
        ->call('sendMessage')
        ->assertSee('estimasi pengerjaan belum tersedia')
        ->assertSee('Silakan hubungi kasir')
        ->assertDontSee('24 jam');

    Http::assertNothingSent();
});

it('returns the specified fallback when the model finds no service information', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('unknown');

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Berapa harga layanan dry cleaning?')
        ->call('sendMessage')
        ->assertSee('Maaf, informasi tersebut belum tersedia. Silakan hubungi kasir.');
});

it('sends only FAQ keywords to Groq and keeps requests with personal identifiers local', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('unknown');
    $chat = Livewire::actingAs($customer)->test(Chatbot::class);

    $chat->set('message', 'Akankah laundry bisa menghilangkan noda minyak anonim dari pakaian?')->call('sendMessage');
    Http::assertSent(fn ($request): bool => $request['messages'][1]['content'] === 'laundry noda minyak pakaian');

    $chat->set('message', 'Laundry untuk nota WASH-UJI123, alamat Jalan Uji, akun sintetis@example.test, sandi setrika')
        ->call('sendMessage');
    Http::assertSentCount(1);
});

it('validates empty and overly long messages before making an api request', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('unknown');
    $component = Livewire::actingAs($customer)->test(Chatbot::class);

    $component->set('message', '')->call('sendMessage')->assertHasErrors(['message' => 'required']);
    $component->set('message', str_repeat('a', 301))->call('sendMessage')->assertHasErrors(['message' => 'max']);

    Http::assertNothingSent();
});

it('rate limits chatbot requests server-side per customer', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $limiterKey = 'customer-chatbot:'.$customer->id;
    RateLimiter::clear($limiterKey);
    fakeGroqIntent('unknown');
    $component = Livewire::actingAs($customer)->test(Chatbot::class);

    foreach (range(1, 6) as $attempt) {
        $component->set('message', 'Pertanyaan '.$attempt)->call('sendMessage');
    }

    $component->set('message', 'Pertanyaan ketujuh')->call('sendMessage')->assertSee('Terlalu banyak pertanyaan');

    expect(RateLimiter::attempts($limiterKey))->toBe(6);
    Http::assertSentCount(0);
});

it('handles Groq rate limits, server failures, and connection timeouts without breaking the page', function (string $failure) {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    config(['services.groq.key' => 'test-groq-secret', 'services.groq.model' => 'test-model']);
    Http::preventStrayRequests();
    Http::fake([
        'api.groq.com/*' => $failure === 'timeout'
            ? Http::failedConnection()
            : Http::response([], $failure === 'rate-limit' ? 429 : 500),
    ]);

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Bisakah laundry menangani noda minyak di pakaian saya?')
        ->call('sendMessage')
        ->assertSee('Maaf, informasi tersebut belum tersedia. Silakan hubungi kasir.')
        ->assertSee('Asisten Washlog');
})->with(['rate-limit', 'server-error', 'timeout']);

it('answers service list, price, unit, duration, and availability without Groq', function () {
    chatbotService(['price' => '9250.00', 'estimated_duration_hours' => 36]);
    chatbotService(['name' => 'Setrika Saja', 'unit' => 'item', 'price' => '4000.00', 'estimated_duration_hours' => null]);
    chatbotService(['name' => 'Dry Clean', 'is_active' => false, 'price' => '50000.00']);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    config(['services.groq.key' => null, 'services.groq.model' => null]);
    Http::preventStrayRequests();
    $chat = Livewire::actingAs($customer)->test(Chatbot::class);

    $chat->set('message', 'Layanan apa saja yang tersedia?')
        ->call('sendMessage')
        ->assertSee('Cuci Kiloan')
        ->assertSee('Setrika Saja')
        ->assertDontSee('Dry Clean');
    $chat->set('message', 'Berapa harga cuci kiloan?')
        ->call('sendMessage')
        ->assertSee('Rp 9.250 per kg');
    $chat->set('message', 'Satuan cuci kiloan apa?')
        ->call('sendMessage')
        ->assertSee('satuan per kg');
    $chat->set('message', 'Berapa estimasi pengerjaannya?')
        ->call('sendMessage')
        ->assertSee('sekitar 36 jam')
        ->assertSee('estimasi pengerjaan belum tersedia');
    $chat->set('message', 'Apakah cuci kiloan tersedia?')
        ->call('sendMessage')
        ->assertSee('Ya, layanan berikut tersedia: Cuci Kiloan.');
    $chat->set('message', 'Apakah ada layanan cuci setrika?')
        ->call('sendMessage')
        ->assertSee('Maaf, layanan tersebut belum tersedia.');

    Http::assertNothingSent();
});

it('politely declines questions outside the laundry domain without calling Groq', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    config(['services.groq.key' => 'test-groq-secret', 'services.groq.model' => 'test-model']);
    Http::preventStrayRequests();

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Bagaimana cuaca hari ini?')
        ->call('sendMessage')
        ->assertSee('saya hanya membantu informasi layanan laundry Washlog');

    Http::assertNothingSent();
});

it('never returns the api key and escapes user text rather than rendering html', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('unknown');
    $secret = 'test-groq-secret';
    $component = Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', '<script>alert("xss")</script>')
        ->call('sendMessage')
        ->assertDontSee($secret)
        ->assertDontSeeHtml('<script>alert("xss")</script>')
        ->assertSee('&lt;script&gt;', false);

    expect($component->html())->not->toContain($secret);
});

it('leaves orders and payments unchanged when customers use the chatbot', function () {
    $service = chatbotService();
    $customer = User::factory()->create(['role' => 'pelanggan']);
    fakeGroqIntent('price', [$service->id]);
    $ordersBefore = Order::query()->count();
    $paymentsBefore = Payment::query()->count();

    Livewire::actingAs($customer)->test(Chatbot::class)
        ->set('message', 'Berapa harga cuci kiloan?')
        ->call('sendMessage');

    expect(Order::query()->count())->toBe($ordersBefore)
        ->and(Payment::query()->count())->toBe($paymentsBefore);
});

it('keeps the chatbot route named and registered as a livewire page', function () {
    expect(Route::has('pelanggan.chatbot.index'))->toBeTrue()
        ->and(Route::getRoutes()->getByName('pelanggan.chatbot.index')->getActionName())->toContain('LivewirePageController');
});
