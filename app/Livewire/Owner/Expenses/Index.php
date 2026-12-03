<?php

namespace App\Livewire\Owner\Expenses;

use App\Models\Expense;
use App\Services\OrderPricing;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Pengeluaran',
    'pageDescription' => 'Catat biaya operasional dan koreksi pencatatan dengan riwayat perubahan.',
])]
#[Title('Pengeluaran | Washlog')]
class Index extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public int $correctionCount = 0;

    public array $entry = ['title' => '', 'category' => '', 'amount' => '', 'expense_date' => '', 'notes' => ''];

    public string $correctionReason = '';

    public string $search = '';

    public string $month = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);
    }

    public function mount(): void
    {
        $this->entry['expense_date'] = now('Asia/Jakarta')->toDateString();
    }

    public function edit(int $expenseId): void
    {
        $expense = Expense::query()->findOrFail($expenseId);
        $this->editingId = $expense->id;
        $this->correctionCount = count($expense->corrections ?? []);
        $this->entry = [
            'title' => $expense->title,
            'category' => $expense->category,
            'amount' => $expense->amount,
            'expense_date' => $expense->expense_date->toDateString(),
            'notes' => $expense->notes ?? '',
        ];
        $this->correctionReason = '';
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('entry', 'correctionReason', 'editingId', 'correctionCount');
        $this->mount();
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'entry.title' => ['required', 'string', 'max:150'],
            'entry.category' => ['required', 'string', 'max:100'],
            'entry.amount' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/', 'numeric', 'gt:0'],
            'entry.expense_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'entry.notes' => ['nullable', 'string', 'max:1000'],
            'correctionReason' => [$this->editingId === null ? 'nullable' : 'required', 'string', 'max:500'],
        ], attributes: [
            'entry.title' => 'nama pengeluaran',
            'entry.category' => 'kategori',
            'entry.amount' => 'nominal',
            'entry.expense_date' => 'tanggal pengeluaran',
            'entry.notes' => 'catatan',
            'correctionReason' => 'alasan koreksi',
        ]);
        $entry = $validated['entry'];
        $isCorrection = $this->editingId !== null;

        DB::transaction(function () use ($entry, $isCorrection, $validated): void {
            if (! $isCorrection) {
                Expense::query()->create([...$entry, 'created_by' => auth()->id()]);

                return;
            }

            $expense = Expense::query()->lockForUpdate()->findOrFail($this->editingId);
            $corrections = $expense->corrections ?? [];

            if (count($corrections) !== $this->correctionCount) {
                throw ValidationException::withMessages(['correctionReason' => 'Pengeluaran sudah dikoreksi di sesi lain. Buka ulang data sebelum menyimpan.']);
            }

            $corrections[] = [
                'owner_id' => auth()->id(),
                'corrected_at' => now()->toIso8601String(),
                'reason' => $validated['correctionReason'],
                'previous' => array_intersect_key($expense->getRawOriginal(), $entry),
            ];
            $expense->fill($entry)->forceFill(['corrections' => $corrections])->save();
        });

        $this->cancelEdit();
        $this->resetPage();
        $this->dispatch('washlog-alert', type: 'success', message: $isCorrection ? 'Koreksi pengeluaran tersimpan.' : 'Pengeluaran berhasil dicatat.');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMonth(): void
    {
        $this->resetPage();
    }

    public function render(OrderPricing $pricing): View
    {
        $search = mb_substr(trim($this->search), 0, 80);
        $month = preg_match('/\A[1-9]\d{3}-(0[1-9]|1[0-2])\z/', $this->month)
            ? CarbonImmutable::parse($this->month.'-01') : null;
        $expenses = Expense::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->whereLike('title', '%'.$search.'%')->orWhereLike('category', '%'.$search.'%')))
            ->when($month, fn ($query) => $query->where('expense_date', '>=', $month->toDateString())
                ->where('expense_date', '<', $month->addMonth()->toDateString()))
            ->latest('expense_date')->latest('id')->paginate(12);

        return view('livewire.owner.expenses.index', compact('expenses', 'pricing'));
    }
}
