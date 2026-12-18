import { render } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { MovementDescription } from './movement-description.tsx';

describe('MovementDescription', () => {
  // [utest->req~description-renders-without-html~1]
  it('renders raw HTML in the markdown as nothing, so no script or markup gets in', () => {
    const { container } = render(
      <MovementDescription
        markdown={
          '## Why\n\n<script>alert(1)</script>\n\n<img src="x" onerror="alert(1)">\n\nBecause *it* matters.'
        }
      />,
    );

    expect(container.querySelector('script, img')).toBeNull();
    expect(container.querySelector('h2')?.textContent).toBe('Why');
    expect(container.querySelector('em')?.textContent).toBe('it');
  });
});
