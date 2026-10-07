<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Poll
{
    public ?int $id = null;
    public ?int $tenant_id = null;
    public int $thread_id = 0;
    public string $question = '';
    public bool $is_multiple_choice = false;
    public int $max_choices = 1;
    public bool $is_anonymous = false;
    public string $results_visibility = 'always';
    public bool $allow_revote = false;
    public bool $is_closed = false;
    public ?string $expires_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
