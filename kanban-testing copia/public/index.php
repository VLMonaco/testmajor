<?php
/**
 * Router Principale - Kanban Testing Platform
 * Gestisce tutte le richieste HTTP e le indirizza ai controller appropriati
 */

// Gestione file statici per il server integrato PHP
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    error_log("PHP Built-in Server: Checking path: $path, Method: " . $_SERVER['REQUEST_METHOD']);
    
    // Se è una richiesta API o POST, non cercare file statici - lascia gestire al router
    if (strpos($path, '/api/') === 0 || $_SERVER['REQUEST_METHOD'] !== 'GET') {
        error_log("PHP Built-in Server: API/POST request detected, continuing to router");
        // Continua l'esecuzione per gestire l'API o richieste non-GET
    } else {
        // Solo per richieste GET non-API, controlla se esiste un file statico
        $file = __DIR__ . $path;
        
        if (is_file($file)) {
            error_log("PHP Built-in Server: Static file found: $file");
            // Determina il tipo MIME
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            $mimeTypes = [
                'js' => 'application/javascript',
                'css' => 'text/css',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                'html' => 'text/html',
                'htm' => 'text/html',
                'txt' => 'text/plain'
            ];
            
            if (isset($mimeTypes[$extension])) {
                header('Content-Type: ' . $mimeTypes[$extension]);
            }
            
            return false; // Lascia che PHP serva il file
        } else {
            error_log("PHP Built-in Server: Static file not found: $file, continuing to router");
        }
    }
}

// Carica la configurazione (include autoloader e costanti)
require_once dirname(__DIR__) . '/config/config.php';

// Carica il SecurityMiddleware e applica le security headers
require_once dirname(__DIR__) . '/src/middleware/SecurityMiddleware.php';

// Configura prima la sessione, poi applica gli headers
SecurityMiddleware::configureSession();
SecurityMiddleware::applySecurityHeaders();

// Gestione delle richieste API
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
error_log("Request URI: " . $_SERVER['REQUEST_URI'] . " - Parsed path: " . $requestPath . " - Is API: " . (strpos($requestPath, '/api/') === 0 ? 'YES' : 'NO'));

if (strpos($requestPath, '/api/') === 0) {
    error_log("API request detected - starting API handler for: $requestPath");
    
    // Parse query string for GET parameters (needed for PHP built-in server)
    $queryString = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    if ($queryString) {
        parse_str($queryString, $_GET);
    }
    
    // Assicurati che tutte le richieste API siano gestite qui
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    // Carica le dipendenze per le API
    require_once __DIR__ . '/../src/models/Database.php';
    require_once __DIR__ . '/../src/controllers/AuthController.php';
    require_once __DIR__ . '/../src/controllers/TestCaseController.php';
    require_once __DIR__ . '/../src/controllers/ProjectController.php';
    require_once __DIR__ . '/../src/controllers/UserController.php';
    require_once __DIR__ . '/../src/controllers/ReportController.php';
    require_once __DIR__ . '/../src/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../src/middleware/RoleMiddleware.php';
    require_once __DIR__ . '/../src/models/TestCase.php';
    require_once __DIR__ . '/../src/models/Project.php';
    require_once __DIR__ . '/../src/models/User.php';
    require_once __DIR__ . '/../src/models/AuditLog.php';
    
    // Gestione diretta delle API qui invece di includere router separato
    handleApiRequest();
    exit;
}

/**
 * Gestisce le richieste API
 */
