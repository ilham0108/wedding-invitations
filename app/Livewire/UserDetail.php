<?php

namespace App\Livewire;

use App\Livewire\Concerns\Notifies;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\Subscription\SubscriptionService;
use App\Services\UserManagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin user page (rules.md section 64): profile, subscription, invitations, recent activity,
 * and suspend / activate / delete.
 */
class UserDetail extends Component
{
    use Notifies, WithPagination;

    #[Locked]
    public string $userUlid = '';

    public string $reason = '';

    /** The "I understand this is permanent" box in the delete dialog. */
    public bool $confirmPermanent = false;

    /** "Give a plan" form: the plan (ulid) and for how many days. */
    public string $grantPlan = '';

    public int $grantDays = 30;

    public function mount(User $user): void
    {
        Gate::authorize('users.manage');

        $this->userUlid = $user->ulid;
    }

    public function suspend(UserManagementService $users): void
    {
        Gate::authorize('users.suspend');

        $this->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $users->suspend($this->user(), Auth::user(), $this->reason))) {
            $this->reason = '';
            $this->notify('success', __('Account suspended. The user is signed out and their invitations are offline.'));
        }
    }

    public function activate(UserManagementService $users): void
    {
        Gate::authorize('users.suspend');

        $users->activate($this->user(), Auth::user());
        $this->notify('success', __('Account activated.'));
    }

    /**
     * Give the user a paid plan without payment, replacing the current one (support, partners, refunds by credit).
     */
    public function grantSubscription(SubscriptionService $subscriptions): void
    {
        Gate::authorize('subscriptions.manage');

        $this->validate([
            'grantPlan' => ['required', Rule::exists(Plan::class, 'ulid')->where('is_free', false)],
            'grantDays' => ['required', 'integer', 'between:1,3650'],
        ]);

        $plan = Plan::query()->where('ulid', $this->grantPlan)->firstOrFail();
        $subscriptions->grant($this->user(), $plan, $this->grantDays, Auth::user());

        $this->reset('grantPlan');
        $this->notify('success', __(':plan given for :days days.', ['plan' => $plan->name, 'days' => $this->grantDays]));
    }

    /**
     * End the current subscription now; the user is on the free plan from then on.
     */
    public function cancelSubscription(SubscriptionService $subscriptions): void
    {
        Gate::authorize('subscriptions.manage');

        $current = $this->user()->subscriptions()->current()->with('plan:id,name')->first();

        if ($current !== null) {
            $subscriptions->cancel($current, Auth::user());
            $this->notify('success', __('Subscription ended. The user is on the free plan now.'));
        }
    }

    public function delete(UserManagementService $users): void
    {
        Gate::authorize('users.manage');

        $this->validate(
            ['confirmPermanent' => ['accepted']],
            ['confirmPermanent.accepted' => __('Tick the box to confirm that you understand this cannot be undone.')],
        );

        if ($this->attempt(fn () => $users->delete($this->user(), Auth::user()))) {
            session()->flash('success', __('Account deleted.'));
            $this->redirectRoute('admin.users.index', navigate: false);
        }
    }

    public function render(AccountDeletionService $accounts): View
    {
        $user = $this->user()->load([
            'roles:id,slug',
            'subscriptions' => fn ($query) => $query->with('plan:id,name')->latest('starts_at'),
        ]);

        return view('livewire.user-detail', [
            'user' => $user,
            'invitations' => $user->invitations()->with('template:id,name')->withCount('guests')->latest()->paginate(10, pageName: 'invitationsPage'),
            'current' => $user->subscriptions->first(fn ($subscription): bool => $subscription->isCurrent()),
            'activity' => AuditLog::query()->where('user_id', $user->getKey())->latest('created_at')->limit(10)->get(['action', 'metadata', 'ip_address', 'created_at']),
            'isSelf' => $user->is(Auth::user()),
            'grantablePlans' => Gate::allows('subscriptions.manage') ? Plan::query()->where('is_free', false)->ordered()->get(['ulid', 'name', 'is_active']) : collect(),
            // Real counts for the delete dialog; only needed where the delete action is offered.
            'deletion' => $user->is(Auth::user()) || $user->isSuperAdmin() ? null : $accounts->summary($user),
        ]);
    }

    /**
     * Run an action; guard failures (own account, super admin) become an error toast.
     */
    private function attempt(callable $action): bool
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            $this->notify('error', collect($exception->errors())->flatten()->first());

            return false;
        }

        return true;
    }

    private function user(): User
    {
        return User::query()->where('ulid', $this->userUlid)->firstOrFail();
    }
}
