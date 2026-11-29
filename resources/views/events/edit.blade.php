<x-app-layout title="Edit game" description="Change the details. The link stays the same.">
    <x-ui.page-band
        eyebrow="HOST"
        title="Edit game"
        subtitle="Change the details. The link stays the same."
        photo="basketball.webp"
        sticker="SAME|LINK"
        short
    />

    <div class="page-wrap">
        @include('events.partials.form', ['event' => $event])
    </div>
</x-app-layout>
