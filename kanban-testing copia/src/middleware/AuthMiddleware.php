<?php
// src/middleware/AuthMiddleware.php - Versione corretta con debug

class AuthMiddleware
{
    /**
     * Avvia la sessione solo se non è già attiva
     */
    private static function startSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Verifica se l'utente è autenticato
     * Se non lo è, reindirizza al login
     */
    public static function check()
    {
        self::startSession();
        
        // Debug mode removed for security - use proper logging instead
        
        // Controlla se l'utente è loggato
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            // Se la richiesta è AJAX, restituisci JSON
            if (self::isAjaxRequest()) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['error' => 'Authentication required']);
                exit();
            }
            
            // Salva l'URL corrente per il redirect dopo il login
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            
            // Reindirizza al login
            header('Location: /auth/login');
            exit();
        }
        
        return true;
    }
    
    /**
     * Ottieni l'utente corrente dalla sessione
     */
    public static function getCurrentUser()
    {
    self::startSession();
    
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    // Debug mode removed for security
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'viewer'  // Check both 'role' and 'user_role'
    ];
    }
    
    /**
     * Verifica se l'utente ha un ruolo specifico
     */
    public static function hasRole($role)
    {
        $user = self::getCurrentUser();
        
        // Debug per troubleshooting
        if (isset($_GET['debug'])) {
            echo "<pre>hasRole Debug:\n";
            echo "Required role: " . $role . "\n";
            echo "User role: " . ($user['role'] ?? 'null') . "\n";
            echo "Match: " . ($user && $user['role'] === $role ? 'YES' : 'NO') . "\n";
            echo "</pre>";
        }
        
        return $user && $user['role'] === $role;
    }
    
    /**
     * Verifica se l'utente ha almeno un certo livello di permessi
     * Gerarchia: viewer < tester < project_manager < admin
     */
    public static function hasMinRole($minRole)
    {
        $user = self::getCurrentUser();
        if (!$user) {
            if (isset($_GET['debug'])) {
                echo "<pre>hasMinRole Debug: No user found</pre>";
            }
            return false;
        }
        
        $hierarchy = [
            'viewer' => 1,
            'tester' => 2,
            'project_manager' => 3,
            'admin' => 4
        ];
        
        $userLevel = $hierarchy[$user['role']] ?? 0;
        $minLevel = $hierarchy[$minRole] ?? 0;
        
        // Debug per troubleshooting
        if (isset($_GET['debug'])) {
            echo "<pre>hasMinRole Debug:\n";
            echo "User: " . ($user['username'] ?? 'unknown') . "\n";
            echo "User role: " . ($user['role'] ?? 'null') . "\n";
            echo "Required min role: " . $minRole . "\n";
            echo "User level: " . $userLevel . "\n";
            echo "Required level: " . $minLevel . "\n";
            echo "Has permission: " . ($userLevel >= $minLevel ? 'YES' : 'NO') . "\n";
            echo "Hierarchy: " . print_r($hierarchy, true);
            echo "</pre>";
        }
        
        return $userLevel >= $minLevel;
    }
    
    /**
     * Logout dell'utente
     */
    public static function logout()
    {
        self::startSession();
        
        // Distruggi tutti i dati della sessione
        $_SESSION = array();
        
        // Distruggi il cookie di sessione se esiste
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Distruggi la sessione
        session_destroy();
        
        // Reindirizza al login
        header('Location: /auth/login?message=logged_out');
        exit();
    }
    
    /**
     * Controlla se la richiesta è AJAX
     */
    private static function isAjaxRequest()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
    
    /**
     * Middleware per guest (solo utenti non loggati)
     * Utile per pagine come login/register
     */
    public static function guest()
    {
        self::startSession();
        
        if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
            // Se l'utente è già loggato, reindirizza alla dashboard
            header('Location: /dashboard');
            exit();
        }
        
        return true;
    }
    
    /**
     * Verifica se l'utente è autenticato (senza redirect)
     * Utile per controlli condizionali
     */
    public static function isAuthenticated()
    {
        self::startSession();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Ottieni il nome leggibile dello status della sessione
     */
    private static function getSessionStatusName()
    {
        switch (session_status()) {
            case PHP_SESSION_DISABLED:
                return 'DISABLED';
            case PHP_SESSION_NONE:
                return 'NONE';
            case PHP_SESSION_ACTIVE:
                return 'ACTIVE';
            default:
                return 'UNKNOWN';
        }
    }
    
    /**
     * Metodo per debug delle sessioni
     */
    public static function debugSession()
    {
        self::startSession();
        
        return [
            'session_id' => session_id(),
            'session_status' => self::getSessionStatusName(),
            'session_data' => $_SESSION,
            'session_cookie_params' => session_get_cookie_params(),
            'session_name' => session_name(),
            'current_user' => self::getCurrentUser(),
            'is_authenticated' => self::isAuthenticated()
        ];
    }
}