<?php
/**
 * Configurazione principale e Autoloader
 * Sistema di autoload personalizzato per il progetto Kanban Testing
 */

// Definisce le costanti di base (solo se non già definite)
if (!defined('ROOT_PATH')) define('ROOT_PATH', dirname(__DIR__));
if (!defined('SRC_PATH')) define('SRC_PATH', ROOT_PATH . '/src');
if (!defined('VIEWS_PATH')) define('VIEWS_PATH', ROOT_PATH . '/views');
if (!defined('PUBLIC_PATH')) define('PUBLIC_PATH', ROOT_PATH . '/public');
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', ROOT_PATH . '/config');
if (!defined('UPLOADS_PATH')) define('UPLOADS_PATH', ROOT_PATH . '/uploads');

// Session will be configured by SecurityMiddleware

// Autoloader personalizzato
spl_autoload_register(function ($className) {
    // Mappa delle directory per le classi
    $directories = [
        SRC_PATH . '/models/',
        SRC_PATH . '/controllers/',
        SRC_PATH . '/middleware/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return true;
        }
    }
    
    // Log se la classe non è trovata (per debug)
    error_log("Autoloader: Classe '$className' non trovata");
    return false;
});

// Configurazione dell'applicazione
return [
    'app_name' => 'Kanban Testing Platform',
    'app_version' => '1.0.0',
    'debug' => true,
    'timezone' => 'Europe/Rome',
    
    // URL di base
    'base_url' => 'http://localhost:8000',
    
    // Percorsi
    'paths' => [
        'root' => ROOT_PATH,
        'src' => SRC_PATH,
        'views' => VIEWS_PATH,
        'public' => PUBLIC_PATH,
        'config' => CONFIG_PATH
    ],
    
    // Configurazione sessioni
    'session' => [
        'lifetime' => 3600, // 1 ora
        'name' => 'KANBAN_SESSION',
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Strict'
    ],
    
    // Ruoli utente
    'roles' => [
        'admin' => 'Administrator',
        'project_manager' => 'Project Manager', 
        'tester' => 'Tester',
        'viewer' => 'Viewer'
    ],
    
    // Stati test case
    'test_statuses' => [
        'not_started' => 'Not Started',
        'in_progress' => 'In Progress', 
        'passed' => 'Passed',
        'failed' => 'Failed',
        'blocked' => 'Blocked'
    ],
    
    // Priorità
    'priorities' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical'
    ]
];