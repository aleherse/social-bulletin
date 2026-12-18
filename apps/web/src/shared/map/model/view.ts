/**
 * Spans latitudes 31.8 to 55.7 in the 384 px map, keeping both spec points
 * (Huelin, Madrid) clear of Leaflet's controls; `e2e/support/map.ts`
 * turns a point into a click from these values.
 */
export const INITIAL_VIEW = { center: { lat: 45, lon: -4 }, zoom: 4 } as const;

/** OpenStreetMap's public raster tiles; their usage policy requires the attribution. */
// [impl->req~map-uses-openstreetmap-tiles-with-credit~1]
export const TILES_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
