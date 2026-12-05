export const VENUE_CARD_LIMIT = 16;

export const RIGA = { lat: 56.9496, lng: 24.1052 };

/**
 * @param {{ lat: number, lng: number }|null} point
 */
export function farFromRiga(point, limitKm = 100) {
    if (! point || ! Number.isFinite(Number(point.lat)) || ! Number.isFinite(Number(point.lng))) {
        return false;
    }

    return kmBetween(point, RIGA) > limitKm;
}

/**
 * Zoom in to 13 only when the map is below 12. Otherwise keep the current level.
 *
 * @param {number} current
 */
export function nextFocusZoom(current) {
    const zoom = Number(current);

    if (! Number.isFinite(zoom) || zoom < 12) {
        return 13;
    }

    return zoom;
}

/**
 * @param {{ lat: number, lng: number }} from
 * @param {{ lat: number, lng: number }} to
 */
export function kmBetween(from, to) {
    const radius = 6371;
    const dLat = (Number(to.lat) - Number(from.lat)) * Math.PI / 180;
    const dLng = (Number(to.lng) - Number(from.lng)) * Math.PI / 180;
    const lat1 = Number(from.lat) * Math.PI / 180;
    const lat2 = Number(to.lat) * Math.PI / 180;
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;

    return radius * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

/**
 * The nearest matching venues inside the map view, capped at 16.
 * A selected venue that missed the cut is placed first.
 *
 * @param {Array<{ id: number|string, lat: number, lng: number }>} venues
 * @param {{ lat: number, lng: number }|null} origin
 * @param {{ north: number, east: number, south: number, west: number }|null} bounds
 * @param {number|string|null} selectedId
 * @param {number} limit
 */
export function nearestCards(venues, origin, bounds, selectedId, limit = VENUE_CARD_LIMIT) {
    const list = Array.isArray(venues) ? venues : [];
    const from = origin && Number.isFinite(Number(origin.lat)) && Number.isFinite(Number(origin.lng))
        ? origin
        : null;

    const ranked = list
        .filter((venue) => inView(venue, bounds))
        .sort((a, b) => {
            if (! from) {
                return Number(a.id) - Number(b.id);
            }

            const delta = kmBetween(from, a) - kmBetween(from, b);

            if (delta !== 0) {
                return delta;
            }

            return Number(a.id) - Number(b.id);
        })
        .slice(0, limit);

    const selected = list.find((venue) => String(venue.id) === String(selectedId ?? ''));

    if (! selected || ranked.some((venue) => String(venue.id) === String(selected.id))) {
        return ranked;
    }

    return [selected, ...ranked.filter((venue) => String(venue.id) !== String(selected.id))].slice(0, limit);
}

/**
 * @param {{ lat: number, lng: number }} venue
 * @param {{ north: number, east: number, south: number, west: number }|null} bounds
 */
function inView(venue, bounds) {
    const lat = Number(venue.lat);
    const lng = Number(venue.lng);

    if (! Number.isFinite(lat) || ! Number.isFinite(lng)) {
        return false;
    }

    if (! bounds) {
        return true;
    }

    return lat >= Number(bounds.south)
        && lat <= Number(bounds.north)
        && lng >= Number(bounds.west)
        && lng <= Number(bounds.east);
}
