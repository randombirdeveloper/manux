<?php

declare(strict_types=1);

namespace App\Application\Admin\Categories;

use Psr\Http\Message\UploadedFileInterface;

interface CategoryImageUploaderInterface
{
    public function upload(UploadedFileInterface $file): ?string;
}