function handleApiRequest() {
    $method = $_SERVER['REQUEST_METHOD'];
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    // Supporto per method override (per compatibilità con PHP built-in server)
    if ($method === 'POST' && isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
        $method = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
    }
    
    // Controlla anche nell'input JSON per method override
    $parsedInput = null;
    if ($method === 'POST') {
        $rawInput = file_get_contents('php://input');
        error_log("RAW INPUT: $rawInput");
        $parsedInput = json_decode($rawInput, true);
        error_log("PARSED INPUT: " . json_encode($parsedInput));
        if (isset($parsedInput['_method'])) {
            error_log("METHOD OVERRIDE FOUND: " . $parsedInput['_method']);
            $method = strtoupper($parsedInput['_method']);
            error_log("METHOD CHANGED TO: $method");
        }
        // Store the raw input for later use
        $_SERVER['HTTP_RAW_POST_DATA'] = $rawInput;
    }
    
    // Rimuovi /api dal percorso
    $path = substr($uri, 4); // rimuove "/api"
    $segments = explode('/', trim($path, '/'));
    
    // Imposta header JSON per tutte le risposte API
    header('Content-Type: application/json');
    
    // Debug logging per tutte le richieste API
    error_log("API Request: $method $uri - Path: $path - Segments: " . json_encode($segments) . " - Count: " . count($segments));
    
    try {
        // Route API Test Cases
        if ($segments[0] === 'test-cases') {
            try {
                AuthMiddleware::check();
            } catch (Exception $e) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Accesso non autorizzato']);
                return;
            }
            
            $controller = new TestCaseController();
            
            error_log("CHECKING TEST-CASES CONDITIONS: method=$method, count=" . count($segments) . ", segments=" . json_encode($segments));
            
            if ($method === 'GET' && count($segments) === 1) {
                // GET /api/test-cases - Lista test cases (con filtri)
                error_log("MATCHED: GET list");
                $controller->getByProject();
            } elseif ($method === 'GET' && count($segments) === 2 && is_numeric($segments[1])) {
                // GET /api/test-cases/{id} - Singolo test case
                $testCase = $controller->getById((int)$segments[1]);
                if ($testCase) {
                    echo json_encode([
                        'success' => true,
                        'data' => $testCase
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'error' => 'Test case non trovato'
                    ]);
                }
            } elseif ($method === 'GET' && count($segments) === 2 && $segments[1] === 'stats') {
                // GET /api/test-cases/stats - Statistiche
                $projectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;
                $stats = $controller->getStatsForApi($projectId);
                echo json_encode([
                    'success' => true,
                    'data' => $stats
                ]);
            } elseif ($method === 'POST' && count($segments) === 1) {
                // POST /api/test-cases - Crea test case
                error_log("POST test-cases route matched - calling controller->create()");
                $controller->create();
            } elseif ($method === 'PUT' && count($segments) === 2 && is_numeric($segments[1])) {
                // PUT /api/test-cases/{id} - Aggiorna test case
                $controller->update((int)$segments[1]);
            } elseif (($method === 'PATCH' || $method === 'POST') && count($segments) === 3 && $segments[2] === 'move') {
                // PATCH/POST /api/test-cases/{id}/move - Sposta test case
                error_log("MOVE CONDITION MATCHED! method=$method, count=" . count($segments) . ", segments[2]=" . ($segments[2] ?? 'UNDEFINED'));
                try {
                    error_log("MOVE DEBUG: method=$method, segments=" . json_encode($segments));
                    error_log("MOVE DEBUG: input=" . file_get_contents('php://input'));
                    
                    $result = $controller->moveFromApi((int)$segments[1]);
                    error_log("MOVE DEBUG: result=" . json_encode($result));
                    
                    $statusCode = $result['success'] ? 200 : 400;
                    http_response_code($statusCode);
                    echo json_encode($result);
                } catch (Exception $e) {
                    error_log("MOVE ERROR: " . $e->getMessage());
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                }
            } elseif ($method === 'DELETE' && count($segments) === 2 && is_numeric($segments[1])) {
                // DELETE /api/test-cases/{id} - Elimina test case
                $controller->delete((int)$segments[1]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'API endpoint not found', 'path' => $path, 'method' => $method]);
            }
        }
        // Route API Users
        elseif ($segments[0] === 'users') {
            AuthMiddleware::check();
            $controller = new UserController();
            
            if ($method === 'GET' && count($segments) === 2 && $segments[1] === 'search') {
                $controller->searchUsers();
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'API endpoint not found']);
            }
        }
        // Route API Projects
        elseif ($segments[0] === 'projects') {
            AuthMiddleware::check();
            
            if (count($segments) >= 3 && $segments[2] === 'members') {
                $controller = new UserController();
                $projectId = (int)$segments[1];
                
                if ($method === 'GET') {
                    $controller->getProjectMembers($projectId);
                } elseif ($method === 'POST') {
                    $controller->addMemberToProject($projectId);
                } elseif ($method === 'DELETE') {
                    $controller->removeMemberFromProject($projectId);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'API endpoint not found']);
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'API endpoint not found']);
            }
        }
        // Route API Reports
        elseif ($segments[0] === 'reports') {
            AuthMiddleware::check();
            $controller = new ReportController();
            
            if ($method === 'GET' && count($segments) === 2 && $segments[1] === 'chart-data') {
                $controller->getChartData();
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'API endpoint not found']);
            }
        }
        // Route API Notifications
        elseif ($segments[0] === 'notifications') {
            AuthMiddleware::check();
            
            if ($method === 'GET') {
                $currentUser = AuthMiddleware::getCurrentUser();
                $limit = min((int)($_GET['limit'] ?? 20), 50);
                $unreadOnly = !empty($_GET['unread_only']);
                
                $db = Database::getInstance();
                
                $whereClause = "WHERE user_id = ?";
                $params = [$currentUser['id']];
                
                if ($unreadOnly) {
                    $whereClause .= " AND is_read = 0";
                }
                
                $notifications = $db->fetchAll(
                    "SELECT * FROM notifications 
                     $whereClause 
                     ORDER BY created_at DESC 
                     LIMIT ?",
                    array_merge($params, [$limit])
                );
                
                // Conta le notifiche non lette
                $unreadCount = $db->fetch(
                    "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
                    [$currentUser['id']]
                )['count'] ?? 0;
                
                echo json_encode([
                    'success' => true,
                    'data' => $notifications,
                    'unread_count' => (int)$unreadCount
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'API endpoint not found']);
            }
        }
        // Route API Test
        elseif ($segments[0] === 'test') {
            AuthMiddleware::check();
            echo json_encode([
                'status' => 'success',
                'message' => 'API is working',
                'timestamp' => date('Y-m-d H:i:s'),
                'user' => AuthMiddleware::getCurrentUser()
            ]);
        }
        else {
            error_log("API Endpoint not found: $method $path - Segments: " . implode(', ', $segments));
            http_response_code(404);
            echo json_encode([
                'error' => 'API endpoint not found',
                'method' => $method,
                'path' => $path,
                'segments' => $segments,
                'debug' => "No matching route for $method $path"
            ]);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        error_log("API Error: " . $e->getMessage() . " in " . $e->getFile() . " line " . $e->getLine());
        
        $errorResponse = ['error' => $e->getMessage()];
        
        // In modalità debug, aggiungi stack trace
        if (isset($_GET['debug'])) {
            $errorResponse['debug'] = [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
        }
        
        echo json_encode($errorResponse);
    }
}

