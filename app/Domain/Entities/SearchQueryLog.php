<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class SearchQueryLog
{
    public ?int $id = null;
    public string $index_name = '';
    public string $query = '';
    public int $result_count = 0;
    public string $searched_at = '';

    public function __construct()
    {
        $this->searched_at = date('Y-m-d H:i:s');
    }
}
