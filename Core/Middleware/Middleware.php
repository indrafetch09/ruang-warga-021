<?php

namespace Core\Middleware;

class Middleware
{
    public const MAP = [
        'guest' => Guest::class,
        'auth'  => Authenticated::class,
        'csrf'  => VerifyCsrf::class,
        'rw'    => RwOnly::class,
        'admin' => AdminOnly::class,
    ];

    /** @param string|array|null $keys */
    public static function resolve($keys): void
    {
        if (!$keys) {
            return;
        }

        foreach ((array) $keys as $key) {
            $class = static::MAP[$key] ?? null;

            if (!$class) {
                throw new \Exception("No matching middleware found for key '{$key}'.");
            }

            (new $class)->handle();
        }
    }
}
