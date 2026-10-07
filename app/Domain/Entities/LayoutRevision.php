<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class LayoutRevision
{
    public ?int $id = null;
    public int $layout_id = 0;
    public int $version = 1;
    public string $data_json = '{}';
    public int $author_id = 0;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
