<?php

declare(strict_types=1);

namespace App\Mail\Domain\Entities;

class MailTemplateAssignment
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public string $purpose = '';
    public int $template_id = 0;
    public string $updated_at = '';

    public function __construct()
    {
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
