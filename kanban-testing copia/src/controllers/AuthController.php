<?php

/**
 * AuthController
 * Gestisce l'autenticazione degli utenti (login, logout, registrazione)
 */
class AuthController 
{
    private $config;

    public function __construct() 
    {
        $this->config = require CONFIG_PATH . '/config.php';
    }

    /**
     * Mostra la pagina di login
     */
    public function showLogin(): void 
    {
        // Se l'utente è già loggato, reindirizza alla dashboard
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
            return;
        }

        // Ottieni messaggi flash dalla sessione
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        
        // Pulisci i messaggi flash
        unset($_SESSION['error'], $_SESSION['success']);

        // Include la vista di login
        $this->render('auth/login', [
            'error' => $error,
            'success' => $success,
            'title' => 'Login - ' . $this->config['app_name']
        ]);
    }

    /**
     * Processa il login
     */
    public function processLogin(): void 
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/auth/login');
            return;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        // Rate limiting check
        $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!SecurityMiddleware::checkRateLimit("login_$clientIP", 5, 300)) {
            SecurityMiddleware::logSecurityEvent('RATE_LIMIT_EXCEEDED', "Too many login attempts from IP: $clientIP", 'WARNING');
            $_SESSION['error'] = 'Troppi tentativi di login. Riprova tra 5 minuti.';
            $this->redirect('/auth/login');
            return;
        }

        // Validazione base
        if (empty($username) || empty($password)) {
            $_SESSION['error'] = 'Username e password sono obbligatori';
            $this->redirect('/auth/login');
            return;
        }

        // Input sanitization
        $username = htmlspecialchars(trim($username), ENT_QUOTES, 'UTF-8');
        $password = trim($password);

        try {
            // Tentativo di autenticazione
            $user = User::authenticate($username, $password);
            
            if ($user) {
                // Login riuscito
                $this->setUserSession($user);
                
                // Gestione "Remember Me" (opzionale - per ora skippiamo)
                if ($remember) {
                    // TODO: Implementare remember me con token
                }
                
                $_SESSION['success'] = 'Login effettuato con successo!';
                
                // Reindirizza alla pagina richiesta o alla dashboard
                $redirectTo = $_SESSION['redirect_after_login'] ?? '/dashboard';
                unset($_SESSION['redirect_after_login']);
                
                $this->redirect($redirectTo);
            } else {
                // Login fallito
                $_SESSION['error'] = 'Credenziali non valide';
                $this->redirect('/auth/login');
            }
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $_SESSION['error'] = 'Errore durante il login. Riprova più tardi.';
            $this->redirect('/auth/login');
        }
    }

    /**
     * Logout dell'utente
     */
    public function logout(): void 
    {
        // Distruggi la sessione
        session_destroy();
        
        // Ricrea una sessione pulita
        session_start();
        $_SESSION['success'] = 'Logout effettuato con successo';
        
        $this->redirect('/auth/login');
    }

    /**
     * Mostra la pagina di registrazione
     */
    public function showRegister(): void 
    {
        // Se l'utente è già loggato, reindirizza alla dashboard
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
            return;
        }

        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        
        unset($_SESSION['error'], $_SESSION['success']);

        $this->render('auth/register', [
            'error' => $error,
            'success' => $success,
            'title' => 'Registrazione - ' . $this->config['app_name'],
            'roles' => $this->config['roles']
        ]);
    }

    /**
     * Processa la registrazione
     */
    public function processRegister(): void 
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/auth/register');
            return;
        }

        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'password_confirm' => $_POST['password_confirm'] ?? '',
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'role' => $_POST['role'] ?? 'tester'
        ];

        // Validazione
        $errors = $this->validateRegistration($data);
        
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            $this->redirect('/auth/register');
            return;
        }

        try {
            // Crea il nuovo utente
            $newUser = User::create($data);
            
            if ($newUser) {
                $_SESSION['success'] = 'Registrazione completata! Puoi ora effettuare il login.';
                $this->redirect('/auth/login');
            } else {
                $_SESSION['error'] = 'Errore durante la registrazione';
                $this->redirect('/auth/register');
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/auth/register');
        }
    }

    /**
     * Verifica se l'utente è autenticato
     * @return bool
     */
    public function isAuthenticated(): bool 
    {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    /**
     * Ottiene l'utente corrente dalla sessione
     * @return User|null
     */
    public function getCurrentUser(): ?User 
    {
        if (!$this->isAuthenticated()) {
            return null;
        }

        try {
            return User::findById($_SESSION['user_id']);
        } catch (Exception $e) {
            // Se c'è un errore nel trovare l'utente, pulisci la sessione
            $this->logout();
            return null;
        }
    }

    /**
     * Richiede autenticazione - reindirizza al login se non autenticato
     * @param string $redirectAfterLogin URL dove reindirizzare dopo il login
     */
    public function requireAuth(?string $redirectAfterLogin = null): void 
    {
        if (!$this->isAuthenticated()) {
            if ($redirectAfterLogin) {
                $_SESSION['redirect_after_login'] = $redirectAfterLogin;
            }
            $this->redirect('/auth/login');
            exit;
        }
    }

    /**
     * Richiede un ruolo specifico
     * @param string $requiredRole
     * @param string $errorMessage
     */
    public function requireRole(string $requiredRole, string $errorMessage = 'Accesso negato'): void 
    {
        $this->requireAuth();
        
        $user = $this->getCurrentUser();
        if (!$user || !$user->hasRole($requiredRole)) {
            $_SESSION['error'] = $errorMessage;
            $this->redirect('/dashboard');
            exit;
        }
    }

    /**
     * Imposta la sessione utente
     * @param User $user
     */
    private function setUserSession(User $user): void 
    {
        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['user_role'] = $user->role;
        $_SESSION['user_full_name'] = $user->getFullName();
        $_SESSION['login_time'] = time();
    }

    /**
     * Valida i dati di registrazione
     * @param array $data
     * @return array Array di errori
     */
    private function validateRegistration(array $data): array 
    {
        $errors = [];

        // Username
        if (empty($data['username'])) {
            $errors[] = 'Username è obbligatorio';
        } elseif (strlen($data['username']) < 3) {
            $errors[] = 'Username deve essere di almeno 3 caratteri';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors[] = 'Username può contenere solo lettere, numeri e underscore';
        }

        // Email
        if (empty($data['email'])) {
            $errors[] = 'Email è obbligatoria';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Formato email non valido';
        }

        // Password validation with strength requirements
        if (empty($data['password'])) {
            $errors[] = 'Password è obbligatoria';
        } else {
            $passwordErrors = SecurityMiddleware::validatePassword($data['password']);
            $errors = array_merge($errors, $passwordErrors);
        }

        // Conferma password
        if ($data['password'] !== $data['password_confirm']) {
            $errors[] = 'Le password non coincidono';
        }

        // Ruolo
        if (!array_key_exists($data['role'], $this->config['roles'])) {
            $errors[] = 'Ruolo non valido';
        }

        return $errors;
    }

    /**
     * Renderizza una vista
     * @param string $view Nome della vista
     * @param array $data Dati da passare alla vista
     */
    private function render(string $view, array $data = []): void 
    {
        // Estrai le variabili per renderle disponibili nella vista
        extract($data);
        
        // Includi la vista
        $viewFile = VIEWS_PATH . '/' . $view . '.php';
        
        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            throw new Exception("Vista non trovata: $view");
        }
    }

    /**
     * Reindirizza a un URL
     * @param string $url
     */
    private function redirect(string $url): void 
    {
        // Se l'URL inizia con /, aggiungi il base_url
        if (strpos($url, '/') === 0) {
            $url = $this->config['base_url'] . $url;
        }
        
        header("Location: $url");
        exit;
    }
}