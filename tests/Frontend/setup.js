import { beforeEach } from 'vitest';
import { setupAppConfig } from './routes.js';

if (typeof window !== 'undefined') {
  setupAppConfig(window);
}

beforeEach(() => {
  if (typeof window !== 'undefined') {
    setupAppConfig(window);
  }
});
