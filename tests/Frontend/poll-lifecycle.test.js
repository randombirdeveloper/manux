import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('Poll Frontend Lifecycle', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
        };
        if (!window.PollPlugin) {
            const scriptPath = path.resolve(__dirname, '../../themes/default/assets/js/poll.js');
            const code = fs.readFileSync(scriptPath, 'utf8');
            new Function(code)();
        }
    });

    it('enforces option limits between 2 and 10 and supports add and remove', () => {
        document.body.innerHTML = `
            <div class="poll-composer" data-poll-composer>
                <input type="checkbox" id="togglePollComposer" data-poll-composer-toggle />
                <div id="pollComposerFields" class="hidden" data-poll-composer-fields>
                    <div class="poll-options-list" data-poll-options-list>
                        <div class="poll-option-row" data-option-row>
                            <input type="text" name="poll_options[]" value="Opt 1" data-poll-option-input />
                            <button type="button" data-action="remove">Remove</button>
                            <button type="button" data-action="move-up">Up</button>
                            <button type="button" data-action="move-down">Down</button>
                        </div>
                        <div class="poll-option-row" data-option-row>
                            <input type="text" name="poll_options[]" value="Opt 2" data-poll-option-input />
                            <button type="button" data-action="remove">Remove</button>
                            <button type="button" data-action="move-up">Up</button>
                            <button type="button" data-action="move-down">Down</button>
                        </div>
                    </div>
                    <button type="button" data-action="add-option">Add Option</button>
                </div>
            </div>
        `;

        window.PollPlugin.initComposer();

        const container = document.querySelector('[data-poll-options-list]');
        const addBtn = document.querySelector('[data-action="add-option"]');

        expect(container.querySelectorAll('[data-option-row]').length).toBe(2);

        const initialRemoveBtn = container.querySelector('[data-action="remove"]');
        expect(initialRemoveBtn.hasAttribute('disabled')).toBe(true);

        addBtn.click();
        expect(container.querySelectorAll('[data-option-row]').length).toBe(3);

        const newRemoveBtn = container.querySelector('[data-action="remove"]');
        expect(newRemoveBtn.hasAttribute('disabled')).toBe(false);

        for (let i = 0; i < 7; i++) {
            addBtn.click();
        }
        expect(container.querySelectorAll('[data-option-row]').length).toBe(10);
        expect(addBtn.classList.contains('hidden')).toBe(true);

        addBtn.click();
        expect(container.querySelectorAll('[data-option-row]').length).toBe(10);
    });

    it('reorders options when move-up and move-down are clicked', () => {
        document.body.innerHTML = `
            <div class="poll-composer" data-poll-composer>
                <div data-poll-composer-fields>
                    <div class="poll-options-list" data-poll-options-list>
                        <div class="poll-option-row" data-option-row>
                            <input type="text" name="poll_options[]" value="First" data-poll-option-input />
                            <button type="button" data-action="move-up">Up</button>
                            <button type="button" data-action="move-down">Down</button>
                        </div>
                        <div class="poll-option-row" data-option-row>
                            <input type="text" name="poll_options[]" value="Second" data-poll-option-input />
                            <button type="button" data-action="move-up">Up</button>
                            <button type="button" data-action="move-down">Down</button>
                        </div>
                    </div>
                    <button type="button" data-action="add-option">Add</button>
                </div>
            </div>
        `;

        window.PollPlugin.initComposer();

        const rows = document.querySelectorAll('[data-option-row]');
        const downBtn = rows[0].querySelector('[data-action="move-down"]');
        downBtn.click();

        const updatedRows = document.querySelectorAll('[data-option-row]');
        expect(updatedRows[0].querySelector('input').value).toBe('Second');
        expect(updatedRows[1].querySelector('input').value).toBe('First');
    });

    it('toggles composer panel visibility on checkbox change', () => {
        document.body.innerHTML = `
            <div class="poll-composer" data-poll-composer>
                <input type="checkbox" id="togglePollComposer" data-poll-composer-toggle />
                <div id="pollComposerFields" class="hidden" data-poll-composer-fields>
                    <input type="checkbox" data-poll-multi-toggle />
                    <div class="hidden" data-poll-max-choices-wrap></div>
                </div>
            </div>
        `;

        window.PollPlugin.initComposer();

        const toggle = document.querySelector('[data-poll-composer-toggle]');
        const fields = document.querySelector('[data-poll-composer-fields]');

        expect(fields.classList.contains('hidden')).toBe(true);
        toggle.checked = true;
        toggle.dispatchEvent(new Event('change'));
        expect(fields.classList.contains('hidden')).toBe(false);

        toggle.checked = false;
        toggle.dispatchEvent(new Event('change'));
        expect(fields.classList.contains('hidden')).toBe(true);
    });

    it('submits vote and updates results display', async () => {
        document.body.innerHTML = `
            <div class="poll-card" data-poll-card data-poll-id="4" data-thread-id="10" data-is-multiple="0" data-max-choices="1">
                <form data-poll-vote-form>
                    <label>
                        <input type="radio" name="poll_option" value="101" data-poll-option-choice checked />
                        Option A
                    </label>
                    <button type="submit" data-action="submit-vote">Vote</button>
                </form>
                <div class="poll-results-view hidden" data-poll-results-view>
                    <div class="poll-result-row">
                        <span class="font-mono"></span>
                        <div data-result-bar="101" style="width: 0%"></div>
                    </div>
                </div>
                <span data-poll-total-votes>Total 0 votes</span>
            </div>
        `;

        const fetchMock = vi.fn()
            .mockResolvedValueOnce({
                ok: true,
                json: async () => ({ success: true, message: 'Vote recorded' }),
            })
            .mockResolvedValueOnce({
                ok: true,
                json: async () => ({
                    success: true,
                    data: {
                        poll: { id: 4, total_votes: 1 },
                        options: [{ id: 101, option_text: 'Option A', votes_count: 1, percentage: 100 }],
                    },
                }),
            });

        vi.stubGlobal('fetch', fetchMock);

        window.PollPlugin.initCards();

        const form = document.querySelector('[data-poll-vote-form]');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        await vi.waitFor(() => {
            expect(fetchMock).toHaveBeenCalledWith(
                '/api/v1/polls/4/vote',
                expect.objectContaining({ method: 'POST' })
            );
        });

        await vi.waitFor(() => {
            const resultsView = document.querySelector('[data-poll-results-view]');
            expect(resultsView.classList.contains('hidden')).toBe(false);
            const bar = document.querySelector('[data-result-bar="101"]');
            expect(bar.style.width).toBe('100%');
            const totalText = document.querySelector('[data-poll-total-votes]');
            expect(totalText.textContent).toContain('Total 1 votes');
        });
    });
});
