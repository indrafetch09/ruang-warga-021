<?php

namespace Core\Middleware;

use Core\Authenticator;

class AdminOnly
{
    public function handle()
    {
        if (!Authenticator::isAdmin()) {
            abort(403);
        }
    }
}
