<?php

namespace App\Models;


class JournalEntry extends Model
{
    protected $table = 'journal_entries';

    protected $fillable = [
        'agent_id',
        'source_id',
        'entry_text',
        'tone',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array', // JSON
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public function ideas()
    {
        return $this->hasMany(Idea::class);
    }
}
