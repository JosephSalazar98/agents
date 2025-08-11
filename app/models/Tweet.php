<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tweet extends Model
{
    protected $table = 'tweets';

    protected $fillable = [
        'agent_id',
        'user_id',        // if you added it later; safe to keep
        'reply_style_id', // if you added it later
        'idea_id',
        'tweet_text',
        'status',
        'tweet_x_id',
        'posted_at',
    ];

    protected $casts = [
        'posted_at' => 'datetime',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function replyStyle()
    {
        return $this->belongsTo(ReplyStyle::class);
    }

    public function idea()
    {
        return $this->belongsTo(Idea::class);
    }
}
