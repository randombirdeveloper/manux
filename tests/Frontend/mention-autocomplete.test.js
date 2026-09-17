import { describe, it, expect, beforeEach, vi } from 'vitest';
import { MentionAutocomplete } from '../../themes/default/assets/js/mention-autocomplete.js';

describe('mention autocomplete component', () => {
    let textarea;
    let autocomplete;

    beforeEach(() => {
        document.body.innerHTML = `
            <div class="posts">
                <span class="post-author-name">john_doe</span>
                <span class="post-author-name">jane_smith</span>
                <span class="post-author-name">alex_dev</span>
            </div>
            <textarea id="thread-reply-textarea"></textarea>
        `;

        textarea = document.getElementById('thread-reply-textarea');
        autocomplete = new MentionAutocomplete(textarea, { minChars: 1 });
    });

    it('creates hidden dropdown element upon initialization', () => {
        const dropdown = document.querySelector('.mention-dropdown');
        expect(dropdown).not.toBeNull();
        expect(dropdown.classList.contains('hidden')).toBe(true);
    });

    it('extracts unique local author names from the document', () => {
        const users = autocomplete.extractLocalUsers();
        expect(users).toContain('john_doe');
        expect(users).toContain('jane_smith');
        expect(users).toContain('alex_dev');
    });

    it('detects mention query when text before cursor ends with @username', () => {
        textarea.value = 'Hello @jo';
        textarea.selectionStart = 9;
        textarea.selectionEnd = 9;

        const match = autocomplete.getMentionMatch();
        expect(match).not.toBeNull();
        expect(match.query).toBe('jo');
        expect(match.startIndex).toBe(6);
    });

    it('returns null when there is no active mention query', () => {
        textarea.value = 'Hello world ';
        textarea.selectionStart = 12;
        textarea.selectionEnd = 12;

        const match = autocomplete.getMentionMatch();
        expect(match).toBeNull();
    });

    it('shows dropdown and populates matching local candidates on input', async () => {
        textarea.value = 'Hi @ja';
        textarea.selectionStart = 6;
        textarea.selectionEnd = 6;

        await autocomplete.handleInput();

        const dropdown = document.querySelector('.mention-dropdown');
        expect(dropdown.classList.contains('hidden')).toBe(false);
        expect(autocomplete.candidates).toContain('jane_smith');

        const items = dropdown.querySelectorAll('.mention-item');
        expect(items.length).toBe(1);
        expect(items[0].dataset.username).toBe('jane_smith');
    });

    it('inserts selected mention and closes dropdown', () => {
        textarea.value = 'Message for @jo';
        textarea.selectionStart = 15;
        textarea.selectionEnd = 15;
        autocomplete.mentionMatch = autocomplete.getMentionMatch();

        autocomplete.insertMention('john_doe');

        expect(textarea.value).toBe('Message for @john_doe ');
        const dropdown = document.querySelector('.mention-dropdown');
        expect(dropdown.classList.contains('hidden')).toBe(true);
    });

    it('handles keyboard navigation with arrow keys and Enter', async () => {
        textarea.value = 'Hey @j';
        textarea.selectionStart = 6;
        textarea.selectionEnd = 6;

        await autocomplete.handleInput();
        expect(autocomplete.candidates.length).toBe(2);

        expect(autocomplete.selectedIndex).toBe(0);

        const downEvent = new KeyboardEvent('keydown', { key: 'ArrowDown' });
        autocomplete.handleKeyDown(downEvent);
        expect(autocomplete.selectedIndex).toBe(1);

        const upEvent = new KeyboardEvent('keydown', { key: 'ArrowUp' });
        autocomplete.handleKeyDown(upEvent);
        expect(autocomplete.selectedIndex).toBe(0);

        const enterEvent = new KeyboardEvent('keydown', { key: 'Enter' });
        autocomplete.handleKeyDown(enterEvent);
        expect(textarea.value).toContain('@john_doe ');
    });

    it('hides dropdown when Escape key is pressed', async () => {
        textarea.value = 'Hey @al';
        textarea.selectionStart = 7;
        textarea.selectionEnd = 7;

        await autocomplete.handleInput();
        const dropdown = document.querySelector('.mention-dropdown');
        expect(dropdown.classList.contains('hidden')).toBe(false);

        const escEvent = new KeyboardEvent('keydown', { key: 'Escape' });
        autocomplete.handleKeyDown(escEvent);
        expect(dropdown.classList.contains('hidden')).toBe(true);
    });
});
