<span class="award is-mini" title="{{ $index + 1 }}">
    <span class="award-spin">
        <span @class([
            'award-tile',
            'is-gold' => $index === 0,
            'is-silver' => $index === 1,
            'is-bronze' => $index === 2,
            'is-rank' => $index > 2,
        ])>
            <span class="award-num">{{ $index + 1 }}</span>
        </span>
    </span>
</span>
