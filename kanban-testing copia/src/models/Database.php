<?php

/**
 * Database Connection Class
 * Gestisce la connessione al database MySQL con pattern Singleton
 */
class Database 
{
    private static $instance = null;
    private $connection;
    private $config;

    /**
     * Costruttore privato per Singleton pattern
     */
    private function __construct() 
    {
        $this->config = require CONFIG_PATH . '/database.php';
        $this->connect();
    }

    /**
     * Ottiene l'istanza singleton del database
     * @return Database
     */
    public static function getInstance(): Database 
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Crea la connessione PDO al database
     * @throws Exception se la connessione fallisce
     */
    private function connect(): void 
    {
        try {
            $driver = $this->config['driver'] ?? 'mysql';
            
            if ($driver === 'sqlite') {
                // SQLite connection
                $dsn = "sqlite:" . $this->config['database'];
                
                // Create database directory if it doesn't exist
                $dbDir = dirname($this->config['database']);
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0755, true);
                }
                
                $this->connection = new PDO($dsn, null, null, $this->config['options']);
                
                // Enable foreign keys for SQLite
                $this->connection->exec('PRAGMA foreign_keys = ON');
                
                // Initialize database schema if file doesn't exist or is empty
                if (!file_exists($this->config['database']) || filesize($this->config['database']) === 0) {
                    $this->initializeSQLiteDatabase();
                }
                
                error_log("Database: SQLite connection established successfully");
                
            } else {
                // MySQL connection
                $dsn = "mysql:host={$this->config['host']};port={$this->config['port']};dbname={$this->config['database']};charset={$this->config['charset']}";
                
                $this->connection = new PDO(
                    $dsn,
                    $this->config['username'],
                    $this->config['password'],
                    $this->config['options']
                );
                
                error_log("Database: MySQL connection established successfully");
            }
            
        } catch (PDOException $e) {
            error_log("Database Error: " . $e->getMessage());
            throw new Exception("Errore di connessione al database: " . $e->getMessage());
        }
    }

    /**
     * Ottiene la connessione PDO
     * @return PDO
     */
    public function getConnection(): PDO 
    {
        return $this->connection;
    }

    /**
     * Esegue una query preparata
     * @param string $sql Query SQL
     * @param array $params Parametri per la query
     * @return PDOStatement
     */
    public function prepare(string $sql, array $params = []): PDOStatement 
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw new Exception("Errore nell'esecuzione della query: " . $e->getMessage());
        }
    }

    /**
     * Esegue una query SELECT e restituisce tutti i risultati
     * @param string $sql Query SQL
     * @param array $params Parametri per la query
     * @return array
     */
    public function fetchAll(string $sql, array $params = []): array 
    {
        $stmt = $this->prepare($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Esegue una query SELECT e restituisce un singolo risultato
     * @param string $sql Query SQL
     * @param array $params Parametri per la query
     * @return array|false
     */
    public function fetch(string $sql, array $params = []) 
    {
        $stmt = $this->prepare($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Esegue una query INSERT/UPDATE/DELETE
     * @param string $sql Query SQL
     * @param array $params Parametri per la query
     * @return int Numero di righe affette
     */
    public function execute(string $sql, array $params = []): int 
    {
        $stmt = $this->prepare($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Ottiene l'ultimo ID inserito
     * @return string
     */
    public function lastInsertId(): string 
    {
        return $this->connection->lastInsertId();
    }

    /**
     * Inizia una transazione
     * @return bool
     */
    public function beginTransaction(): bool 
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Conferma una transazione
     * @return bool
     */
    public function commit(): bool 
    {
        return $this->connection->commit();
    }

    /**
     * Annulla una transazione
     * @return bool
     */
    public function rollBack(): bool 
    {
        return $this->connection->rollBack();
    }

    /**
     * Previene la clonazione dell'oggetto
     */
    private function __clone() {}

    /**
     * Previene la deserializzazione dell'oggetto
     */
    public function __wakeup() 
    {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Inizializza il database SQLite con lo schema
     */
    private function initializeSQLiteDatabase(): void 
    {
        $schemaFile = dirname(__DIR__, 2) . '/database/schema_sqlite.sql';
        
        // Create SQLite schema if it exists, otherwise use a basic schema
        if (file_exists($schemaFile)) {
            $schema = file_get_contents($schemaFile);
        } else {
            // Fallback basic schema for SQLite
            $schema = $this->getSQLiteSchema();
        }
        
        // Execute schema
        $this->connection->exec($schema);
        error_log("Database: SQLite schema initialized successfully");
    }
    
    /**
     * Restituisce lo schema SQLite di base
     */
    private function getSQLiteSchema(): string 
    {
        return "
            -- Users table
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                first_name VARCHAR(50) NOT NULL,
                last_name VARCHAR(50) NOT NULL,
                role TEXT CHECK(role IN ('admin', 'project_manager', 'tester', 'viewer')) DEFAULT 'tester',
                is_active BOOLEAN DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            -- Projects table
            CREATE TABLE projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                owner_id INTEGER NOT NULL,
                start_date DATE,
                end_date DATE,
                status TEXT CHECK(status IN ('active', 'completed', 'archived')) DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
            );

            -- Project members table
            CREATE TABLE project_members (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                project_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                role TEXT CHECK(role IN ('manager', 'tester', 'viewer')) DEFAULT 'tester',
                assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE(project_id, user_id)
            );

            -- Kanban columns table
            CREATE TABLE kanban_columns (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                project_id INTEGER NOT NULL,
                name VARCHAR(50) NOT NULL,
                position INTEGER NOT NULL,
                color VARCHAR(7) DEFAULT '#6B7280',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
            );

            -- Test cases table
            CREATE TABLE test_cases (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                project_id INTEGER NOT NULL,
                title VARCHAR(200) NOT NULL,
                description TEXT,
                assigned_to INTEGER,
                column_id INTEGER NOT NULL,
                position INTEGER NOT NULL,
                priority TEXT CHECK(priority IN ('low', 'medium', 'high', 'critical')) DEFAULT 'medium',
                test_status TEXT CHECK(test_status IN ('not_started', 'in_progress', 'passed', 'failed', 'blocked')) DEFAULT 'not_started',
                tags VARCHAR(500),
                attachments TEXT,
                estimated_hours DECIMAL(5,2),
                actual_hours DECIMAL(5,2),
                created_by INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (column_id) REFERENCES kanban_columns(id) ON DELETE CASCADE,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
            );

            -- Insert default admin user (password: admin123)
            INSERT INTO users (username, email, password_hash, first_name, last_name, role) VALUES 
            ('admin', 'admin@kanban-testing.com', '\$2y\$12\$mBimdYavHNIlg.C7IrKpqOfbGh3r4WHBCbYj1eSGJYpeY4A5VJgfa', 'Admin', 'User', 'admin');

            -- Insert default project
            INSERT INTO projects (name, description, owner_id, status) VALUES 
            ('Default Project', 'Default project with basic kanban columns', 1, 'active');

            -- Comments table
            CREATE TABLE test_case_comments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                test_case_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                comment TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (test_case_id) REFERENCES test_cases(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            -- Audit log table
            CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                table_name VARCHAR(50) NOT NULL,
                record_id INTEGER NOT NULL,
                action TEXT CHECK(action IN ('create', 'update', 'delete')) NOT NULL,
                old_values TEXT, -- JSON as TEXT in SQLite
                new_values TEXT, -- JSON as TEXT in SQLite
                user_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            -- Notifications table
            CREATE TABLE notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                type TEXT CHECK(type IN ('info', 'success', 'warning', 'error')) DEFAULT 'info',
                is_read BOOLEAN DEFAULT 0,
                related_type VARCHAR(50),
                related_id INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            -- Auth logs table for security monitoring  
            CREATE TABLE auth_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(50),
                ip_address VARCHAR(45) NOT NULL,
                success BOOLEAN NOT NULL DEFAULT 0,
                reason VARCHAR(255),
                attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            -- Insert default columns for new projects
            INSERT INTO kanban_columns (project_id, name, position, color) VALUES 
            (1, 'To Do', 1, '#6b7280'),
            (1, 'In Progress', 2, '#3b82f6'),
            (1, 'Testing', 3, '#f59e0b'),
            (1, 'Done', 4, '#10b981');
        ";
    }
}