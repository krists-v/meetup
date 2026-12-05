<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class VenueCardsTest extends TestCase
{
    public function test_card_row_keeps_the_sixteen_nearest_and_puts_a_clicked_pin_first(): void
    {
        $root = dirname(__DIR__, 2);
        $code = <<<'JS'
import { nearestCards } from './resources/js/venue-cards.js';

const venues = Array.from({ length: 20 }, (_, index) => ({
    id: index + 1,
    lat: 56.95,
    lng: 24.1 + (index * 0.01),
}));
venues.push({ id: 50, lat: 57.4, lng: 24.1 });

const bounds = { south: 56.9, north: 57.0, west: 24.05, east: 24.4 };
const origin = { lat: 56.95, lng: 24.1 };
const ids = (cards) => cards.map((venue) => venue.id).join(',');

const nearest = nearestCards(venues, origin, bounds, null);
if (nearest.length !== 16 || ids(nearest) !== '1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16') {
    throw new Error('nearest ' + ids(nearest));
}

const clicked = nearestCards(venues, origin, bounds, 20);
if (clicked.length !== 16 || clicked[0].id !== 20 || clicked.some((venue) => venue.id === 16) || clicked.some((venue) => venue.id === 50)) {
    throw new Error('clicked ' + ids(clicked));
}

const outside = nearestCards(venues, origin, bounds, 50);
if (outside.length !== 16 || outside[0].id !== 50 || outside.filter((venue) => venue.id === 50).length !== 1) {
    throw new Error('outside ' + ids(outside));
}

const fromUser = nearestCards(venues, { lat: 56.95, lng: 24.29 }, bounds, null);
if (fromUser.length !== 16 || fromUser[0].id !== 20 || fromUser.some((venue) => venue.id === 1) || fromUser.some((venue) => venue.id === 50)) {
    throw new Error('user ' + ids(fromUser));
}

console.log('ok');
JS;

        $process = proc_open(
            ['node', '--input-type=module', '-e', $code],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root,
        );

        $this->assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $this->assertSame(0, proc_close($process), trim($error."\n".$output));
        $this->assertStringContainsString('ok', (string) $output);
    }

    public function test_distance_hides_when_the_user_is_far_from_riga(): void
    {
        $root = dirname(__DIR__, 2);
        $code = <<<'JS'
import { farFromRiga } from './resources/js/venue-cards.js';

if (farFromRiga(null) || farFromRiga({ lat: 56.9496, lng: 24.1052 })) {
    throw new Error('riga');
}

if (farFromRiga({ lat: 57.75, lng: 24.1052 })) {
    throw new Error('near');
}

if (! farFromRiga({ lat: 57.95, lng: 24.1052 })) {
    throw new Error('far');
}

console.log('ok');
JS;

        $process = proc_open(
            ['node', '--input-type=module', '-e', $code],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root,
        );

        $this->assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $this->assertSame(0, proc_close($process), trim($error."\n".$output));
        $this->assertStringContainsString('ok', (string) $output);
    }

    public function test_focus_zooms_in_only_when_the_map_is_below_twelve(): void
    {
        $root = dirname(__DIR__, 2);
        $code = <<<'JS'
import { nextFocusZoom } from './resources/js/venue-cards.js';

if (nextFocusZoom(11) !== 13 || nextFocusZoom(12) !== 12 || nextFocusZoom(16) !== 16) {
    throw new Error('zoom');
}

console.log('ok');
JS;

        $process = proc_open(
            ['node', '--input-type=module', '-e', $code],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root,
        );

        $this->assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $this->assertSame(0, proc_close($process), trim($error."\n".$output));
        $this->assertStringContainsString('ok', (string) $output);
    }
}
