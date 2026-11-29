<section class="space-y-6">
    <header class="step-head">
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Profile</h2>
        <p>This is the name people see when you show up.</p>
        <p class="mt-1">
            <x-ui.badge tone="neutral" data-attendance="{{ $user->attendanceLabel() }}">{{ $user->attendanceLabel() }}</x-ui.badge>
        </p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('patch')
        <input type="hidden" name="section" value="profile">

        <div class="space-y-2">
            <p class="text-base font-medium text-ink" id="avatar-label">Photo</p>
            @if ($user->avatarUrl())
                <x-ui.avatar :name="$user->name" :user="$user" size="photo" />
                <x-ui.checkbox name="remove_avatar" value="1" :checked="(bool) old('remove_avatar')">Remove photo</x-ui.checkbox>
            @endif
            <label class="drop-zone" for="avatar">
                <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp,image/gif" aria-labelledby="avatar-label">
                <span>Add a photo</span>
            </label>
            <x-ui.error :messages="$errors->get('avatar')" />
        </div>

        <x-ui.field id="name" name="name" label="Name" icon="user" placeholder="Alex" :value="old('name', $user->name)" required autofocus autocomplete="name" :messages="$errors->get('name')" />

        <div class="space-y-2">
            <x-ui.label for="game_reminders" value="Reminders" />
            <input type="hidden" name="game_reminders" value="0">
            <x-ui.checkbox id="game_reminders" name="game_reminders" value="1" :checked="filter_var(old('game_reminders', $user->game_reminders), FILTER_VALIDATE_BOOLEAN)">Remind me before a game</x-ui.checkbox>
            <p class="text-base text-ink-muted">About three hours before. You'll get the time, the place, and who's in.</p>
        </div>

        <div class="space-y-3">
            <x-ui.button type="submit">Save</x-ui.button>

            @if (session('status') === 'profile-updated' && request('tab', 'profile') === 'profile')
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
