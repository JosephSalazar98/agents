<?php

namespace App\Models;


class Source extends Model
{
    protected $table = 'sources';

    protected $fillable = [
        'agent_id',
        'source_type',
        'source_id',
        'content',
        'metadata',
        'embedding',
    ];

    protected $casts = [
        'metadata'  => 'array', // JSON
        'embedding' => 'array', // JSON
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }
}
