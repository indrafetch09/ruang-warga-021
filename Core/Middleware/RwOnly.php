<?php

namespace Core\Middleware;

use Core\Authenticator;

class RwOnly
{
    public function handle()
    {
        if (!Authenticator::isRw()) {
            abort(403);
        }
    }
}
