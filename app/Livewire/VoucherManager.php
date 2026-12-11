<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Enums\VoucherType;
use App\Livewire\Concerns\Notifies;
use App\Models\Plan;
use App\Models\Voucher;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin: voucher codes customers type on the plans page or open from a promo link.
 */
class VoucherManager extends Component
{
    use Notifies, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public bool $showForm = false;

    #[Locked]
    public ?string $editingUlid = null;

    /** @var array{code: string, description: string, type: string, value: int|string, max_discount: int|string, usage_limit: int|string, once_per_user: bool, starts_at: string, ends_at: string, is_active: bool} */
    public array $form = [];

    /** @var array<int, string> Plan ULIDs; empty = every paid plan. */
    public array $planUlids = [];

    public function mount(): void
    {
        Gate::authorize('vouchers.manage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingUlid = null;
        $this->form = [
            'code' => '', 'description' => '', 'type' => VoucherType::Percent->value, 'value' => '', 'max_discount' => '',
            'usage_limit' => '', 'once_per_user' => true, 'starts_at' => '', 'ends_at' => '', 'is_active' => true,
        ];
        $this->planUlids = [];
        $this->showForm = true;
    }

    public function edit(string $voucherUlid): void
    {
        $voucher = $this->voucher($voucherUlid)->load('plans:id,ulid');

        $this->resetValidation();
        $this->editingUlid = $voucher->ulid;
        $this->form = [
            'code' => $voucher->code,
            'description' => (string) $voucher->description,
            'type' => $voucher->type->value,
            'value' => $voucher->value,
            'max_discount' => $voucher->max_discount ?? '',
            'usage_limit' => $voucher->usage_limit ?? '',
            'once_per_user' => $voucher->once_per_user,
            'starts_at' => $voucher->starts_at?->timezone($this->timezone())->format('Y-m-d') ?? '',
            'ends_at' => $voucher->ends_at?->timezone($this->timezone())->subSecond()->format('Y-m-d') ?? '',
            'is_active' => $voucher->is_active,
        ];
        $this->planUlids = $voucher->plans->pluck('ulid')->all();
        $this->showForm = true;
    }

    public function save(AuditLogger $auditLogger): void
    {
        Gate::authorize('vouchers.manage');

        $voucher = $this->editingUlid ? $this->voucher($this->editingUlid) : new Voucher;
        $this->form['code'] = Voucher::normalize((string) $this->form['code']);
        $percent = $this->form['type'] === VoucherType::Percent->value;

        $this->validate([
            'form.code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('vouchers', 'code')->ignore($voucher->id)],
            'form.description' => ['nullable', 'string', 'max:255'],
            'form.type' => ['required', Rule::enum(VoucherType::class)],
            'form.value' => $percent ? ['required', 'integer', 'min:1', 'max:100'] : ['required', 'integer', 'min:1000', 'max:100000000'],
            'form.max_discount' => $percent ? ['nullable', 'integer', 'min:1000', 'max:100000000'] : ['nullable'],
            'form.usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'form.starts_at' => ['nullable', 'date_format:Y-m-d'],
            'form.ends_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:form.starts_at'],
            'planUlids' => ['array'],
            'planUlids.*' => ['string', Rule::exists('plans', 'ulid')->where('is_free', false)],
        ], [
            'form.code.regex' => __('Use only letters, numbers, dashes, and underscores.'),
        ], [
            'form.code' => mb_strtolower(__('Code')),
            'form.value' => mb_strtolower(__('Discount')),
            'form.max_discount' => mb_strtolower(__('Maximum discount')),
            'form.usage_limit' => mb_strtolower(__('Usage limit')),
            'form.ends_at' => mb_strtolower(__('Valid until')),
        ]);

        $creating = ! $voucher->exists;

        DB::transaction(function () use ($voucher, $percent): void {
            $voucher->fill([
                'code' => $this->form['code'],
                'description' => trim((string) $this->form['description']) ?: null,
                'type' => $this->form['type'],
                'value' => (int) $this->form['value'],
                'max_discount' => $percent && $this->form['max_discount'] !== '' ? (int) $this->form['max_discount'] : null,
                'usage_limit' => $this->form['usage_limit'] !== '' ? (int) $this->form['usage_limit'] : null,
                'once_per_user' => (bool) $this->form['once_per_user'],
                // Whole days in the admin's timezone: from the start of the first day to the end of the last.
                'starts_at' => $this->form['starts_at'] !== '' ? CarbonImmutable::parse($this->form['starts_at'], $this->timezone())->startOfDay() : null,
                'ends_at' => $this->form['ends_at'] !== '' ? CarbonImmutable::parse($this->form['ends_at'], $this->timezone())->addDay()->startOfDay() : null,
                'is_active' => (bool) $this->form['is_active'],
            ])->save();

            $voucher->plans()->sync(Plan::query()->whereIn('ulid', $this->planUlids)->where('is_free', false)->pluck('id'));
        });

        $auditLogger->record($creating ? 'voucher.created' : 'voucher.updated', Auth::user(), $voucher, ['code' => $voucher->code]);

        $this->showForm = false;
        $this->notify('success', __('Voucher saved.'));
    }

    public function toggle(string $voucherUlid, AuditLogger $auditLogger): void
    {
        Gate::authorize('vouchers.manage');

        $voucher = $this->voucher($voucherUlid);
        $voucher->update(['is_active' => ! $voucher->is_active]);
        $auditLogger->record($voucher->is_active ? 'voucher.activated' : 'voucher.deactivated', Auth::user(), $voucher, ['code' => $voucher->code]);
    }

    /**
     * Orders keep the code as a snapshot, but a used voucher is kept for the usage history.
     */
    public function remove(string $voucherUlid, AuditLogger $auditLogger): void
    {
        Gate::authorize('vouchers.manage');

        $voucher = $this->voucher($voucherUlid);

        if ($voucher->orders()->exists()) {
            $voucher->update(['is_active' => false]);
            $auditLogger->record('voucher.deactivated', Auth::user(), $voucher, ['code' => $voucher->code]);
            $this->notify('warning', __('This voucher has been used, so it was deactivated instead of deleted.'));

            return;
        }

        $auditLogger->record('voucher.deleted', Auth::user(), null, ['code' => $voucher->code]);
        $voucher->delete();
        $this->notify('success', __('Voucher deleted.'));
    }

    public function render(): View
    {
        $search = Voucher::normalize($this->search);

        return view('livewire.voucher-manager', [
            'vouchers' => Voucher::query()
                ->with('plans:id,name')
                ->withCount(['orders as used_count' => fn ($query) => $query->where('status', OrderStatus::Paid)])
                ->when($search !== '', fn ($query) => $query->where('code', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->latest()
                ->paginate(20),
            'paidPlans' => Plan::query()->where('is_free', false)->ordered()->get(['id', 'ulid', 'name']),
            'types' => VoucherType::cases(),
            'timezone' => $this->timezone(),
        ]);
    }

    private function timezone(): string
    {
        return Auth::user()->timezone ?: config('app.timezone');
    }

    private function voucher(string $voucherUlid): Voucher
    {
        return Voucher::query()->where('ulid', $voucherUlid)->firstOrFail();
    }
}