/**
 * Classe Router semplice per gestire le route
 */
class Router 
{
    private $routes = [];
    private $config;

    public function __construct() 
    {
        $this->config = require CONFIG_PATH . '/config.php';
    }

    /**
     * Aggiunge una route GET
     */
    public function get(string $path, callable $handler): void 
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Aggiunge una route POST
     */
    public function post(string $path, callable $handler): void 
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Aggiunge una route PUT
     */
    public function put(string $path, callable $handler): void 
    {
        $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Aggiunge una route PATCH
     */
    public function patch(string $path, callable $handler): void 
    {
        $this->addRoute('PATCH', $path, $handler);
    }

    /**
     * Aggiunge una route DELETE
     */
    public function delete(string $path, callable $handler): void 
    {
        $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Aggiunge una route per qualsiasi metodo
     */
    private function addRoute(string $method, string $path, callable $handler): void 
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }

    /**
     * Esegue il routing
     */
    public function run(): void 
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Rimuovi trailing slash (eccetto per root)
        if ($uri !== '/' && substr($uri, -1) === '/') {
            $uri = rtrim($uri, '/');
        }

        foreach ($this->routes as $route) {
            if ($this->matchRoute($route, $method, $uri)) {
                try {
                    call_user_func($route['handler']);
                    return;
                } catch (Exception $e) {
                    $this->handleError($e);
                    return;
                }
            }
        }

        // Nessuna route trovata
        $this->show404();
    }

