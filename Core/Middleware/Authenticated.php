<?php

namespace Core\Middleware;

use Core\App;
use Core\Database;
use Core\Session;

class Authenticated
{
    private const IDLE_SECONDS = 7200; // 2 jam tanpa aktivitas = logout

    public function handle()
    {
        $u = $_SESSION['user'] ?? null;

        if (!$u || empty($u['id'])) {
            redirect('/login');
        }

        $last = (int) ($u['last_activity'] ?? $u['logged_at'] ?? 0);
        if ($last && (time() - $last) > self::IDLE_SECONDS) {
            Session::destroy();
            redirect('/login');
        }

        // Role, RT, dan status aktif selalu diambil ulang dari DB
        $db  = App::resolve(Database::class);
        $row = $db->query('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $u['id']])->find();

        if (!$row || (isset($row['is_active']) && (int) $row['is_active'] === 0)) {
            Session::destroy();
            redirect('/login');
        }

        $_SESSION['user']['username']      = $row['username'];
        $_SESSION['user']['name']          = $row['name'] ?? $row['username'];
        $_SESSION['user']['role']          = $row['role'];
        $_SESSION['user']['rt_assigned']   = $row['rt_assigned'];
        $_SESSION['user']['last_activity'] = time();
    }
}
