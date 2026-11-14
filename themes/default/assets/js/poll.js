import { PollComposer } from './poll/PollComposer.js';
import { PollModal } from './poll/PollModal.js';
import { PollCardView } from './poll/PollCardView.js';

export const PollPlugin = {
  initComposer: () => PollComposer.init(),
  initModal: () => PollModal.init(),
  initCards: () => PollCardView.init(),
};

if (typeof window !== 'undefined') {
  window.PollPlugin = PollPlugin;

  if (!window.__pollPluginInitialized) {
    window.__pollPluginInitialized = true;
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => {
        PollComposer.init();
        PollModal.init();
        PollCardView.init();
      });
    } else {
      PollComposer.init();
      PollModal.init();
      PollCardView.init();
    }
    document.addEventListener('app:pageReady', () => {
      PollComposer.init();
      PollModal.init();
      PollCardView.init();
    });
    document.addEventListener('htmx:after:swap', () => {
      PollComposer.init();
      PollModal.init();
      PollCardView.init();
    });
  }
}