    /**
     * Controlla se una route corrisponde
     */
    private function matchRoute(array $route, string $method, string $uri): bool 
    {
        if ($route['method'] !== $method) {
            return false;
        }

        // Conversione pattern route in regex
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route['path']);
        $pattern = '#^' . $pattern . '$#';

        return preg_match($pattern, $uri);
    }

    /**
     * Gestisce gli errori
     */
    private function handleError(Exception $e): void 
    {
        error_log("Router Error: " . $e->getMessage());
        
        if ($this->config['debug']) {
            echo "<h1>Errore</h1>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        } else {
            $this->show500();
        }
    }

    /**
     * Mostra pagina 404
     */
    private function show404(): void 
    {
        http_response_code(404);
        echo "<h1>404 - Pagina non trovata</h1>";
        echo "<p>La pagina richiesta non esiste.</p>";
        echo "<a href='/'>Torna alla home</a>";
    }

    /**
     * Mostra pagina 500
     */
    private function show500(): void 
    {
        http_response_code(500);
        echo "<h1>500 - Errore interno del server</h1>";
        echo "<p>Si è verificato un errore. Riprova più tardi.</p>";
    }
}

// Inizializza il router
$router = new Router();

// Carica le dipendenze per le route web (SecurityMiddleware già caricato sopra)
require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/TestCaseController.php';
require_once __DIR__ . '/../src/controllers/ProjectController.php';
require_once __DIR__ . '/../src/controllers/UserController.php';
require_once __DIR__ . '/../src/controllers/ReportController.php';
require_once __DIR__ . '/../src/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../src/middleware/RoleMiddleware.php';

// ================================
// DEFINIZIONE DELLE ROUTES WEB
// ================================

// === ROUTES DI AUTENTICAZIONE ===
$router->get('/', function() {
    // Session already started by SecurityMiddleware
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        header("Location: /dashboard");
    } else {
        header("Location: /auth/login");
    }
    exit;
});

$router->get('/auth/login', function() {
    AuthMiddleware::guest();
    $auth = new AuthController();
    $auth->showLogin();
});

$router->post('/auth/login', function() {
    AuthMiddleware::guest();
    $auth = new AuthController();
    $auth->processLogin();
});

$router->get('/auth/logout', function() {
    AuthMiddleware::logout();
});

$router->get('/auth/register', function() {
    AuthMiddleware::guest();
    $auth = new AuthController();
    $auth->showRegister();
});

$router->post('/auth/register', function() {
    AuthMiddleware::guest();
    $auth = new AuthController();
    $auth->processRegister();
});

