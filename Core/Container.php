<?php

namespace Core;

use Exception;

class Container
{
    protected $bindings  = [];
    protected $shared    = [];
    protected $instances = [];

    public function bind($key, $resolver, bool $shared = false)
    {
        $this->bindings[$key] = $resolver;
        $this->shared[$key]   = $shared;
        unset($this->instances[$key]);
    }

    /** Dibuat sekali per request, dipakai ulang di semua App::resolve(). */
    public function singleton($key, $resolver)
    {
        $this->bind($key, $resolver, true);
    }

    /**
     * @throws Exception
     */
    public function resolve($key)
    {
        if (!array_key_exists($key, $this->bindings)) {
            throw new Exception("No matching binding found for {$key}");
        }

        if (!empty($this->shared[$key])) {
            return $this->instances[$key] ??= call_user_func($this->bindings[$key]);
        }

        return call_user_func($this->bindings[$key]);
    }
}
