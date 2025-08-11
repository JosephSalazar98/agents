<?php

namespace App\Repositories;

use App\Models\Source;

class SourceRepository
{
    public function create(array $attributes): Source
    {
        return Source::create($attributes);
    }
}