// === DASHBOARD ===
$router->get('/dashboard', function() {
    AuthMiddleware::check();
    
    $user = AuthMiddleware::getCurrentUser();
    $db = Database::getInstance();
    
    // Statistiche progetti
    if ($user['role'] === 'admin') {
        $totalProjects = $db->fetch("SELECT COUNT(*) as count FROM projects")['count'] ?? 0;
        $activeProjects = $db->fetch("SELECT COUNT(*) as count FROM projects WHERE status = 'active'")['count'] ?? 0;
        $recentProjects = $db->fetchAll("SELECT * FROM projects ORDER BY created_at DESC LIMIT 5");
    } else {
        // Query corretta: progetti dove l'utente è owner O membro
        $userProjectsQuery = "
            SELECT COUNT(DISTINCT p.id) as count 
            FROM projects p 
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE p.owner_id = ? OR pm.user_id = ?
        ";
        $totalProjects = $db->fetch($userProjectsQuery, [$user['id'], $user['id']])['count'] ?? 0;
        
        $activeProjectsQuery = "
            SELECT COUNT(DISTINCT p.id) as count 
            FROM projects p 
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE (p.owner_id = ? OR pm.user_id = ?) AND p.status = 'active'
        ";
        $activeProjects = $db->fetch($activeProjectsQuery, [$user['id'], $user['id']])['count'] ?? 0;
        
        $recentProjectsQuery = "
            SELECT DISTINCT p.*, 
                   CASE WHEN p.owner_id = ? THEN 'owner' ELSE 'member' END as user_role
            FROM projects p 
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE p.owner_id = ? OR pm.user_id = ? 
            ORDER BY p.created_at DESC LIMIT 5
        ";
        $recentProjects = $db->fetchAll($recentProjectsQuery, [$user['id'], $user['id'], $user['id']]);
    }
    
    // Statistiche test cases
    if ($user['role'] === 'admin') {
        $totalTestCases = $db->fetch("SELECT COUNT(*) as count FROM test_cases")['count'] ?? 0;
        $passedTests = $db->fetch("SELECT COUNT(*) as count FROM test_cases WHERE test_status = 'passed'")['count'] ?? 0;
        $failedTests = $db->fetch("SELECT COUNT(*) as count FROM test_cases WHERE test_status = 'failed'")['count'] ?? 0;
        $pendingTests = $db->fetch("SELECT COUNT(*) as count FROM test_cases WHERE test_status IN ('not_started', 'in_progress')")['count'] ?? 0;
        
        // Test cases recenti
        $recentTestCases = $db->fetchAll("
            SELECT tc.*, p.name as project_name, u.username as assigned_user
            FROM test_cases tc
            LEFT JOIN projects p ON tc.project_id = p.id
            LEFT JOIN users u ON tc.assigned_to = u.id
            ORDER BY tc.created_at DESC LIMIT 8
        ");
    } else {
        // Query corretta: test cases dei progetti dove l'utente è owner O membro
        $userTestCasesQuery = "
            SELECT COUNT(DISTINCT tc.id) as count 
            FROM test_cases tc 
            JOIN projects p ON tc.project_id = p.id
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE p.owner_id = ? OR pm.user_id = ?
        ";
        $totalTestCases = $db->fetch($userTestCasesQuery, [$user['id'], $user['id']])['count'] ?? 0;
        
        $passedTestsQuery = "
            SELECT COUNT(DISTINCT tc.id) as count 
            FROM test_cases tc 
            JOIN projects p ON tc.project_id = p.id
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE (p.owner_id = ? OR pm.user_id = ?) AND tc.test_status = 'passed'
        ";
        $passedTests = $db->fetch($passedTestsQuery, [$user['id'], $user['id']])['count'] ?? 0;
        
        $failedTestsQuery = "
            SELECT COUNT(DISTINCT tc.id) as count 
            FROM test_cases tc 
            JOIN projects p ON tc.project_id = p.id
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE (p.owner_id = ? OR pm.user_id = ?) AND tc.test_status = 'failed'
        ";
        $failedTests = $db->fetch($failedTestsQuery, [$user['id'], $user['id']])['count'] ?? 0;
        
        $pendingTestsQuery = "
            SELECT COUNT(DISTINCT tc.id) as count 
            FROM test_cases tc 
            JOIN projects p ON tc.project_id = p.id
            LEFT JOIN project_members pm ON p.id = pm.project_id 
            WHERE (p.owner_id = ? OR pm.user_id = ?) AND tc.test_status IN ('not_started', 'in_progress')
        ";
        $pendingTests = $db->fetch($pendingTestsQuery, [$user['id'], $user['id']])['count'] ?? 0;
        
        // Test cases recenti per l'utente
        $recentTestCasesQuery = "
            SELECT DISTINCT tc.*, p.name as project_name, u.username as assigned_user
            FROM test_cases tc
            JOIN projects p ON tc.project_id = p.id
            LEFT JOIN project_members pm ON p.id = pm.project_id
            LEFT JOIN users u ON tc.assigned_to = u.id
            WHERE p.owner_id = ? OR pm.user_id = ?
            ORDER BY tc.created_at DESC LIMIT 8
        ";
        $recentTestCases = $db->fetchAll($recentTestCasesQuery, [$user['id'], $user['id']]);
    }
    
    // Debug: mostra i valori per verificare
    if (isset($_GET['debug'])) {
        echo "<pre>Debug Dashboard:\n";
        echo "User ID: " . $user['id'] . "\n";
        echo "User Role: " . $user['role'] . "\n";
        echo "Total Projects: " . $totalProjects . "\n";
        echo "Active Projects: " . $activeProjects . "\n";
        echo "Total Test Cases: " . $totalTestCases . "\n";
        echo "Passed Tests: " . $passedTests . "\n";
        echo "Failed Tests: " . $failedTests . "\n";
        echo "Pending Tests: " . $pendingTests . "\n";
        echo "Recent Projects: " . count($recentProjects) . "\n";
        echo "Recent Test Cases: " . count($recentTestCases) . "\n";
        echo "</pre>";
    }
    
    include VIEWS_PATH . '/layouts/header.php';
    ?>
    <div class="min-h-screen bg-gray-50">
        <!-- Navbar -->
        <nav class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-tasks text-blue-600 text-xl"></i>
                            <span class="ml-2 text-xl font-bold text-gray-900">Majorbit Area testing</span>
                        </div>
                        
                        <!-- Navigation menu -->
                        <div class="hidden md:ml-10 md:flex md:space-x-8">
                            <a href="/dashboard" class="text-blue-600 border-b-2 border-blue-600 px-1 pt-1 text-sm font-medium">Dashboard</a>
                            <a href="/projects" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Progetti</a>
                            <a href="/test-cases" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Test Cases</a>
                            <a href="/reports" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Report</a>
                            <?php if ($user['role'] === 'admin'): ?>
                                <a href="/users" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Utenti</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-700">Ciao, <strong><?= htmlspecialchars($user['username']) ?></strong></span>
                        <span class="text-sm text-gray-500 capitalize"><?= htmlspecialchars($user['role']) ?></span>
                        <a href="/auth/logout" class="text-red-600 hover:text-red-800 text-sm">
                            <i class="fas fa-sign-out-alt mr-1"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Content -->
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="px-4 py-6 sm:px-0">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-tachometer-alt mr-3 text-blue-600"></i>
                        Dashboard
                    </h1>
                    <p class="mt-2 text-gray-600">Panoramica generale dei tuoi progetti di testing</p>
                </div>
                
                <!-- Statistiche rapide -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <!-- Progetti -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-project-diagram text-blue-600"></i>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Progetti</dt>
                                        <dd class="text-2xl font-bold text-gray-900"><?= $totalProjects ?></dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-5 py-3">
                            <div class="text-sm">
                                <span class="font-medium text-green-600"><?= $activeProjects ?></span>
                                <span class="text-gray-500"> attivi</span>
                            </div>
                        </div>
                    </div>

                    <!-- Test Cases Totali -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-tasks text-purple-600"></i>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Test Cases</dt>
                                        <dd class="text-2xl font-bold text-gray-900"><?= $totalTestCases ?></dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-5 py-3">
                            <div class="text-sm">
                                <span class="font-medium text-orange-600"><?= $pendingTests ?></span>
                                <span class="text-gray-500"> in sospeso</span>
                            </div>
                        </div>
                    </div>

                    <!-- Test Passed -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-check-circle text-green-600"></i>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Successi</dt>
                                        <dd class="text-2xl font-bold text-gray-900"><?= $passedTests ?></dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-5 py-3">
                            <div class="text-sm">
                                <span class="font-medium text-green-600">
                                    <?= $totalTestCases > 0 ? round(($passedTests / $totalTestCases) * 100, 1) : 0 ?>%
                                </span>
                                <span class="text-gray-500"> success rate</span>
                            </div>
                        </div>
                    </div>

                    <!-- Test Failed -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-times-circle text-red-600"></i>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Fallimenti</dt>
                                        <dd class="text-2xl font-bold text-gray-900"><?= $failedTests ?></dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-5 py-3">
                            <div class="text-sm">
                                <span class="font-medium text-red-600">
                                    <?= $totalTestCases > 0 ? round(($failedTests / $totalTestCases) * 100, 1) : 0 ?>%
                                </span>
                                <span class="text-gray-500"> failure rate</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grid con progetti recenti e test cases -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Progetti recenti -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    <i class="fas fa-folder-open mr-2 text-blue-600"></i>
                                    Progetti Recenti
                                </h3>
                                <a href="/projects" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    Vedi tutti →
                                </a>
                            </div>
                        </div>
                        <div class="p-6">
                            <?php if (!empty($recentProjects)): ?>
                                <div class="space-y-4">
                                    <?php foreach ($recentProjects as $project): ?>
                                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                    <i class="fas fa-project-diagram text-blue-600 text-sm"></i>
                                                </div>
                                                <div>
                                                    <h4 class="text-sm font-medium text-gray-900"><?= htmlspecialchars($project['name']) ?></h4>
                                                    <p class="text-xs text-gray-500"><?= date('d/m/Y', strtotime($project['created_at'])) ?></p>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <span class="px-2 py-1 text-xs font-medium rounded-full <?= $project['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                                    <?= ucfirst($project['status']) ?>
                                                </span>
                                                <a href="/projects/<?= $project['id'] ?>/kanban" class="text-blue-600 hover:text-blue-800">
                                                    <i class="fas fa-external-link-alt text-xs"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-8">
                                    <i class="fas fa-folder-plus text-gray-300 text-3xl mb-3"></i>
                                    <p class="text-gray-500 text-sm">Nessun progetto ancora creato</p>
                                    <?php if (in_array($user['role'], ['admin', 'project_manager'])): ?>
                                        <a href="/projects/create" class="mt-2 inline-flex items-center text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            <i class="fas fa-plus mr-1"></i>
                                            Crea il primo progetto
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Test Cases recenti -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    <i class="fas fa-clipboard-list mr-2 text-purple-600"></i>
                                    Test Cases Recenti
                                </h3>
                                <a href="/test-cases" class="text-purple-600 hover:text-purple-800 text-sm font-medium">
                                    Vedi tutti →
                                </a>
                            </div>
                        </div>
                        <div class="p-6">
                            <?php if (!empty($recentTestCases)): ?>
                                <div class="space-y-3">
                                    <?php foreach ($recentTestCases as $testCase): ?>
                                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3 <?php
                                                    switch($testCase['test_status']) {
                                                        case 'passed': echo 'bg-green-100'; break;
                                                        case 'failed': echo 'bg-red-100'; break;
                                                        case 'in_progress': echo 'bg-yellow-100'; break;
                                                        default: echo 'bg-gray-100';
                                                    }
                                                ?>">
                                                    <i class="fas <?php
                                                        switch($testCase['test_status']) {
                                                            case 'passed': echo 'fa-check text-green-600'; break;
                                                            case 'failed': echo 'fa-times text-red-600'; break;
                                                            case 'in_progress': echo 'fa-clock text-yellow-600'; break;
                                                            default: echo 'fa-circle text-gray-600';
                                                        }
                                                    ?> text-sm"></i>
                                                </div>
                                                <div>
                                                    <h4 class="text-sm font-medium text-gray-900"><?= htmlspecialchars(substr($testCase['title'], 0, 30)) ?><?= strlen($testCase['title']) > 30 ? '...' : '' ?></h4>
                                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($testCase['project_name'] ?? 'N/A') ?></p>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <span class="px-2 py-1 text-xs font-medium rounded-full <?php
                                                    switch($testCase['test_status']) {
                                                        case 'passed': echo 'bg-green-100 text-green-800'; break;
                                                        case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                        case 'in_progress': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        default: echo 'bg-gray-100 text-gray-800';
                                                    }
                                                ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $testCase['test_status'])) ?>
                                                </span>
                                                <a href="/test-cases/<?= $testCase['id'] ?>" class="text-purple-600 hover:text-purple-800">
                                                    <i class="fas fa-external-link-alt text-xs"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-8">
                                    <i class="fas fa-clipboard-check text-gray-300 text-3xl mb-3"></i>
                                    <p class="text-gray-500 text-sm">Nessun test case ancora creato</p>
                                    <a href="/test-cases/create" class="mt-2 inline-flex items-center text-purple-600 hover:text-purple-800 text-sm font-medium">
                                        <i class="fas fa-plus mr-1"></i>
                                        Crea il primo test case
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Azioni rapide -->
                <div class="mt-8 bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-bolt mr-2 text-yellow-600"></i>
                            Azioni Rapide
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <?php if (in_array($user['role'], ['admin', 'project_manager'])): ?>
                                <a href="/projects/create" class="group flex items-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                                    <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-4">
                                        <i class="fas fa-plus text-white"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-medium text-gray-900 group-hover:text-blue-800">Nuovo Progetto</h4>
                                        <p class="text-xs text-gray-500">Crea un nuovo progetto di testing</p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            
                            <a href="/test-cases/create" class="group flex items-center p-4 bg-green-50 hover:bg-green-100 rounded-lg transition-colors">
                                <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-4">
                                    <i class="fas fa-clipboard-list text-white"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-medium text-gray-900 group-hover:text-green-800">Nuovo Test Case</h4>
                                    <p class="text-xs text-gray-500">Aggiungi un test case ai progetti</p>
                                </div>
                            </a>
                            
                            <a href="/reports" class="group flex items-center p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors">
                                <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-4">
                                    <i class="fas fa-chart-line text-white"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-medium text-gray-900 group-hover:text-purple-800">Visualizza Report</h4>
                                    <p class="text-xs text-gray-500">Analizza le performance di testing</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    include VIEWS_PATH . '/layouts/footer.php';
});

