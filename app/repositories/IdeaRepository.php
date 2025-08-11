<?php

namespace App\Repositories;

use App\Models\Idea;

class IdeaRepository
{
    public function create(array $attributes): Idea
    {
        return Idea::create($attributes);
    }
}
