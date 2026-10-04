<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls\Support;

use App\Domain\Entities\PollOption;
use App\Exceptions\HttpException;

final class PollValidator
{
    public function validateDraftData(array $data): array
    {
        $question = trim((string)($data['question'] ?? ''));
        $qLen = mb_strlen($question, 'UTF-8');
        if ($qLen < 3 || $qLen > 255) {
            throw new HttpException(422, (string)__('polls.validation.question_required'));
        }

        $rawOptions = is_array($data['options'] ?? null) ? $data['options'] : [];
        $options = $this->normalizeOptions($rawOptions);

        $optCount = count($options);
        if ($optCount < 2 || $optCount > 10) {
            throw new HttpException(422, (string)__('polls.validation.options_count'));
        }

        $isMultipleChoice = !empty($data['is_multiple_choice']);
        $maxChoices = 1;
        if ($isMultipleChoice) {
            $mc = (int)($data['max_choices'] ?? 1);
            if ($mc < 1 || $mc > $optCount) {
                throw new HttpException(422, (string)__('polls.validation.invalid_max_choices'));
            }
            $maxChoices = $mc;
        }

        $isAnonymous = !empty($data['is_anonymous']);
        $allowRevote = !empty($data['allow_revote']);

        $vis = (string)($data['results_visibility'] ?? 'always');
        if (!in_array($vis, ['always', 'after_vote', 'after_end'], true)) {
            $vis = 'always';
        }

        $expiresAt = $this->validateExpiresAt($data['expires_at'] ?? null);

        return [
            'question' => $question,
            'options' => $options,
            'is_multiple_choice' => $isMultipleChoice,
            'max_choices' => $maxChoices,
            'is_anonymous' => $isAnonymous,
            'results_visibility' => $vis,
            'allow_revote' => $allowRevote,
            'expires_at' => $expiresAt,
        ];
    }

    public function normalizeOptions(array $rawOptions): array
    {
        $normalized = [];
        $seen = [];

        foreach ($rawOptions as $opt) {
            $trimmed = trim((string)$opt);
            if ($trimmed === '') {
                continue;
            }
            $len = mb_strlen($trimmed, 'UTF-8');
            if ($len < 1 || $len > 120) {
                throw new HttpException(422, (string)__('polls.validation.option_length'));
            }
            $lower = mb_strtolower($trimmed, 'UTF-8');
            if (isset($seen[$lower])) {
                throw new HttpException(422, (string)__('polls.validation.duplicate_options'));
            }
            $seen[$lower] = true;
            $normalized[] = $trimmed;
        }

        return $normalized;
    }

    public function validateExpiresAt(mixed $raw): ?string
    {
        if ($raw === null || trim((string)$raw) === '') {
            return null;
        }

        $time = strtotime((string)$raw);
        if ($time === false || $time <= time()) {
            throw new HttpException(422, (string)__('polls.validation.expires_at_future'));
        }

        return gmdate('Y-m-d H:i:s', $time);
    }

    public function pollHasVotes(array $options): bool
    {
        foreach ($options as $opt) {
            if ($opt instanceof PollOption && $opt->votes_count > 0) {
                return true;
            }
        }
        return false;
    }
}
