import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { TILES_URL } from '../model/view.ts';

import { LocationMap } from './location-map.tsx';

describe('LocationMap', () => {
  // [utest->req~map-uses-openstreetmap-tiles-with-credit~1]
  it("draws OpenStreetMap's public tiles and credits OpenStreetMap", () => {
    const { container } = render(
      <LocationMap label="Map" markerLabel="Pinned point" point={null} onPick={() => undefined} />,
    );

    expect(new URL(TILES_URL.replace(/\{[a-z]\}/g, '0')).host).toBe('tile.openstreetmap.org');
    expect(screen.getByRole('link', { name: 'OpenStreetMap' })).toHaveAttribute(
      'href',
      'https://www.openstreetmap.org/copyright',
    );
    expect(container.querySelector('.leaflet-container')).not.toBeNull();
  });
});
