<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin\Components;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\View\Components\AbstractComponent;

final class ThreadPollModalComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-poll-modal';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'window-restore';
    }

    public function getDefaultProps(): array
    {
        return [
            'thread' => null,
            'thread_id' => 0,
        ];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $props['thread'] ?? ($slots['thread'] ?? null);
        if ($thread === null) {
            return '';
        }

        $threadId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        $threadUserId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $userId = current_user_id() ?? 0;

        if ($userId <= 0 || $threadId <= 0) {
            return '';
        }

        $isOwner = ($userId === $threadUserId);
        $isAdminOrMod = false;

        if (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class)) {
            $auth = app(PrincipalAuthorizationInterface::class);
            $isAdminOrMod = $auth->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE) || $auth->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY);
        }

        if (!$isOwner && !$isAdminOrMod) {
            return '';
        }

        $createTitle = sanitize((string)__('polls.create_poll_title'));
        $editTitle = sanitize((string)__('polls.edit_poll_title'));
        $qLabel = sanitize((string)__('polls.question_label'));
        $qPlaceholder = sanitize((string)__('polls.question_placeholder'));
        $optLabel = sanitize((string)__('polls.options_label'));
        $opt1Placeholder = sanitize((string)__('polls.option_placeholder', ['number' => 1]));
        $opt2Placeholder = sanitize((string)__('polls.option_placeholder', ['number' => 2]));
        $addOptText = sanitize((string)__('polls.add_option'));
        $advTitle = sanitize((string)__('polls.advanced_settings'));
        $isMultiLabel = sanitize((string)__('polls.is_multiple_choice'));
        $maxChoicesLabel = sanitize((string)__('polls.max_choices_label'));
        $isAnonLabel = sanitize((string)__('polls.is_anonymous_label'));
        $visLabel = sanitize((string)__('polls.results_visibility_label'));
        $visAlways = sanitize((string)__('polls.visibility_always'));
        $visAfterVote = sanitize((string)__('polls.visibility_after_vote'));
        $visAfterEnd = sanitize((string)__('polls.visibility_after_end'));
        $revoteLabel = sanitize((string)__('polls.allow_revote_label'));
        $expiryLabel = sanitize((string)__('polls.expires_at_label'));
        $cancelText = sanitize((string)__('polls.cancel'));
        $saveText = sanitize((string)__('polls.save_poll'));
        $discardTitle = sanitize((string)__('polls.discard_changes_title'));
        $discardConfirm = sanitize((string)__('polls.discard_changes_confirm'));
        $removeLabel = sanitize((string)__('polls.remove_option'));
        $moveUpLabel = sanitize((string)__('polls.move_up'));
        $moveDownLabel = sanitize((string)__('polls.move_down'));

        return "
        <div id='pollManageModal' class='poll-modal fixed inset-0 z-50 flex items-center justify-center hidden' role='dialog' aria-modal='true' aria-labelledby='pollModalTitle' data-poll-modal data-thread-id='{$threadId}' data-discard-title='{$discardTitle}' data-discard-text='{$discardConfirm}'>
            <div class='poll-modal__backdrop fixed inset-0 bg-black/60 backdrop-blur-sm' data-action='close-modal' aria-hidden='true'></div>
            <div class='poll-modal__dialog relative z-10 w-full max-w-lg mx-4 bg-surface-elevated border border-white/10 rounded-2xl p-6 shadow-2xl max-h-[90vh] flex flex-col'>
                <div class='flex items-center justify-between pb-3 border-b border-subtle mb-4'>
                    <div class='flex items-center gap-2'>
                        <i class='fa-solid fa-chart-simple text-primary' aria-hidden='true'></i>
                        <h3 id='pollModalTitle' class='text-base font-bold text-main m-0' data-poll-modal-title>{$createTitle}</h3>
                    </div>
                    <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='close-modal' aria-label='{$cancelText}'>
                        <i class='fa-solid fa-xmark text-sm'></i>
                    </button>
                </div>

                <form id='pollManageForm' class='space-y-4 overflow-y-auto flex-1 pr-1' data-poll-manage-form>
                    <input type='hidden' name='poll_id' value='' data-poll-modal-id />
                    <div>
                        <label for='pollModalQuestion' class='block text-xs font-semibold text-muted mb-1'>
                            {$qLabel} <span class='text-rose-500'>*</span>
                        </label>
                        <input type='text' id='pollModalQuestion' name='question' required maxlength='255' placeholder='{$qPlaceholder}' class='form-input w-full text-sm' data-poll-modal-question />
                    </div>

                    <fieldset class='m-0 p-0 border-0'>
                        <legend class='block text-xs font-semibold text-muted mb-1.5'>
                            {$optLabel} <span class='text-rose-500'>*</span>
                        </legend>
                        <div class='poll-modal-options-list space-y-2' data-poll-modal-options-list>
                            <div class='poll-option-row flex items-center gap-2' data-option-row>
                                <span class='poll-option-handle text-muted cursor-grab text-xs' aria-hidden='true'><i class='fa-solid fa-grip-vertical'></i></span>
                                <input type='text' name='options[]' required maxlength='120' placeholder='{$opt1Placeholder}' class='form-input flex-1 text-sm' data-poll-modal-option-input />
                                <div class='flex items-center gap-1'>
                                    <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-up' aria-label='{$moveUpLabel}' title='{$moveUpLabel}'>
                                        <i class='fa-solid fa-chevron-up text-xs'></i>
                                    </button>
                                    <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-down' aria-label='{$moveDownLabel}' title='{$moveDownLabel}'>
                                        <i class='fa-solid fa-chevron-down text-xs'></i>
                                    </button>
                                    <button type='button' class='btn btn--ghost btn--xs p-1 text-rose-400 hover:text-rose-500' data-action='remove' aria-label='{$removeLabel}' title='{$removeLabel}'>
                                        <i class='fa-solid fa-xmark text-xs'></i>
                                    </button>
                                </div>
                            </div>
                            <div class='poll-option-row flex items-center gap-2' data-option-row>
                                <span class='poll-option-handle text-muted cursor-grab text-xs' aria-hidden='true'><i class='fa-solid fa-grip-vertical'></i></span>
                                <input type='text' name='options[]' required maxlength='120' placeholder='{$opt2Placeholder}' class='form-input flex-1 text-sm' data-poll-modal-option-input />
                                <div class='flex items-center gap-1'>
                                    <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-up' aria-label='{$moveUpLabel}' title='{$moveUpLabel}'>
                                        <i class='fa-solid fa-chevron-up text-xs'></i>
                                    </button>
                                    <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-down' aria-label='{$moveDownLabel}' title='{$moveDownLabel}'>
                                        <i class='fa-solid fa-chevron-down text-xs'></i>
                                    </button>
                                    <button type='button' class='btn btn--ghost btn--xs p-1 text-rose-400 hover:text-rose-500' data-action='remove' aria-label='{$removeLabel}' title='{$removeLabel}'>
                                        <i class='fa-solid fa-xmark text-xs'></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class='mt-2'>
                            <button type='button' class='btn btn--outline btn--xs text-xs py-1 px-2.5' data-action='add-option'>
                                <i class='fa-solid fa-plus text-[10px] mr-1'></i>{$addOptText}
                            </button>
                        </div>
                    </fieldset>

                    <details class='poll-modal-advanced group pt-1'>
                        <summary class='text-xs font-semibold text-muted hover:text-main cursor-pointer select-none flex items-center gap-1.5'>
                            <i class='fa-solid fa-gear text-xs transition-transform group-open:rotate-45'></i>
                            <span>{$advTitle}</span>
                        </summary>
                        <div class='mt-3 pl-3 border-l-2 border-primary/30 space-y-3 pt-1'>
                            <div class='flex items-center gap-4 flex-wrap'>
                                <label class='flex items-center gap-2 text-xs text-main cursor-pointer select-none'>
                                    <input type='checkbox' id='pollModalIsMultiple' name='is_multiple_choice' value='1' class='form-checkbox h-4 w-4 text-primary rounded' data-poll-modal-multi-toggle />
                                    <span>{$isMultiLabel}</span>
                                </label>
                                <div class='flex items-center gap-1.5 hidden' data-poll-modal-max-choices-wrap>
                                    <label for='pollModalMaxChoices' class='text-xs text-muted whitespace-nowrap'>{$maxChoicesLabel}:</label>
                                    <input type='number' id='pollModalMaxChoices' name='max_choices' min='1' max='10' value='1' class='form-input text-xs py-1 px-2 w-16 text-center' data-poll-modal-max-choices />
                                </div>
                            </div>

                            <div>
                                <label class='flex items-center gap-2 text-xs text-main cursor-pointer select-none'>
                                    <input type='checkbox' id='pollModalIsAnonymous' name='is_anonymous' value='1' class='form-checkbox h-4 w-4 text-primary rounded' data-poll-modal-anon />
                                    <span>{$isAnonLabel}</span>
                                </label>
                            </div>

                            <div>
                                <label class='flex items-center gap-2 text-xs text-main cursor-pointer select-none'>
                                    <input type='checkbox' id='pollModalAllowRevote' name='allow_revote' value='1' class='form-checkbox h-4 w-4 text-primary rounded' data-poll-modal-revote />
                                    <span>{$revoteLabel}</span>
                                </label>
                            </div>

                            <div class='grid grid-cols-1 sm:grid-cols-2 gap-3'>
                                <div>
                                    <label for='pollModalResultsVisibility' class='text-xs text-muted block mb-1 font-semibold'>{$visLabel}</label>
                                    <select id='pollModalResultsVisibility' name='results_visibility' class='form-select text-xs w-full' data-poll-modal-visibility>
                                        <option value='always'>{$visAlways}</option>
                                        <option value='after_vote'>{$visAfterVote}</option>
                                        <option value='after_end'>{$visAfterEnd}</option>
                                    </select>
                                </div>
                                <div>
                                    <label for='pollModalExpiresAt' class='text-xs text-muted block mb-1 font-semibold'>{$expiryLabel}</label>
                                    <input type='datetime-local' id='pollModalExpiresAt' name='expires_at' class='form-input text-xs w-full' data-poll-modal-expires />
                                </div>
                            </div>
                        </div>
                    </details>

                    <div class='flex items-center justify-end gap-2 pt-4 border-t border-subtle'>
                        <button type='button' class='btn btn--outline btn--sm' data-action='close-modal'>{$cancelText}</button>
                        <button type='submit' class='btn btn--primary btn--sm' data-action='submit-poll-modal'>{$saveText}</button>
                    </div>
                </form>
            </div>
        </div>
        ";
    }
}
