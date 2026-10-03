<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin\Components;

use App\View\Components\AbstractComponent;

final class ThreadPollComposerComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-poll-composer';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'chart-simple';
    }

    public function getDefaultProps(): array
    {
        return [
            'is_edit' => false,
            'thread' => null,
        ];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        if (!empty($p['is_edit'])) {
            return '';
        }

        $toggleTitle = sanitize((string)__('polls.composer_toggle_title'));
        $toggleDesc = sanitize((string)__('polls.composer_toggle_desc'));
        $optionalBadge = sanitize((string)__('polls.optional_badge'));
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
        $removeLabel = sanitize((string)__('polls.remove_option'));
        $moveUpLabel = sanitize((string)__('polls.move_up'));
        $moveDownLabel = sanitize((string)__('polls.move_down'));

        return "
        <div class='poll-composer' data-poll-composer>
            <div class='poll-composer__header'>
                <label class='poll-composer__header-lead' for='togglePollComposer'>
                    <div class='poll-composer__icon-badge' aria-hidden='true'>
                        <i class='fa-solid fa-chart-simple'></i>
                    </div>
                    <div class='poll-composer__header-info'>
                        <div class='poll-composer__title-row'>
                            <span class='poll-composer__title'>{$toggleTitle}</span>
                            <span class='poll-composer__badge-optional'>{$optionalBadge}</span>
                        </div>
                        <p class='poll-composer__subtitle'>{$toggleDesc}</p>
                    </div>
                </label>
                <div class='poll-composer__toggle-wrap'>
                    <label class='poll-composer__switch' for='togglePollComposer' title='{$toggleTitle}'>
                        <input type='checkbox' id='togglePollComposer' name='attach_poll' value='1' class='poll-composer__switch-input' aria-expanded='false' aria-controls='pollComposerFields' data-poll-composer-toggle />
                        <span class='poll-composer__switch-track' aria-hidden='true'>
                            <span class='poll-composer__switch-thumb'></span>
                        </span>
                    </label>
                </div>
            </div>

            <div id='pollComposerFields' class='poll-composer__body hidden' data-poll-composer-fields>
                <div class='poll-composer__field'>
                    <label for='pollQuestionInput' class='poll-composer__label'>
                        <i class='fa-solid fa-circle-question poll-composer__label-icon' aria-hidden='true'></i>
                        <span>{$qLabel}</span>
                        <span class='poll-composer__required'>*</span>
                    </label>
                    <input type='text' id='pollQuestionInput' name='poll_question' maxlength='255' placeholder='{$qPlaceholder}' class='form-input poll-composer__input' data-poll-question />
                </div>

                <div class='poll-composer__field'>
                    <div class='poll-composer__field-header'>
                        <label class='poll-composer__label'>
                            <i class='fa-solid fa-list-ul poll-composer__label-icon' aria-hidden='true'></i>
                            <span>{$optLabel}</span>
                            <span class='poll-composer__required'>*</span>
                        </label>
                        <span class='poll-composer__counter' data-poll-counter>2 / 10</span>
                    </div>

                    <div class='poll-options-list' data-poll-options-list>
                        <div class='poll-option-row' data-option-row>
                            <span class='poll-option-handle' aria-hidden='true'>
                                <i class='fa-solid fa-grip-vertical'></i>
                            </span>
                            <span class='poll-option-badge' data-poll-row-index>1</span>
                            <input type='text' name='poll_options[]' maxlength='120' placeholder='{$opt1Placeholder}' class='form-input poll-composer__input poll-option-input' data-poll-option-input />
                            <div class='poll-option-actions'>
                                <button type='button' class='poll-option-btn' data-action='move-up' aria-label='{$moveUpLabel}' title='{$moveUpLabel}'>
                                    <i class='fa-solid fa-chevron-up'></i>
                                </button>
                                <button type='button' class='poll-option-btn' data-action='move-down' aria-label='{$moveDownLabel}' title='{$moveDownLabel}'>
                                    <i class='fa-solid fa-chevron-down'></i>
                                </button>
                                <button type='button' class='poll-option-btn poll-option-btn--delete' data-action='remove' aria-label='{$removeLabel}' title='{$removeLabel}'>
                                    <i class='fa-solid fa-trash-can'></i>
                                </button>
                            </div>
                        </div>

                        <div class='poll-option-row' data-option-row>
                            <span class='poll-option-handle' aria-hidden='true'>
                                <i class='fa-solid fa-grip-vertical'></i>
                            </span>
                            <span class='poll-option-badge' data-poll-row-index>2</span>
                            <input type='text' name='poll_options[]' maxlength='120' placeholder='{$opt2Placeholder}' class='form-input poll-composer__input poll-option-input' data-poll-option-input />
                            <div class='poll-option-actions'>
                                <button type='button' class='poll-option-btn' data-action='move-up' aria-label='{$moveUpLabel}' title='{$moveUpLabel}'>
                                    <i class='fa-solid fa-chevron-up'></i>
                                </button>
                                <button type='button' class='poll-option-btn' data-action='move-down' aria-label='{$moveDownLabel}' title='{$moveDownLabel}'>
                                    <i class='fa-solid fa-chevron-down'></i>
                                </button>
                                <button type='button' class='poll-option-btn poll-option-btn--delete' data-action='remove' aria-label='{$removeLabel}' title='{$removeLabel}'>
                                    <i class='fa-solid fa-trash-can'></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class='poll-composer__add-wrap'>
                        <button type='button' class='poll-composer__add-btn' data-action='add-option'>
                            <i class='fa-solid fa-plus' aria-hidden='true'></i>
                            <span>{$addOptText}</span>
                        </button>
                    </div>
                </div>

                <details class='poll-advanced'>
                    <summary class='poll-advanced__summary'>
                        <span class='poll-advanced__summary-label'>
                            <i class='fa-solid fa-sliders' aria-hidden='true'></i>
                            <span>{$advTitle}</span>
                        </span>
                        <i class='fa-solid fa-chevron-down poll-advanced__chevron' aria-hidden='true'></i>
                    </summary>
                    <div class='poll-advanced__body'>
                        <div class='poll-advanced__toggles'>
                            <label class='thread-composer__checkbox-label poll-composer__pill'>
                                <input type='checkbox' id='pollIsMultiple' name='poll_is_multiple_choice' value='1' class='form-checkbox thread-composer__checkbox' data-poll-multi-toggle />
                                <span class='thread-composer__option-icon' aria-hidden='true'>
                                    <i class='fa-solid fa-list-check'></i>
                                </span>
                                <span class='thread-composer__option-text'>{$isMultiLabel}</span>
                            </label>

                            <div class='poll-max-choices-wrap hidden' data-poll-max-choices-wrap>
                                <label for='pollMaxChoices' class='poll-max-choices-label'>{$maxChoicesLabel}:</label>
                                <input type='number' id='pollMaxChoices' name='poll_max_choices' min='1' max='10' value='1' class='form-input poll-max-choices-input' data-poll-max-choices />
                            </div>

                            <label class='thread-composer__checkbox-label poll-composer__pill'>
                                <input type='checkbox' id='pollIsAnonymous' name='poll_is_anonymous' value='1' class='form-checkbox thread-composer__checkbox' data-poll-anon />
                                <span class='thread-composer__option-icon' aria-hidden='true'>
                                    <i class='fa-solid fa-user-secret'></i>
                                </span>
                                <span class='thread-composer__option-text'>{$isAnonLabel}</span>
                            </label>

                            <label class='thread-composer__checkbox-label poll-composer__pill'>
                                <input type='checkbox' id='pollAllowRevote' name='poll_allow_revote' value='1' class='form-checkbox thread-composer__checkbox' data-poll-revote />
                                <span class='thread-composer__option-icon' aria-hidden='true'>
                                    <i class='fa-solid fa-arrow-rotate-right'></i>
                                </span>
                                <span class='thread-composer__option-text'>{$revoteLabel}</span>
                            </label>
                        </div>

                        <div class='poll-advanced__grid'>
                            <div class='poll-composer__field'>
                                <label for='pollResultsVisibility' class='poll-composer__label'>
                                    <i class='fa-solid fa-eye poll-composer__label-icon' aria-hidden='true'></i>
                                    <span>{$visLabel}</span>
                                </label>
                                <select id='pollResultsVisibility' name='poll_results_visibility' class='form-select poll-composer__select' data-poll-visibility>
                                    <option value='always'>{$visAlways}</option>
                                    <option value='after_vote'>{$visAfterVote}</option>
                                    <option value='after_end'>{$visAfterEnd}</option>
                                </select>
                            </div>
                            <div class='poll-composer__field'>
                                <label for='pollExpiresAt' class='poll-composer__label'>
                                    <i class='fa-solid fa-clock poll-composer__label-icon' aria-hidden='true'></i>
                                    <span>{$expiryLabel}</span>
                                </label>
                                <input type='datetime-local' id='pollExpiresAt' name='poll_expires_at' class='form-input poll-composer__input' data-poll-expires />
                            </div>
                        </div>
                    </div>
                </details>
            </div>
        </div>
        ";
    }
}
