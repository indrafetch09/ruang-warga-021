#!/usr/bin/env php
<?php

const BASE_PATH = __DIR__ . '/../';

$config = require BASE_PATH . 'config.php';
$c = $config['database'];

$dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['dbname']};charset={$c['charset']}";
$user = $c['user'] ?? $c['username'];
$pass = $c['pass'] ?? $c['password'];

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    echo "🌱 Seeding users into database [{$c['dbname']}]...\n\n";

    $stmt = $pdo->prepare("
        INSERT INTO `users` (`username`, `name`, `password`, `role`, `rt_assigned`, `is_active`, `created_at`) 
        VALUES (:username, :name, :password, :role, :rt_assigned, 1, NOW())
        ON DUPLICATE KEY UPDATE 
            `name` = VALUES(`name`),
            `password` = VALUES(`password`),
            `role` = VALUES(`role`),
            `rt_assigned` = VALUES(`rt_assigned`),
            `is_active` = 1
    ");

    $users = [
        [
            'username'    => 'admin',
            'name'        => 'Super Admin',
            'password'    => password_hash('admin123', PASSWORD_DEFAULT),
            'role'        => 'admin',
            'rt_assigned' => null,
        ],
        [
            'username'    => 'ketuarw021',
            'name'        => 'Pengurus RW 021',
            'password'    => password_hash('rw021123', PASSWORD_DEFAULT),
            'role'        => 'pengurus_rw',
            'rt_assigned' => null,
        ],
    ];

    for ($i = 1; $i <= 10; $i++) {
        $rtNum = sprintf('%02d', $i);
        $users[] = [
            'username'    => "rt{$rtNum}",
            'name'        => "Pengurus RT {$rtNum}",
            'password'    => password_hash("rt{$rtNum}123", PASSWORD_DEFAULT),
            'role'        => 'pengurus_rt',
            'rt_assigned' => $rtNum, // string '01' - '10' sesuai ENUM
        ];
    }
    foreach ($users as $u) {
        $stmt->execute($u);
        echo "  - Seeded: {$u['username']} ({$u['role']})\n";
    }

    echo "\n✓ User seeding completed successfully!\n";
} catch (PDOException $e) {
    echo "\n✗ User seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}
