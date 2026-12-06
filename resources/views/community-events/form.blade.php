@php
    $editing = $event->exists;
    $when = old('starts_at', $editing ? $event->starts_at->timezone('Europe/Riga')->format('Y-m-d\TH:i') : now()->addDay()->setTime(18, 0)->format('Y-m-d\TH:i'));
    $until = old('ends_at', $editing && $event->ends_at ? $event->ends_at->timezone('Europe/Riga')->format('Y-m-d\TH:i') : '');
@endphp

<x-app-layout :title="$editing ? 'Edit event' : 'Post an event'" description="Put a local event on EJAM.">
    <div class="page-wrap">
        <section class="step-card">
            <header class="step-head">
                <h1 class="font-display text-3xl font-normal uppercase text-ink">{{ $editing ? 'Edit event' : 'Post an event' }}</h1>
                <p>A tournament, an open court, a clinic, or a social. Not a casual game.</p>
            </header>

            <form class="space-y-4" method="POST" action="{{ $editing ? route('community-events.update', $event) : route('community-events.store') }}" enctype="multipart/form-data">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif

                <x-ui.field name="title" label="Name" :value="old('title', $event->title)" required maxlength="120" :messages="$errors->get('title')" />

                <x-ui.field type="select" name="type" label="Type" required :messages="$errors->get('type')">
                    @foreach (App\Models\CommunityEvent::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $event->type) === $key)>{{ $label }}</option>
                    @endforeach
                </x-ui.field>

                <x-ui.field type="select" name="sport" label="Sport" required :messages="$errors->get('sport')">
                    @foreach (App\Models\CommunityEvent::sports() as $key => $label)
                        <option value="{{ $key }}" @selected(old('sport', $event->sport ?: 'football') === $key)>{{ $label }}</option>
                    @endforeach
                </x-ui.field>

                <x-ui.field name="starts_at" type="datetime-local" label="Starts" :value="$when" required :messages="$errors->get('starts_at')" />
                <x-ui.field name="ends_at" type="datetime-local" label="Ends" :value="$until" hint="Optional." :messages="$errors->get('ends_at')" />

                <x-ui.field type="select" name="venue_id" label="Venue" :messages="$errors->get('venue_id')">
                    <option value="">No venue</option>
                    @foreach ($venues as $venue)
                        <option value="{{ $venue->id }}" @selected((string) old('venue_id', $event->venue_id) === (string) $venue->id)>{{ $venue->name }}</option>
                    @endforeach
                </x-ui.field>

                <x-ui.field name="location" label="Place" :value="old('location', $event->location)" hint="If it is not on the venue list." :messages="$errors->get('location')" />
                <x-ui.field name="latitude" label="Latitude" :value="old('latitude', $event->latitude)" hint="Optional." :messages="$errors->get('latitude')" />
                <x-ui.field name="longitude" label="Longitude" :value="old('longitude', $event->longitude)" :messages="$errors->get('longitude')" />
                <x-ui.field type="textarea" name="description" label="Details" :value="old('description', $event->description)" maxlength="2000" :messages="$errors->get('description')" />
                <x-ui.field name="price" label="Price" :value="old('price', $event->price)" hint="Free, or 10€. Optional." maxlength="40" :messages="$errors->get('price')" />
                <x-ui.field name="url" type="url" label="Link" :value="old('url', $event->url)" hint="http or https. Optional." :messages="$errors->get('url')" />
                <x-ui.field name="cover" type="file" label="Cover" accept="image/jpeg,image/png,image/webp,image/gif" :messages="$errors->get('cover')" />

                @if ($editing && $event->cover_path)
                    <x-ui.checkbox name="remove_cover" value="1" :checked="(bool) old('remove_cover')">Remove cover</x-ui.checkbox>
                @endif

                <x-ui.button type="submit" block>{{ $editing ? 'Save' : 'Post an event' }}</x-ui.button>
            </form>
        </section>
    </div>
</x-app-layout>
