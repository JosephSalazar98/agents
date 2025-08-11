<?php

namespace App\Models;


class ReplyStyle extends Model
{
    protected $table = 'reply_styles';

    protected $fillable = [
        'agent_id',
        'name',
        'prompt',
        'description',
        'weight', // if you add it later
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
