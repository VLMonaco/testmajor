<?php
/**
 * Database Setup Script
 * Run this once to create the required database tables
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/models/Database.php';

try {
    $db = Database::getInstance();

    echo "Setting up database tables...\n\n";

    // Users table
    $db->execute("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            role VARCHAR(20) DEFAULT 'tester',
            is_active BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "✓ Users table created\n";

    // Projects table
    $db->execute("
        CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            owner_id INTEGER,
            status VARCHAR(20) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (owner_id) REFERENCES users(id)
        )
    ");
    echo "✓ Projects table created\n";

    // Test cases table
    $db->execute("
        CREATE TABLE IF NOT EXISTS test_cases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            steps TEXT,
            expected_results TEXT,
            test_status VARCHAR(20) DEFAULT 'not_started',
            priority VARCHAR(20) DEFAULT 'medium',
            assigned_to INTEGER,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id),
            FOREIGN KEY (assigned_to) REFERENCES users(id)
        )
    ");
    echo "✓ Test cases table created\n";

    // Project members table
    $db->execute("
        CREATE TABLE IF NOT EXISTS project_members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id),
            FOREIGN KEY (user_id) REFERENCES users(id),
            UNIQUE(project_id, user_id)
        )
    ");
    echo "✓ Project members table created\n";

    // Auth logs table
    $db->execute("
        CREATE TABLE IF NOT EXISTS auth_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50),
            success BOOLEAN,
            ip_address VARCHAR(45),
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "✓ Auth logs table created\n";

    // Notifications table
    $db->execute("
        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT,
            is_read BOOLEAN DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
    echo "✓ Notifications table created\n";

    // Create default admin user (password: admin123)
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);

    try {
        $db->execute("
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
        echo "✓ Default admin user created (username: admin, password: admin123)\n";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
            echo "→ Admin user already exists\n";
        } else {
            throw $e;
        }
    }

    echo "\n🎉 Database setup completed successfully!\n";
    echo "\nYou can now:\n";
    echo "1. Access the application at: http://localhost:8000\n";
    echo "2. Login with: admin / admin123\n";
    echo "3. Create projects and test cases\n\n";

} catch (Exception $e) {
    echo "❌ Error setting up database: " . $e->getMessage() . "\n";
    exit(1);
}