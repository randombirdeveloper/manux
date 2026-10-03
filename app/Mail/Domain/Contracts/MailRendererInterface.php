<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

use App\Mail\Domain\ValueObjects\MailRenderRequest;
use App\Mail\Domain\ValueObjects\RenderedMail;

interface MailRendererInterface
{
    public function render(MailRenderRequest $request): RenderedMail;
}
