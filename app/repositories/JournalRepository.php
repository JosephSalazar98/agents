<?php

namespace App\Repositories;

use App\Models\JournalEntry;

class JournalRepository
{
    public function create(array $attributes): JournalEntry
    {
        return JournalEntry::create($attributes);
    }

    public function find(int $id): ?JournalEntry
    {
        return JournalEntry::find($id);
    }

    public function all()
    {
        return JournalEntry::all();
    }
}
