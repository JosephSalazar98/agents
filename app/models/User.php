<?php

namespace App\Models;


class User extends Model
{
    protected $table = 'users';

    protected $fillable = [
        'wallet',
        'credits',
        'name',
        'email',
        'role',
        'settings',
    ];

    protected $casts = [
        'credits'  => 'integer',
        'settings' => 'array', // JSON
    ];

    // Relationships
    public function agents()
    {
        return $this->hasMany(Agent::class);
    }
}
