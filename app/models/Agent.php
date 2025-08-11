<?php

namespace App\Models;


class Agent extends Model
{
    protected $table = 'agents';

    protected $fillable = [
        'user_id',
        'name',
        'system_prompt',
        'description',
        'avatar_url',
        'visibility',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function replyStyles()
    {
        return $this->hasMany(ReplyStyle::class);
    }

    public function ideas()
    {
        return $this->hasMany(Idea::class);
    }

    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function sources()
    {
        return $this->hasMany(Source::class);
    }

    public function tweets()
    {
        return $this->hasMany(Tweet::class);
    }
}