// === ROUTES UTENTI ===
$router->get('/users', function() {
    AuthMiddleware::check();
    $userController = new UserController();
    $userController->index();
});

$router->get('/users/create', function() {
    AuthMiddleware::check();
    $userController = new UserController();
    $userController->create();
});

$router->post('/users', function() {
    AuthMiddleware::check();
    $userController = new UserController();
    $userController->store();
});

$router->get('/users/{id}/edit', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $userController = new UserController();
    $userController->edit($id);
});

$router->post('/users/{id}', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $userController = new UserController();
    $userController->update($id);
});

$router->post('/users/{id}/delete', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $userController = new UserController();
    $userController->delete($id);
});

// === ROUTES PROGETTI ===
$router->get('/projects', function() {
    AuthMiddleware::check();
    $projectController = new ProjectController();
    $projectController->index();
});

$router->get('/projects/create', function() {
    AuthMiddleware::check();
    $projectController = new ProjectController();
    $projectController->create();
});

$router->post('/projects', function() {
    AuthMiddleware::check();
    $projectController = new ProjectController();
    $projectController->store();
});

$router->get('/projects/{id}', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->show($id);
});

$router->get('/projects/{id}/edit', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->edit($id);
});

$router->post('/projects/{id}', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->update($id);
});

$router->get('/projects/{id}/kanban', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->kanban($id);
});

