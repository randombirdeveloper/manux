<?php

declare(strict_types=1);

namespace App\Security\Attributes;

use App\Domain\Attributes\PermissionMetadata as BasePermissionMetadata;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT | Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
final class PermissionMetadata extends BasePermissionMetadata
{
}
