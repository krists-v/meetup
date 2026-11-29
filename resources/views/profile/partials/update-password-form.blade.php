<section class="space-y-4 border-t border-line pt-6">
    <header class="step-head">
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Password</h2>
        <p>Make it long, and don't reuse it.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <x-ui.field id="update_password_current_password" name="current_password" type="password" label="Current password" icon="lock" placeholder="Your password" autocomplete="current-password" :messages="$errors->updatePassword->get('current_password')" />

        <x-ui.field id="update_password_password" name="password" type="password" label="New password" placeholder="A long one" autocomplete="new-password" :messages="$errors->updatePassword->get('password')" />

        <x-ui.field id="update_password_password_confirmation" name="password_confirmation" type="password" label="Confirm password" placeholder="Same one again" autocomplete="new-password" :messages="$errors->updatePassword->get('password_confirmation')" />

        <div class="space-y-3">
            <x-ui.button type="submit">Save</x-ui.button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-base text-ink-muted"
                >Saved.</p>
            @endif
        </div>
    </form>
</section>