$router->post('/projects/{id}/delete', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->delete($id);
});

// === ROUTES GESTIONE MEMBRI PROGETTI ===
$router->get('/projects/{id}/members', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->manageMembers($id);
});

$router->post('/projects/{id}/members/add', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->addMember($id);
});

$router->post('/projects/{id}/members/remove', function() {
    AuthMiddleware::check();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $projectController = new ProjectController();
    $projectController->removeMember($id);
});

// === ROUTES REPORTS ===
$router->get('/reports', function() {
    AuthMiddleware::check();
    $reportController = new ReportController();
    $reportController->index();
});

$router->get('/reports/project/{id}', function() {
    AuthMiddleware::check();
    $reportController = new ReportController();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[2];
    $reportController->projectReport($id);
});

// === ROUTES TEST CASES ===
$router->get('/test-cases', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $testCaseController->index();
});

$router->get('/test-cases/create', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $testCaseController->createView();
});

// Import routes - must be before {id} routes
$router->get('/test-cases/import', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $testCaseController->import();
});

$router->post('/test-cases/import', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $testCaseController->processImport();
});

$router->get('/test-cases/template', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $testCaseController->downloadTemplate();
});

$router->get('/test-cases/{id}', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $testCaseController->show($id);
});

$router->get('/test-cases/{id}/edit', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $testCaseController->editView($id);
});

$router->post('/test-cases/store', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $testCaseController->store();
});

$router->post('/test-cases/{id}/update', function() {
    AuthMiddleware::check();
    $testCaseController = new TestCaseController();
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($uri, '/'));
    $id = (int)$segments[1];
    $testCaseController->updateFromWeb($id);
});

// === ROUTE DI TEST (solo per sviluppo) ===
$router->get('/test', function() {
    echo "<h1>Test Page</h1>";
    echo "<p>Il router funziona correttamente!</p>";
    echo "<p>Timestamp: " . date('Y-m-d H:i:s') . "</p>";
    echo "<a href='/auth/login'>Vai al Login</a>";
});

// Esegui il routing
$router->run();