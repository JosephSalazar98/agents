<?php

namespace App\Models;


class Idea extends Model
{
    protected $table = 'ideas';

    protected $fillable = [
        'agent_id',
        'journal_entry_id',
        'idea_text',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array', // JSON
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function tweets()
    {
        return $this->hasMany(Tweet::class);
    }
}
