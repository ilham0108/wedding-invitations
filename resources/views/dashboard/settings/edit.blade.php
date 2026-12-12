<x-layouts.app area="dashboard" :eyebrow="__('set up your account')" :title="__('Settings')">
    {{-- Jump list on the left (chips above the cards on phones); the part in view is marked as the current one. --}}
    <div class="grid gap-8 lg:grid-cols-[13rem_minmax(0,1fr)] lg:items-start" x-data="{ current: 'profile' }">
        <nav class="flex flex-wrap gap-2 lg:sticky lg:top-24 lg:flex-col" aria-label="{{ __('Settings sections') }}">
            @foreach (['profile' => __('Profile'), 'password' => __('Password'), 'delete-account' => __('Delete account')] as $anchor => $label)
                <a href="#{{ $anchor }}" x-on:click="current = @js($anchor)" class="nav-item"
                    x-bind:class="current === @js($anchor) && 'nav-item-active'" x-bind:aria-current="current === @js($anchor) ? 'true' : null">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="min-w-0 max-w-3xl space-y-8">
            <x-ui.card id="profile" class="scroll-mt-24" :title="__('Profile')" :description="__('Your name, contact details, and timezone.')"
                x-intersect.margin.-40%="current = 'profile'">
                <x-slot:leading>
                    <span class="flex h-14 w-14 shrink-0 -rotate-6 items-center justify-center rounded-full bg-accent font-display text-2xl uppercase text-white" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                </x-slot:leading>

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field name="name" :label="__('Full name')">
                            <x-ui.input name="name" :value="$user->name" required autocomplete="name" />
                        </x-ui.field>

                        <x-ui.field name="email" :label="__('Email')">
                            <x-ui.input name="email" type="email" :value="$user->email" required autocomplete="username" />
                        </x-ui.field>

                        <x-ui.field name="phone" :label="__('Phone (optional)')" :hint="__('Used for WhatsApp notifications later.')">
                            <x-ui.input name="phone" type="tel" :value="$user->phone" placeholder="+62 812 3456 7890" autocomplete="tel" />
                        </x-ui.field>

                        <x-ui.field name="timezone" :label="__('Timezone')">
                            <x-ui.select name="timezone" :value="$user->timezone" :options="array_combine($timezones, $timezones)" />
                        </x-ui.field>
                    </div>

                    <div class="flex items-center gap-4">
                        <x-ui.button variant="accent">{{ __('Save changes') }}</x-ui.button>
                        @if (session('status') === 'profile-updated')
                            <p class="font-hand text-2xl text-[#3f4d33]" role="status">{{ __('saved!') }}</p>
                        @endif
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card id="password" class="scroll-mt-24"
                :title="$user->hasPassword() ? __('Change password') : __('Set a password')"
                :description="$user->hasPassword() ? __('Use a long, unique password to keep your account secure.') : __('You sign in with Google. Set a password to also log in with your email.')"
                x-intersect.margin.-40%="current = 'password'">
                <form method="POST" action="{{ route('password.update') }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div @class(['grid gap-5', 'md:grid-cols-3' => $user->hasPassword(), 'md:grid-cols-2' => ! $user->hasPassword()])>
                        @if ($user->hasPassword())
                            <x-ui.field name="current_password" :label="__('Current password')" bag="updatePassword">
                                <x-ui.input name="current_password" type="password" bag="updatePassword" autocomplete="current-password" />
                            </x-ui.field>
                        @endif

                        <x-ui.field name="password" for="new_password" :label="__('New password')" bag="updatePassword">
                            <x-ui.input name="password" type="password" bag="updatePassword" id="new_password" autocomplete="new-password" />
                        </x-ui.field>

                        <x-ui.field name="password_confirmation" :label="__('Confirm new password')" bag="updatePassword">
                            <x-ui.input name="password_confirmation" type="password" bag="updatePassword" autocomplete="new-password" />
                        </x-ui.field>
                    </div>

                    <div class="flex items-center gap-4">
                        <x-ui.button>{{ $user->hasPassword() ? __('Update password') : __('Set password') }}</x-ui.button>
                        @if (session('status') === 'password-updated')
                            <p class="font-hand text-2xl text-[#3f4d33]" role="status">{{ __('Password updated.') }}</p>
                        @endif
                    </div>
                </form>
            </x-ui.card>

            {{-- Set apart from the cards (dashed red, no sticker shadow) so it is never mistaken for an everyday action. --}}
            <section id="delete-account" class="flex scroll-mt-24 flex-wrap items-center gap-6 rounded-[28px] border-2 border-dashed border-red-700 bg-[#fff7f5] px-6 py-5"
                aria-labelledby="delete-account-heading" x-intersect.margin.-40%="current = 'delete-account'">
                <div class="min-w-0 flex-1 basis-64">
                    <h2 id="delete-account-heading" class="font-hand text-[1.75rem] leading-tight text-red-800">{{ __('careful zone') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ink-soft">{{ __('Removes your account, invitations, and guest data for good.') }} {{ __('You confirm it once more before anything is deleted.') }}</p>
                </div>
                <x-ui.button variant="danger-outline" type="button" x-data x-on:click="$dispatch('open-modal', 'confirm-user-deletion')">{{ __('Delete account') }}</x-ui.button>
            </section>
        </div>
    </div>

    <x-ui.modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()">
        <form method="POST" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('DELETE')

            <h2 class="font-display text-2xl text-ink">{{ __('Delete your account permanently?') }}</h2>
            <p class="mt-1 text-sm text-ink-soft">{{ __('This cannot be undone. The following is deleted right away:') }}</p>

            {{-- Real counts from AccountDeletionService::summary(), so the user sees what is lost. --}}
            <ul class="mt-3 list-disc space-y-1 rounded-2xl border-2 border-dashed border-red-300 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-900">
                <li>{{ trans_choice(':count invitation, with its sections, photos, and music|:count invitations, with their sections, photos, and music', $deletion['invitations'], ['count' => Number::format($deletion['invitations'])]) }}</li>
                <li>{{ trans_choice(':count guest, with their personal link, RSVP, and wishes|:count guests, with their personal links, RSVPs, and wishes', $deletion['guests'], ['count' => Number::format($deletion['guests'])]) }}</li>
                <li>{{ __('Your WhatsApp campaigns, message templates, and connected WhatsApp number') }}</li>
            </ul>

            <p class="mt-3 text-sm text-ink-soft">
                {{ __('Invitation links you have shared stop working, and an active plan ends. Payment records are kept without your name or email.') }}
                @if ($deletion['guests'] > 0)
                    <a href="{{ route('dashboard.guests.index') }}" class="font-medium text-sage underline underline-offset-2 hover:text-ink">{{ __('Export your guest list first') }}</a>
                    {{ __('if you still need it.') }}
                @endif
            </p>

            @if ($user->hasPassword())
                <x-ui.field name="password" for="delete_password" :label="__('Password')" bag="userDeletion" class="mt-5">
                    <x-ui.input name="password" type="password" bag="userDeletion" id="delete_password" autocomplete="current-password" />
                </x-ui.field>
            @endif

            <div class="mt-5">
                <label for="confirm_permanent" class="flex cursor-pointer items-start gap-3 text-sm text-ink">
                    <input id="confirm_permanent" type="checkbox" name="confirm_permanent" value="1" required
                        class="mt-0.5 size-5 cursor-pointer rounded border-2 border-[#b3838a] text-red-700 focus:ring-red-700">
                    <span>{{ __('I understand that my invitations and guest data are deleted permanently and cannot be recovered.') }}</span>
                </label>
                @error('confirm_permanent', 'userDeletion')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- On phones "Keep my account" sits on top, so a stray tap lands on the safe choice; 44px targets. --}}
            <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <x-ui.button variant="secondary" type="button" class="h-11 sm:h-10" x-on:click="$dispatch('close-modal', 'confirm-user-deletion')">{{ __('Keep my account') }}</x-ui.button>
                <x-ui.button variant="danger" class="h-11 sm:h-10">{{ __('Delete permanently') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
