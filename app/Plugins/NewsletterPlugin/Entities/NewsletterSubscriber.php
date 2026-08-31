<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Entities;

class NewsletterSubscriber
{
    public ?int $id = null;
    public string $email = '';
    public ?string $name = null;
    public string $token = '';
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->token = bin2hex(random_bytes(16));
    }
}
