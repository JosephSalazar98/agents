<?php

namespace App\Middleware;

use Leaf\Middleware;

class AuthMiddleware extends Middleware
{
    public function call()
    {
        if (!session()->get('wallet')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
    }
}
