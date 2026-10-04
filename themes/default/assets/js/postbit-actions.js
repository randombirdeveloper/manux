import { PostbitReactions } from './postbit/PostbitReactions.js';
import { PostbitQuoteHandler } from './postbit/PostbitQuoteHandler.js';
import { PostbitShareHandler } from './postbit/PostbitShareHandler.js';

(() => {
  PostbitReactions.init();
  PostbitQuoteHandler.init();
  PostbitShareHandler.init();
})();
