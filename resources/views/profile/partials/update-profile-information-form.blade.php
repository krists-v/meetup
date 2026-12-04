<section class="space-y-6">
    <header class="step-head">
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Profile</h2>
        <p>This is the name people see when you show up.</p>
    </header>

    <form id="profile-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('patch')
        <input type="hidden" name="section" value="profile">

        <div class="form-line">
            <label class="form-kicker" for="name">Name</label>
            <x-ui.field bare id="name" name="name" label="Name" placeholder="Alex" :value="old('name', $user->name)" required autofocus autocomplete="name" :messages="$errors->get('name')" />
        </div>

        <div class="form-line">
            <label class="form-kicker" for="bio">About you</label>
            <x-ui.field bare id="bio" name="bio" type="textarea" label="About you" placeholder="A line about how you play." :max="280" :value="old('bio', $user->bio)" :messages="$errors->get('bio')" />
        </div>

        <div class="form-line">
            <label class="form-kicker" for="city">City</label>
            <x-ui.field bare id="city" name="city" label="City" placeholder="Riga" :max="80" :value="old('city', $user->city)" autocomplete="address-level2" :messages="$errors->get('city')" />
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
