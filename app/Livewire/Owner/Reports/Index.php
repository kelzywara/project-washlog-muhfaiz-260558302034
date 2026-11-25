<?php

namespace App\Livewire\Owner\Reports;

use App\Services\OrderPricing;
use App\Services\OwnerReportManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Laporan Owner',
    'pageDescription' => 'Pantau nilai order, penerimaan kas, tagihan, layanan, dan pengeluaran tercatat.',
])]
#[Title('Laporan Owner | Washlog')]
class Index extends Component
{
    private const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    #[Locked]
    public string $period = '30_hari';

    public string $startDate = '';

    public string $endDate = '';

    #[Locked]
    public string $appliedStartDate = '';

    #[Locked]
    public string $appliedEndDate = '';

    public function boot(): void
    {
        $this->authorizeOwner();
    }

    public function mount(): void
    {
        $today = CarbonImmutable::now(self::DISPLAY_TIMEZONE)->startOfDay();
        $this->setAppliedPeriod('30_hari', $today->subDays(29), $today);
    }

    public function setPeriod(string $period): void
    {
        $this->authorizeOwner();

        $today = CarbonImmutable::now(self::DISPLAY_TIMEZONE)->startOfDay();
        [$start, $end] = match ($period) {
            'hari_ini' => [$today, $today],
            '7_hari' => [$today->subDays(6), $today],
            '30_hari' => [$today->subDays(29), $today],
            'bulan_ini' => [$today->startOfMonth(), $today],
            'bulan_lalu' => [$today->subMonthNoOverflow()->startOfMonth(), $today->startOfMonth()->subDay()],
            default => abort(404),
        };

        $this->setAppliedPeriod($period, $start, $end);
        $this->resetValidation();
    }

    public function applyFilters(): void
    {
        $this->authorizeOwner();

        $validated = $this->validate([
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:startDate',
                'before_or_equal:'.CarbonImmutable::now(self::DISPLAY_TIMEZONE)->toDateString(),
            ],
        ], [
            'startDate.required' => 'Tanggal awal wajib diisi.',
            'startDate.date_format' => 'Tanggal awal tidak valid.',
            'endDate.required' => 'Tanggal akhir wajib diisi.',
            'endDate.date_format' => 'Tanggal akhir tidak valid.',
            'endDate.after_or_equal' => 'Tanggal akhir harus sama atau sesudah tanggal awal.',
            'endDate.before_or_equal' => 'Tanggal akhir tidak boleh melewati hari ini.',
        ]);

        $start = CarbonImmutable::parse($validated['startDate'], self::DISPLAY_TIMEZONE)->startOfDay();
        $end = CarbonImmutable::parse($validated['endDate'], self::DISPLAY_TIMEZONE)->startOfDay();

        if ($start->diffInDays($end) > 365) {
            $this->addError('startDate', 'Rentang laporan maksimal 366 hari.');

            return;
        }

        $this->setAppliedPeriod('custom', $start, $end);
        $this->resetValidation();
    }

    public function render(OwnerReportManager $reports, OrderPricing $pricing): View
    {
        $report = $reports->summarize($this->appliedStartDate, $this->appliedEndDate);
        $start = CarbonImmutable::parse($this->appliedStartDate, self::DISPLAY_TIMEZONE)->locale('id');
        $end = CarbonImmutable::parse($this->appliedEndDate, self::DISPLAY_TIMEZONE)->locale('id');

        return view('livewire.owner.reports.index', [
            'report' => $report,
            'pricing' => $pricing,
            'periodLabel' => $start->translatedFormat('d F Y').' – '.$end->translatedFormat('d F Y'),
            'periodPresets' => [
                'hari_ini' => 'Hari ini',
                '7_hari' => '7 hari',
                '30_hari' => '30 hari',
                'bulan_ini' => 'Bulan ini',
                'bulan_lalu' => 'Bulan lalu',
            ],
        ]);
    }

    private function setAppliedPeriod(string $period, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $this->period = $period;
        $this->startDate = $start->toDateString();
        $this->endDate = $end->toDateString();
        $this->appliedStartDate = $this->startDate;
        $this->appliedEndDate = $this->endDate;
    }

    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);
    }
}
