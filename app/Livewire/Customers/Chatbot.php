<?php

namespace App\Livewire\Customers;

use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Chatbot FAQ',
    'pageDescription' => 'Tanyakan harga, jenis layanan, satuan, dan estimasi pengerjaan laundry.',
])]
#[Title('Chatbot FAQ | Washlog')]
class Chatbot extends Component
{
    private const string UNKNOWN_ANSWER = 'Maaf, informasi tersebut belum tersedia. Silakan hubungi kasir.';

    private const array QUICK_QUESTIONS = [
        'Berapa harga layanan cuci kiloan?',
        'Layanan apa saja yang tersedia?',
        'Apakah ada layanan cuci setrika?',
        'Berapa estimasi pengerjaannya?',
    ];

    public string $message = '';

    /** @var array<int, array{role: 'user'|'assistant', content: string}> */
    #[Locked]
    public array $messages = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'pelanggan', 403);
    }

    public function askQuickQuestion(string $question): void
    {
        abort_unless(in_array($question, self::QUICK_QUESTIONS, true), 403);

        $this->message = $question;
        $this->sendMessage();
    }

    public function sendMessage(): void
    {
        abort_unless(auth()->user()?->role === 'pelanggan', 403);

        $validated = $this->validate([
            'message' => ['required', 'string', 'max:300'],
        ], [
            'message.required' => 'Tulis pertanyaan terlebih dahulu.',
            'message.max' => 'Pertanyaan maksimal 300 karakter.',
        ]);

        $question = trim($validated['message']);
        if ($question === '') {
            $this->addMessage('assistant', 'Tulis pertanyaan terlebih dahulu.');
            $this->dispatch('chat-updated');

            return;
        }

        $limiterKey = 'customer-chatbot:'.auth()->id();
        if (RateLimiter::tooManyAttempts($limiterKey, 6)) {
            $this->addMessage('assistant', 'Terlalu banyak pertanyaan. Silakan coba lagi dalam '.RateLimiter::availableIn($limiterKey).' detik.');
            $this->dispatch('chat-updated');

            return;
        }

        RateLimiter::hit($limiterKey, 60);
        $this->addMessage('user', $question);
        $this->message = '';

        $this->addMessage('assistant', $this->answerQuestion($question));
        $this->dispatch('chat-updated');
    }

    public function render(): View
    {
        return view('livewire.customers.chatbot', [
            'quickQuestions' => self::QUICK_QUESTIONS,
        ]);
    }

    private function answerQuestion(string $question): string
    {
        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'unit', 'price', 'estimated_duration_hours']);

        $classification = $this->classifyLocally($question, $services);

        if ($classification['intent'] === 'out_of_domain') {
            return 'Maaf, saya hanya membantu informasi layanan laundry Washlog seperti jenis layanan, harga, satuan, dan estimasi pengerjaan.';
        }

        if ($classification['intent'] === 'unknown') {
            $keywords = preg_match('/[@\d]|\b(?:password|sandi|kata sandi|alamat|jalan|nama saya|nomor|telepon|kontak|pin|otp)\b/iu', $question) === 1
                ? '' : $this->faqKeywords($question);
            $classification = $this->classifyWithGroq($keywords, $services) ?? ['intent' => 'unknown', 'service_ids' => []];
        }

        return $this->formatClassification($classification, $services);
    }

    /**
     * @param  Collection<int, Service>  $services
     * @return array{intent: string, service_ids: array<int, int>}
     */
    private function classifyLocally(string $question, Collection $services): array
    {
        $normalizedQuestion = $this->normalizeText($question);
        $matchedServices = $this->matchServices($normalizedQuestion, $services);
        $isListQuestion = Str::contains($normalizedQuestion, [
            'daftar layanan', 'layanan apa saja', 'apa saja layanan', 'jenis layanan',
            'layanan yang tersedia', 'layanan apa yang', 'jasa yang tersedia', 'service apa saja',
            'sebutkan layanan', 'jenis laundry', 'ada layanan apa',
        ]);
        $asksAvailability = Str::contains($normalizedQuestion, [
            'apakah ada', 'ada layanan', 'ada jasa', 'tersedia', 'cek layanan',
            'apakah washlog melayani', 'bisa cuci', 'melayani cuci',
        ]);
        $asksPrice = Str::contains($normalizedQuestion, ['harga', 'tarif', 'biaya', 'ongkos', 'berapa bayar', 'berapa harganya']);
        $asksDuration = Str::contains($normalizedQuestion, [
            'estimasi', 'pengerjaan', 'berapa lama', 'berapa hari', 'durasi', 'selesai', 'lama proses', 'kapan selesai', 'waktu pengerjaan', 'berapa waktu', 'rampung',
        ]);
        $asksUnit = Str::contains($normalizedQuestion, ['satuan', 'per kilo', 'per kg', 'per kilogram', 'per item', 'per paket']);

        if ($isListQuestion) {
            return ['intent' => 'list', 'service_ids' => $services->modelKeys()];
        }

        if ($asksAvailability) {
            if ($matchedServices->isNotEmpty()) {
                return ['intent' => 'available', 'service_ids' => $matchedServices->modelKeys()];
            }

            if ($this->hasSpecificServiceTerms($normalizedQuestion)) {
                return ['intent' => 'unavailable', 'service_ids' => []];
            }

            return ['intent' => 'list', 'service_ids' => $services->modelKeys()];
        }

        if ($asksPrice || $asksDuration || $asksUnit) {
            if ($matchedServices->isNotEmpty()) {
                return [
                    'intent' => $asksUnit && ! $asksPrice && ! $asksDuration ? 'unit' : ($asksPrice ? 'price' : ($asksDuration ? 'duration' : 'unit')),
                    'service_ids' => $matchedServices->modelKeys(),
                ];
            }

            if (! $this->hasSpecificServiceTerms($normalizedQuestion)) {
                $intent = $asksPrice ? 'price' : ($asksDuration ? 'duration' : 'unit');

                return ['intent' => $intent, 'service_ids' => $services->modelKeys()];
            }
        }

        if ($this->isLaundryRelated($normalizedQuestion)) {
            return ['intent' => 'unknown', 'service_ids' => []];
        }

        return ['intent' => 'out_of_domain', 'service_ids' => []];
    }

    /**
     * @param  Collection<int, Service>  $services
     * @return Collection<int, Service>
     */
    private function matchServices(string $normalizedQuestion, Collection $services): Collection
    {
        if (Str::contains($normalizedQuestion, ['cuci setrika', 'cuci dan setrika'])) {
            return $services->filter(function (Service $service): bool {
                $serviceName = $this->normalizeText($service->name);

                return Str::contains($serviceName, ['cuci setrika', 'cuci dan setrika']);
            })->values();
        }

        $questionTerms = $this->meaningfulTerms($normalizedQuestion);

        if ($questionTerms === []) {
            return collect();
        }

        $scores = $services->mapWithKeys(function (Service $service) use ($questionTerms): array {
            $nameTerms = $this->meaningfulTerms($this->normalizeText($service->name));
            $descriptionTerms = $this->meaningfulTerms($this->normalizeText((string) $service->description));
            $unitTerms = $this->meaningfulTerms($this->normalizeText($service->unit));
            $overlap = (count(array_intersect($questionTerms, $nameTerms)) * 3)
                + (count(array_intersect($questionTerms, $unitTerms)) * 2)
                + count(array_intersect($questionTerms, $descriptionTerms));

            return [$service->id => $overlap];
        });
        $bestScore = $scores->max();

        if (! is_int($bestScore) || $bestScore < 1) {
            return collect();
        }

        return $services->filter(fn (Service $service): bool => $scores[$service->id] === $bestScore)->values();
    }

    /** @return array<int, string> */
    private function meaningfulTerms(string $text): array
    {
        $ignoredTerms = [
            'ada', 'apa', 'apakah', 'berapa', 'biaya', 'bisa', 'buat', 'dan', 'dengan', 'di', 'dong',
            'durasi', 'estimasi', 'harga', 'hari', 'jasa', 'jenis', 'kami', 'kapan', 'ke', 'kg', 'layanan', 'laundry', 'ongkos',
            'lama', 'mau', 'melayani', 'pakaian', 'pengerjaan', 'per', 'proses', 'saja', 'satuan', 'waktu',
            'selesai', 'service', 'saya', 'tarif', 'tersedia', 'untuk', 'yang', 'pengerjaannya',
            'cuci',
        ];

        return array_values(array_diff(explode(' ', $text), $ignoredTerms, ['']));
    }

    private function hasSpecificServiceTerms(string $question): bool
    {
        return $this->meaningfulTerms($question) !== [];
    }

    private function isLaundryRelated(string $question): bool
    {
        return Str::contains($question, ['laundry', 'cuci', 'setrika', 'pakaian', 'layanan', 'jasa', 'kiloan', 'kg', 'dry', 'clean']);
    }

    private function normalizeText(string $text): string
    {
        $normalized = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::ascii(Str::lower($text))) ?? '');

        $normalized = preg_replace('/\b(?:kg|kilo|kilogram)\b/', 'kiloan', $normalized) ?? $normalized;

        return preg_replace('/\bpackages?\b/', 'paket', $normalized) ?? $normalized;
    }

    private function faqKeywords(string $question): string
    {
        $words = [
            'laundry', 'cuci', 'setrika', 'layanan', 'jasa', 'kiloan', 'item', 'paket',
            'harga', 'tarif', 'biaya', 'durasi', 'estimasi', 'lama', 'selesai',
            'tersedia', 'dry', 'clean', 'cleaning', 'express', 'reguler', 'kilat',
            'sepatu', 'karpet', 'selimut', 'bedcover', 'jas', 'pakaian', 'noda', 'minyak',
            'daftar', 'jenis', 'satuan', 'pengerjaan',
        ];

        return implode(' ', array_intersect(explode(' ', $this->normalizeText($question)), $words));
    }

    /**
     * @param  Collection<int, Service>  $services
     * @return array{intent: string, service_ids: array<int, int>}|null
     */
    private function classifyWithGroq(string $question, Collection $services): ?array
    {
        $apiKey = config('services.groq.key');
        $model = config('services.groq.model');

        if ($question === '' || ! is_string($apiKey) || $apiKey === '' || ! is_string($model) || $model === '') {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->withToken($apiKey)
                ->connectTimeout(5)
                ->timeout(12)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0,
                    'max_tokens' => 200,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Klasifikasikan kata kunci FAQ laundry dalam Bahasa Indonesia. Pilih intent: list, price, unit, duration, available, unavailable, atau unknown. Pilih service_ids hanya dari daftar aktif. Jika tidak ada layanan cocok, isi array kosong. Kembalikan JSON dengan format {"intent":"unknown","service_ids":[]}. Katalog publik: '.json_encode($services->map(fn (Service $service): array => ['id' => $service->id, 'keywords' => $this->faqKeywords($service->name)])->values()->all(), JSON_THROW_ON_ERROR),
                        ],
                        ['role' => 'user', 'content' => $question],
                    ],
                ]);
        } catch (ConnectionException) {
            Log::warning('Customer chatbot Groq request failed to connect.');

            return null;
        }

        if ($response->status() === 429 || ! $response->successful()) {
            Log::warning('Customer chatbot Groq returned an unsuccessful response.', ['status' => $response->status()]);

            return null;
        }

        $content = $response->json('choices.0.message.content');
        $classification = is_string($content) ? json_decode($content, true) : null;

        if (! is_array($classification)
            || ! in_array($classification['intent'] ?? null, ['list', 'price', 'unit', 'duration', 'available', 'unavailable', 'unknown'], true)
            || ! is_array($classification['service_ids'] ?? null)) {
            Log::warning('Customer chatbot Groq returned an invalid classification.');

            return null;
        }

        $serviceIds = collect($classification['service_ids'])
            ->filter(fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn (int|string $id): int => (int) $id)
            ->unique()
            ->all();

        return [
            'intent' => $classification['intent'],
            'service_ids' => $serviceIds,
        ];
    }

    /**
     * @param  array{intent: string, service_ids: array<int, int>}  $classification
     * @param  Collection<int, Service>  $services
     */
    private function formatClassification(array $classification, Collection $services): string
    {
        $matchedServices = $services->whereIn('id', $classification['service_ids'])->values();

        if ($classification['intent'] === 'list') {
            return $this->formatServiceList($services);
        }

        if ($classification['intent'] === 'available') {
            return $matchedServices->isEmpty()
                ? self::UNKNOWN_ANSWER
                : 'Ya, layanan berikut tersedia: '.$matchedServices->pluck('name')->implode(', ').'.';
        }

        if ($classification['intent'] === 'unavailable') {
            return 'Maaf, layanan tersebut belum tersedia. Silakan hubungi kasir untuk informasi lebih lanjut.';
        }

        if ($matchedServices->isEmpty()) {
            return self::UNKNOWN_ANSWER;
        }

        return match ($classification['intent']) {
            'price' => $this->formatServicePrices($matchedServices),
            'unit' => $this->formatServiceUnits($matchedServices),
            'duration' => $this->formatServiceDurations($matchedServices),
            default => self::UNKNOWN_ANSWER,
        };
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    private function formatServiceList(Collection $services): string
    {
        if ($services->isEmpty()) {
            return self::UNKNOWN_ANSWER;
        }

        $items = $services->map(function (Service $service): string {
            $description = filled($service->description) ? ' — '.$service->description : '';

            return $service->name.$description.' · Rp '.$this->formatPrice((string) $service->price).' per '.$this->unitLabel($service->unit);
        });

        return "Layanan yang tersedia:\n• ".$items->implode("\n• ");
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    private function formatServicePrices(Collection $services): string
    {
        $items = $services->map(fn (Service $service): string => $service->name.': Rp '.$this->formatPrice((string) $service->price).' per '.$this->unitLabel($service->unit));

        return $items->implode("\n");
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    private function formatServiceUnits(Collection $services): string
    {
        $items = $services->map(fn (Service $service): string => $service->name.': satuan per '.$this->unitLabel($service->unit).'.');

        return $items->implode("\n");
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    private function formatServiceDurations(Collection $services): string
    {
        $items = $services->map(function (Service $service): string {
            if ($service->estimated_duration_hours === null) {
                return $service->name.': estimasi pengerjaan belum tersedia. Silakan hubungi kasir.';
            }

            return $service->name.': sekitar '.$service->estimated_duration_hours.' jam.';
        });

        return $items->implode("\n");
    }

    private function unitLabel(string $unit): string
    {
        return match ($unit) {
            'kg' => 'kg',
            'item' => 'item',
            'package' => 'paket',
            default => $unit,
        };
    }

    private function formatPrice(string $price): string
    {
        $decimalPlaces = str_ends_with($price, '.00') ? 0 : 2;

        return number_format((float) $price, $decimalPlaces, ',', '.');
    }

    private function addMessage(string $role, string $content): void
    {
        $this->messages[] = ['role' => $role, 'content' => $content];
        $this->messages = array_slice($this->messages, -12);
    }
}
