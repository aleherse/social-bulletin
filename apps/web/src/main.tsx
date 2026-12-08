import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';

import './index.css';
import { AppProviders } from './app/providers/index.tsx';
import { AppRouter } from './app/router.tsx';
import { wakeApi } from './shared/api/index.ts';

wakeApi();

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <AppProviders>
      <AppRouter />
    </AppProviders>
  </StrictMode>,
);
