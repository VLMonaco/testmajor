<?php
/**
 * Test login credentials
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/models/Database.php';
require_once __DIR__ . '/src/models/User.php';

try {
    echo "Testing login functionality...\n\n";

    // Check if admin user exists
    $db = Database::getInstance();
    $adminData = $db->fetch("SELECT * FROM users WHERE username = 'admin'");

    if ($adminData) {
        echo "✓ Admin user found:\n";
        echo "  - Username: " . $adminData['username'] . "\n";
        echo "  - Email: " . $adminData['email'] . "\n";
        echo "  - Role: " . $adminData['role'] . "\n";
        echo "  - Active: " . ($adminData['is_active'] ? 'Yes' : 'No') . "\n";
        echo "  - Password hash exists: " . (!empty($adminData['password_hash']) ? 'Yes' : 'No') . "\n\n";

        // Test password verification
        $testPassword = 'admin123';
        if (password_verify($testPassword, $adminData['password_hash'])) {
            echo "✓ Password 'admin123' verification: SUCCESS\n";
        } else {
            echo "❌ Password 'admin123' verification: FAILED\n";
        }

        // Test User::authenticate method
        echo "\nTesting User::authenticate method...\n";
        $user = User::authenticate('admin', 'admin123');

        if ($user) {
            echo "✓ User::authenticate: SUCCESS\n";
            echo "  - User ID: " . $user->id . "\n";
            echo "  - Username: " . $user->username . "\n";
            echo "  - Role: " . $user->role . "\n";
        } else {
            echo "❌ User::authenticate: FAILED\n";
        }

    } else {
        echo "❌ Admin user not found in database\n";
        echo "Creating admin user...\n";

        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $result = $db->execute("
            INSERT INTO users (username, email, password_hash, first_name, last_name, role)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [
            'admin',
            'admin@test.com',
            $adminPassword,
            'System',
            'Administrator',
            'admin'
        ]);

        if ($result) {
            echo "✓ Admin user created successfully!\n";
        } else {
            echo "❌ Failed to create admin user\n";
        }
    }

    // List all users
    echo "\nAll users in database:\n";
    $users = $db->fetchAll("SELECT id, username, email, role, is_active FROM users");
    foreach ($users as $user) {
        echo "  - ID: {$user['id']}, Username: {$user['username']}, Email: {$user['email']}, Role: {$user['role']}, Active: " . ($user['is_active'] ? 'Yes' : 'No') . "\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}