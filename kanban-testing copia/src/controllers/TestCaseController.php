<?php

/**
 * TestCaseController - VERSIONE COMPLETA E CORRETTA
 * Gestisce le operazioni sui test cases (API e Views)
 */
class TestCaseController 
{
    private $auth;
    private $config;
    private $db;

    public function __construct() 
    {
        $this->auth = new AuthController();
        $this->config = require CONFIG_PATH . '/config.php';
        $this->db = Database::getInstance();
    }

    // ================================
    // METODI PER LE VISTE (WEB)
    // ================================

    /**
     * Mostra la lista di tutti i test cases
     */
    public function index(): void 
    {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        // Ottieni progetti accessibili all'utente
        if ($currentUser->isAdmin()) {
            $projects = Project::getAll();
        } else {
            $projects = Project::getByUser($currentUser->id);
        }
        
        // Ottieni filtri
        $filters = [];
        $selectedProjectId = (int)($_GET['project'] ?? 0);
        if ($selectedProjectId) {
            $filters['project_id'] = $selectedProjectId;
        }
        if (!empty($_GET['priority'])) {
            $filters['priority'] = $_GET['priority'];
        }
        if (!empty($_GET['status'])) {
            $filters['test_status'] = $_GET['status'];
        }
        if (!empty($_GET['assigned'])) {
            if ($_GET['assigned'] === 'me') {
                $filters['assigned_to'] = $currentUser->id;
            } else {
                $filters['assigned_to'] = (int)$_GET['assigned'];
            }
        }
        
        // Ottieni test cases
        $testCases = [];
        if ($selectedProjectId) {
            $testCases = TestCase::getByProject($selectedProjectId, $filters);
        } elseif ($currentUser->isAdmin()) {
            // Admin può vedere tutti i test cases
            $testCases = $this->getAllTestCases($filters);
        } else {
            // Altri utenti vedono solo i test cases dei loro progetti
            foreach ($projects as $project) {
                $projectTestCases = TestCase::getByProject($project->id, $filters);
                $testCases = array_merge($testCases, $projectTestCases);
            }
        }
        
        $this->render('test-cases/index', [
            'title' => 'Test Cases - ' . $this->config['app_name'],
            'testCases' => $testCases,
            'projects' => $projects,
            'currentUser' => $currentUser,
            'filters' => $filters,
            'selectedProjectId' => $selectedProjectId
        ]);
    }

    /**
     * Mostra il form per creare un nuovo test case
     */
    public function createView(): void 
    {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        // Ottieni progetti accessibili
        if ($currentUser->isAdmin()) {
            $projects = Project::getAll();
        } else {
            $projects = Project::getByUser($currentUser->id);
        }
        
        if (empty($projects)) {
            $_SESSION['error'] = 'Non hai accesso a nessun progetto per creare test cases';
            $this->redirect('/test-cases');
            return;
        }
        
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        $this->render('test-cases/create', [
            'title' => 'Nuovo Test Case - ' . $this->config['app_name'],
            'projects' => $projects,
            'currentUser' => $currentUser,
            'error' => $error,
            'success' => $success
        ]);
    }

    /**
     * Salva un nuovo test case (da form web)
     */
    public function store(): void 
    {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Metodo non consentito';
            $this->redirect('/test-cases/create');
            return;
        }
        
        // Verifica CSRF token se presente
        if (isset($_SESSION['csrf_token']) && $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $_SESSION['error'] = 'Token di sicurezza non valido';
            $this->redirect('/test-cases/create');
            return;
        }
        
        $projectId = (int)($_POST['project_id'] ?? 0);
        
        if (!$projectId) {
            $_SESSION['error'] = 'Progetto richiesto';
            $this->redirect('/test-cases/create');
            return;
        }
        
        // Verifica accesso al progetto
        $project = Project::findById($projectId);
        if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
            $_SESSION['error'] = 'Accesso negato al progetto';
            $this->redirect('/test-cases/create');
            return;
        }
        
        // Prepara dati
        $data = [
            'project_id' => $projectId,
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'priority' => $_POST['priority'] ?? 'medium',
            'test_status' => $_POST['test_status'] ?? 'not_started',
            'assigned_to' => !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null,
            'created_by' => $currentUser->id,
            'tags' => trim($_POST['tags'] ?? ''),
            'estimated_hours' => !empty($_POST['estimated_hours']) ? (float)$_POST['estimated_hours'] : null,
            'actual_hours' => !empty($_POST['actual_hours']) ? (float)$_POST['actual_hours'] : null
        ];
        
        // Validazione
        $errors = $this->validateTestCase($data);
        if (!empty($errors)) {
            $_SESSION['error'] = implode(', ', $errors);
            $this->redirect('/test-cases/create');
            return;
        }
        
        try {
            $testCase = TestCase::create($data);
            
            if ($testCase) {
                // Log azione
               if (class_exists('AuditLog')) {
                AuditLog::logTestCase($currentUser->id, 'create', $testCase->id, "Test case creato: {$data['title']}");
            }
            
            $_SESSION['success'] = 'Test case creato con successo';
            $this->redirect('/test-cases/' . $testCase->id);
        } else {
            $_SESSION['error'] = 'Errore nella creazione del test case';
            $this->redirect('/test-cases/create');
        }
        
    } catch (Exception $e) {
        error_log("Error creating test case: " . $e->getMessage());
        $_SESSION['error'] = 'Errore interno del server';
        $this->redirect('/test-cases/create');
    }
}

/**
 * Mostra i dettagli di un test case
 */
public function show(int $id): void 
{
    $this->auth->requireAuth();
    $currentUser = $this->auth->getCurrentUser();
    
    $testCase = TestCase::findById($id);
    if (!$testCase) {
        $_SESSION['error'] = 'Test case non trovato';
        $this->redirect('/test-cases');
        return;
    }
    
    // Verifica accesso
    $project = Project::findById($testCase->project_id);
    if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
        $_SESSION['error'] = 'Accesso negato';
        $this->redirect('/test-cases');
        return;
    }
    
    $this->render('test-cases/show', [
        'title' => $testCase->title . ' - ' . $this->config['app_name'],
        'testCase' => $testCase,
        'project' => $project,
        'currentUser' => $currentUser,
        'canEdit' => $currentUser->isAdmin() || $testCase->created_by == $currentUser->id || $testCase->assigned_to == $currentUser->id
    ]);
}

/**
 * Mostra il form per modificare un test case
 */
public function editView(int $id): void 
{
    $this->auth->requireAuth();
    $currentUser = $this->auth->getCurrentUser();
    
    $testCase = TestCase::findById($id);
    if (!$testCase) {
        $_SESSION['error'] = 'Test case non trovato';
        $this->redirect('/test-cases');
        return;
    }
    
    // Verifica accesso
    $project = Project::findById($testCase->project_id);
    if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
        $_SESSION['error'] = 'Accesso negato';
        $this->redirect('/test-cases');
        return;
    }
    
    // Solo admin, creatore o assegnato possono modificare
    if (!$currentUser->isAdmin() && $testCase->created_by != $currentUser->id && $testCase->assigned_to != $currentUser->id) {
        $_SESSION['error'] = 'Non hai i permessi per modificare questo test case';
        $this->redirect('/test-cases/' . $id);
        return;
    }
    
    // Ottieni membri del progetto per assegnazione
    $projectMembers = $project->getMembers();
    
    $error = $_SESSION['error'] ?? null;
    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['error'], $_SESSION['success']);
    
    $this->render('test-cases/edit', [
        'title' => 'Modifica ' . $testCase->title . ' - ' . $this->config['app_name'],
        'testCase' => $testCase,
        'project' => $project,
        'projectMembers' => $projectMembers,
        'currentUser' => $currentUser,
        'error' => $error,
        'success' => $success
    ]);
}

/**
 * Aggiorna un test case (da form web)
 */
public function updateFromWeb(int $id): void 
{
    $this->auth->requireAuth();
    $currentUser = $this->auth->getCurrentUser();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['error'] = 'Metodo non consentito';
        $this->redirect('/test-cases/' . $id . '/edit');
        return;
    }
    
    $testCase = TestCase::findById($id);
    if (!$testCase) {
        $_SESSION['error'] = 'Test case non trovato';
        $this->redirect('/test-cases');
        return;
    }
    
    // Verifica accesso
    $project = Project::findById($testCase->project_id);
    if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
        $_SESSION['error'] = 'Accesso negato';
        $this->redirect('/test-cases');
        return;
    }
    
    // Verifica CSRF token se presente
    if (isset($_SESSION['csrf_token']) && $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = 'Token di sicurezza non valido';
        $this->redirect('/test-cases/' . $id . '/edit');
        return;
    }
    
    // Prepara dati per aggiornamento
    $updateData = [];
    $allowedFields = ['title', 'description', 'priority', 'assigned_to', 'test_status', 'tags', 'estimated_hours', 'actual_hours'];
    
    foreach ($allowedFields as $field) {
        if (isset($_POST[$field])) {
            $updateData[$field] = $_POST[$field];
        }
    }
    
    if (empty($updateData)) {
        $_SESSION['error'] = 'Nessun dato da aggiornare';
        $this->redirect('/test-cases/' . $id . '/edit');
        return;
    }
    
    // Validazione
    $errors = $this->validateTestCase($updateData, true);
    if (!empty($errors)) {
        $_SESSION['error'] = implode(', ', $errors);
        $this->redirect('/test-cases/' . $id . '/edit');
        return;
    }
    
    try {
        $updated = $testCase->update($updateData);
        
        if ($updated) {
            // Log azione
            if (class_exists('AuditLog')) {
                AuditLog::logTestCase($currentUser->id, 'update', $id, "Test case aggiornato: {$testCase->title}");
            }
            
            $_SESSION['success'] = 'Test case aggiornato con successo';
            $this->redirect('/test-cases/' . $id);
        } else {
            $_SESSION['error'] = 'Nessuna modifica effettuata';
            $this->redirect('/test-cases/' . $id . '/edit');
        }
        
    } catch (Exception $e) {
        error_log("Error updating test case: " . $e->getMessage());
        $_SESSION['error'] = 'Errore interno del server';
        $this->redirect('/test-cases/' . $id . '/edit');
    }
}

// ================================
// METODI API (per AJAX/JSON)
// ================================

/**
 * API: Ottiene i test cases di un progetto raggruppati per colonna
 */
public function getByProject(): void 
{
    // Check if this is an API call or web call
    if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false || 
        strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        // API call - use AuthMiddleware
        $currentUser = AuthMiddleware::getCurrentUser();
        if (!$currentUser) {
            $this->jsonResponse(['error' => 'Authentication required'], 401);
            return;
        }
    } else {
        // Web call - use controller auth
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
    }
    
    $projectId = (int)($_GET['project_id'] ?? 0);
    
    if (!$projectId) {
        $this->jsonResponse(['error' => 'Project ID richiesto'], 400);
        return;
    }
    
    // Verifica accesso al progetto
    $project = Project::findById($projectId);
    
    // Handle different user formats (array for API, object for web)
    $userId = is_array($currentUser) ? $currentUser['id'] : $currentUser->id;
    $isAdmin = is_array($currentUser) ? ($currentUser['role'] === 'admin') : $currentUser->isAdmin();
    
    if (!$project || (!$isAdmin && !$project->isMember($userId))) {
        $this->jsonResponse(['error' => 'Accesso negato al progetto'], 403);
        return;
    }
    
    // Costruisci la query con JOIN per includere i nomi utente
    $sql = "SELECT tc.*, 
                   u.username as assignee_username, 
                   u.first_name as assignee_first_name, 
                   u.last_name as assignee_last_name,
                   kc.name as column_name,
                   kc.color as column_color
            FROM test_cases tc 
            LEFT JOIN users u ON tc.assigned_to = u.id 
            LEFT JOIN kanban_columns kc ON tc.column_id = kc.id
            WHERE tc.project_id = ?";
    
    $params = [$projectId];
    
    // Aggiungi filtri
    if (!empty($_GET['priority'])) {
        $sql .= " AND tc.priority = ?";
        $params[] = $_GET['priority'];
    }
    
    if (!empty($_GET['test_status'])) {
        $sql .= " AND tc.test_status = ?";
        $params[] = $_GET['test_status'];
    }
    
    if (!empty($_GET['assigned_to'])) {
        if ($_GET['assigned_to'] === 'me') {
            $sql .= " AND tc.assigned_to = ?";
            $params[] = $userId;
        } else {
            $sql .= " AND tc.assigned_to = ?";
            $params[] = (int)$_GET['assigned_to'];
        }
    }
    
    if (!empty($_GET['column_id'])) {
        $sql .= " AND tc.column_id = ?";
        $params[] = (int)$_GET['column_id'];
    }
    
    $sql .= " ORDER BY tc.created_at DESC";
    
    try {
        $testCasesData = $this->db->fetchAll($sql, $params);
        
        // Include steps data for each test case
        foreach ($testCasesData as &$testCaseData) {
            if ($testCaseData['id']) {
                $testCase = TestCase::findById($testCaseData['id']);
                if ($testCase) {
                    $testCaseData['steps'] = $testCase->getSteps();
                    $testCaseData['steps_stats'] = $testCase->getStepsStats();
                    $testCaseData['steps_progress'] = $testCase->getStepsProgress();
                }
            }
        }
        
        if (isset($_GET['column_id'])) {
            // Richiesta per una specifica colonna - restituisci array semplice
            $this->jsonResponse([
                'success' => true,
                'data' => $testCasesData
            ]);
        } else {
            // Richiesta per tutte le colonne - raggruppa per colonna
            $grouped = [];
            foreach ($testCasesData as $testCase) {
                $columnId = $testCase['column_id'] ?: 0;
                if (!isset($grouped[$columnId])) {
                    $grouped[$columnId] = [
                        'column' => [
                            'id' => $columnId,
                            'name' => $testCase['column_name'] ?: 'Senza colonna',
                            'color' => $testCase['column_color'] ?: '#gray'
                        ],
                        'test_cases' => []
                    ];
                }
                $grouped[$columnId]['test_cases'][] = $testCase;
            }
            
            $result = array_values($grouped);
            
            $this->jsonResponse([
                'success' => true,
                'data' => $result
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Error getting test cases: " . $e->getMessage());
        $this->jsonResponse(['error' => 'Errore nel recupero dei test cases'], 500);
    }
}
/**
 * API: Crea test case (compatibile con app.js)
 */
public function createFromApi(): array 
{
    try {
        error_log("createFromApi() started");
        
        // Unified authentication handling
        $currentUser = null;
        $isApiCall = (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) || 
                     strpos($_SERVER['REQUEST_URI'], '/api/') !== false;
        
        if ($isApiCall) {
            // API call - use AuthMiddleware
            try {
                $currentUser = AuthMiddleware::getCurrentUser();
                if (!$currentUser) {
                    return ['success' => false, 'error' => 'Authentication required'];
                }
            } catch (Exception $e) {
                return ['success' => false, 'error' => 'Authentication failed: ' . $e->getMessage()];
            }
        } else {
            // Web call - use controller auth
            try {
                $this->auth->requireAuth();
                $currentUser = $this->auth->getCurrentUser();
            } catch (Exception $e) {
                return ['success' => false, 'error' => 'Authentication failed: ' . $e->getMessage()];
            }
        }
        
        // Leggi input - handle both JSON and form data
        $input = null;
        if ($isApiCall) {
            // JSON input for API calls
            $rawInput = file_get_contents('php://input');
            if ($rawInput) {
                $input = json_decode($rawInput, true);
            }
            if (!$input) {
                return ['success' => false, 'error' => 'Dati JSON non validi o mancanti'];
            }
        } else {
            // Form data for web calls
            $input = $_POST;
        }
        
        if (empty($input)) {
            return ['success' => false, 'error' => 'Nessun dato ricevuto'];
        }
        
        $projectId = (int)($input['project_id'] ?? 0);
        
        if (!$projectId) {
            return ['success' => false, 'error' => 'Project ID richiesto'];
        }
        
        // Verifica accesso al progetto
        $project = Project::findById($projectId);
        
        // Handle different user formats safely
        $userId = null;
        $isAdmin = false;
        
        if (is_array($currentUser)) {
            // AuthMiddleware returns array
            $userId = $currentUser['id'] ?? null;
            $isAdmin = ($currentUser['role'] ?? '') === 'admin';
        } elseif (is_object($currentUser)) {
            // AuthController returns object
            $userId = $currentUser->id ?? null;
            $isAdmin = method_exists($currentUser, 'isAdmin') ? $currentUser->isAdmin() : false;
        }
        
        if (!$userId) {
            return ['success' => false, 'error' => 'Invalid user data'];
        }
        
        if (!$project || (!$isAdmin && !$project->isMember($userId))) {
            return ['success' => false, 'error' => 'Accesso negato al progetto'];
        }
        
        // Prepara dati
        $data = [
            'project_id' => $projectId,
            'title' => trim($input['title'] ?? ''),
            'description' => trim($input['description'] ?? ''),
            'priority' => $input['priority'] ?? 'medium',
            'test_status' => $input['test_status'] ?? 'not_started',
            'assigned_to' => !empty($input['assigned_to']) ? (int)$input['assigned_to'] : null,
            'created_by' => $userId,
            'tags' => trim($input['tags'] ?? ''),
            'estimated_hours' => !empty($input['estimated_hours']) ? (float)$input['estimated_hours'] : null
        ];
        
        // Se non specificata la colonna, prendi la prima disponibile
        if (!empty($input['column_id'])) {
            $data['column_id'] = (int)$input['column_id'];
        } else {
            // Prendi la prima colonna del progetto
            $firstColumn = $this->db->fetch(
                "SELECT id FROM kanban_columns WHERE project_id = ? ORDER BY position ASC LIMIT 1",
                [$projectId]
            );
            if ($firstColumn) {
                $data['column_id'] = $firstColumn['id'];
            }
        }
        
        // Validazione
        $errors = $this->validateTestCase($data);
        if (!empty($errors)) {
            return ['success' => false, 'error' => implode(', ', $errors)];
        }
        
        // Crea test case with improved error handling
        try {
            $testCase = TestCase::create($data);
            
            if ($testCase && $testCase->id) {
                // Handle test steps if provided
                if (!empty($input['steps']) && is_array($input['steps'])) {
                    $testCase->setSteps($input['steps']);
                }
                
                // Log azione - handle both user formats
                if (class_exists('AuditLog')) {
                    $logUserId = is_array($currentUser) ? $currentUser['id'] : $currentUser->id;
                    AuditLog::logTestCase($logUserId, 'create', $testCase->id, "Test case creato: {$data['title']}");
                }
                
                return [
                    'success' => true,
                    'message' => 'Test case creato con successo',
                    'data' => $testCase->toArray()
                ];
            } else {
                return ['success' => false, 'error' => 'Errore nella creazione del test case: risultato nullo'];
            }
        } catch (Exception $createException) {
            error_log("TestCase creation failed: " . $createException->getMessage());
            return ['success' => false, 'error' => 'Errore nella creazione: ' . $createException->getMessage()];
        }
        
    } catch (Exception $e) {
        error_log("Error creating test case: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * API: Aggiorna test case (compatibile con app.js)
 */
/**
 * API: Aggiorna test case (compatibile con app.js)
 */
public function updateFromApi(int $id): array 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        $testCase = TestCase::findById($id);
        if (!$testCase) {
            return ['success' => false, 'error' => 'Test case non trovato'];
        }
        
        // Verifica accesso
        $project = Project::findById($testCase->project_id);
        if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
            return ['success' => false, 'error' => 'Accesso negato al progetto'];
        }
        
        // Leggi JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            return ['success' => false, 'error' => 'Dati JSON non validi'];
        }
        
        // Prepara dati per aggiornamento
        $updateData = [];
        $allowedFields = ['title', 'description', 'priority', 'assigned_to', 'test_status', 'tags', 'estimated_hours', 'actual_hours'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateData[$field] = $input[$field];
            }
        }
        
        if (empty($updateData)) {
            return ['success' => false, 'error' => 'Nessun dato da aggiornare'];
        }
        
        // Validazione
        $errors = $this->validateTestCase($updateData, true);
        if (!empty($errors)) {
            return ['success' => false, 'error' => implode(', ', $errors)];
        }
        
        $updated = $testCase->update($updateData);
        
        if ($updated) {
            // Handle test steps if provided
            if (!empty($input['steps']) && is_array($input['steps'])) {
                $testCase->setSteps($input['steps']);
            }
            
            // Log azione
            if (class_exists('AuditLog')) {
                AuditLog::logTestCase($currentUser->id, 'update', $id, "Test case aggiornato: {$testCase->title}");
            }
            
            // Ricarica il test case con i dati dell'utente assegnato
            $updatedTestCase = $this->db->fetch(
                "SELECT tc.*, u.username as assignee_username, u.first_name as assignee_first_name, u.last_name as assignee_last_name
                 FROM test_cases tc 
                 LEFT JOIN users u ON tc.assigned_to = u.id 
                 WHERE tc.id = ?", 
                [$id]
            );
            
            $updatedTestCase = $this->db->fetch(
                "SELECT tc.*, u.username as assignee_username, u.first_name as assignee_first_name, u.last_name as assignee_last_name
                 FROM test_cases tc 
                 LEFT JOIN users u ON tc.assigned_to = u.id 
                 WHERE tc.id = ?", 
                [$id]
            );
            
            return [
                'success' => true,
                'message' => 'Test case aggiornato con successo',
                'data' => $updatedTestCase
            ];
            
        } else {
            return ['success' => false, 'error' => 'Nessuna modifica effettuata'];
        }
        
    } catch (Exception $e) {
        error_log("Error updating test case: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * API: Elimina test case (compatibile con app.js)
 */
public function deleteFromApi(int $id): array 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        $testCase = TestCase::findById($id);
        if (!$testCase) {
            return ['success' => false, 'error' => 'Test case non trovato'];
        }
        
        // Verifica accesso
        $project = Project::findById($testCase->project_id);
        if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
            return ['success' => false, 'error' => 'Accesso negato al progetto'];
        }
        
        // Solo admin o creatore possono eliminare
        if (!$currentUser->isAdmin() && $testCase->created_by != $currentUser->id) {
            return ['success' => false, 'error' => 'Non hai i permessi per eliminare questo test case'];
        }
        
        $title = $testCase->title;
        $deleted = $testCase->delete();
        
        if ($deleted) {
            // Log azione
            if (class_exists('AuditLog')) {
                AuditLog::logTestCase($currentUser->id, 'delete', $id, "Test case eliminato: {$title}");
            }
            
            return [
                'success' => true,
                'message' => 'Test case eliminato con successo'
            ];
        } else {
            return ['success' => false, 'error' => 'Errore nell\'eliminazione'];
        }
        
    } catch (Exception $e) {
        error_log("Error deleting test case: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * API: Sposta test case (versione semplificata per debug)
 */
public function moveFromApi(int $id): array 
{
    try {
        error_log("moveFromApi called with ID: $id");
        
        // Verifica che siamo autenticati
        if (!isset($_SESSION['user_id'])) {
            return ['success' => false, 'error' => 'Non autenticato'];
        }
        
        $currentUserId = $_SESSION['user_id'];
        error_log("Current user ID: $currentUserId");
        
        // Leggi input (usa cache se disponibile per evitare double-parsing)
        if (isset($_SERVER['HTTP_RAW_POST_DATA'])) {
            $input = json_decode($_SERVER['HTTP_RAW_POST_DATA'], true);
        } else {
            $input = json_decode(file_get_contents('php://input'), true);
        }
        error_log("Input received: " . json_encode($input));
        
        if (!$input || !isset($input['column_id'])) {
            return ['success' => false, 'error' => 'column_id mancante'];
        }
        
        $newColumnId = (int)$input['column_id'];
        error_log("New column ID: $newColumnId");
        
        // Verifica che il test case esista
        $testCase = $this->db->fetch("SELECT * FROM test_cases WHERE id = ?", [$id]);
        if (!$testCase) {
            return ['success' => false, 'error' => 'Test case non trovato'];
        }
        
        error_log("Test case found: " . json_encode($testCase));
        
        // Verifica che la colonna esista e appartenga al progetto
        $column = $this->db->fetch(
            "SELECT * FROM kanban_columns WHERE id = ? AND project_id = ?",
            [$newColumnId, $testCase['project_id']]
        );
        
        if (!$column) {
            return ['success' => false, 'error' => 'Colonna non valida'];
        }
        
        error_log("Column found: " . json_encode($column));
        
        // Controllo preventivo: se il test case è già nella colonna di destinazione
        if ($testCase['column_id'] == $newColumnId) {
            return [
                'success' => true,
                'message' => 'Test case già nella colonna corretta',
                'data' => array_merge($testCase, ['assignee_username' => null]) // Placeholder per consistenza
            ];
        }
        
        // Update SOLO della column_id usando i metodi della classe Database
        $updateSql = "UPDATE test_cases SET column_id = ?, updated_at = datetime('now') WHERE id = ?";
        $updateParams = [$newColumnId, $id];
        
        error_log("Update SQL: $updateSql");
        error_log("Update params: " . json_encode($updateParams));
        
        // Usa il metodo execute della classe Database (restituisce numero righe affette)
        $rowsAffected = $this->db->execute($updateSql, $updateParams);
        
        error_log("Rows affected: $rowsAffected");
        
        if ($rowsAffected > 0) {
            // Ricarica il test case aggiornato per conferma
            $updatedTestCase = $this->db->fetch(
                "SELECT tc.*, u.username as assignee_username 
                 FROM test_cases tc 
                 LEFT JOIN users u ON tc.assigned_to = u.id 
                 WHERE tc.id = ?", 
                [$id]
            );
            
            return [
                'success' => true,
                'message' => 'Test case spostato con successo',
                'data' => $updatedTestCase
            ];
        } elseif ($rowsAffected === 0) {
            // Non è un errore - il test case è già nella colonna corretta
            $currentTestCase = $this->db->fetch(
                "SELECT tc.*, u.username as assignee_username 
                 FROM test_cases tc 
                 LEFT JOIN users u ON tc.assigned_to = u.id 
                 WHERE tc.id = ?", 
                [$id]
            );
            
            return [
                'success' => true,
                'message' => 'Test case già nella colonna corretta',
                'data' => $currentTestCase
            ];
        } else {
            return ['success' => false, 'error' => 'Errore nell\'aggiornamento database'];
        }
        
    } catch (Exception $e) {
        error_log("moveFromApi exception: " . $e->getMessage() . " on line " . $e->getLine());
        return ['success' => false, 'error' => 'Errore interno: ' . $e->getMessage()];
    }
}
/**
 * API: Ottieni test case per ID
 */
public function getById(int $id): ?array 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        $testCase = TestCase::findById($id);
        if (!$testCase) {
            return null;
        }
        
        // Verifica accesso
        $project = Project::findById($testCase->project_id);
        if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
            return null;
        }
        
        return $testCase->toArrayWithSteps();
        
    } catch (Exception $e) {
        error_log("Error getting test case: " . $e->getMessage());
        return null;
    }
}

/**
 * API: Ottieni tutti i test case per un utente
 */
public function getAllForUser(int $userId): array 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        // Ottieni progetti accessibili all'utente
        if ($currentUser->isAdmin()) {
            $projects = Project::getAll();
        } else {
            $projects = Project::getByUser($currentUser->id);
        }
        
        $projectIds = array_column($projects, 'id');
        
        if (empty($projectIds)) {
            return [];
        }
        
        $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
        
        $testCasesData = $this->db->fetchAll(
            "SELECT tc.*, u.username as assignee_username, u.first_name as assignee_first_name, u.last_name as assignee_last_name,
                    p.name as project_name, kc.name as column_name
             FROM test_cases tc 
             LEFT JOIN users u ON tc.assigned_to = u.id 
             LEFT JOIN projects p ON tc.project_id = p.id 
             LEFT JOIN kanban_columns kc ON tc.column_id = kc.id
             WHERE tc.project_id IN ($placeholders) 
             ORDER BY tc.created_at DESC",
            $projectIds
        );
        
        $testCases = [];
        foreach ($testCasesData as $testCaseData) {
            $testCaseObj = new TestCase();
            $testCases[] = $testCaseObj->mapFromArray($testCaseData)->toArray();
        }
        
        return $testCases;
        
    } catch (Exception $e) {
        error_log("Error getting user test cases: " . $e->getMessage());
        return [];
    }
}

/**
 * API: Ottieni statistiche (compatibile con app.js)
 */
public function getStatsForApi(?int $projectId = null): array 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        if ($projectId) {
            // Verifica accesso al progetto
            $project = Project::findById($projectId);
            if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
                return ['by_status' => [], 'by_priority' => [], 'total' => 0];
            }
            
            $whereClause = "WHERE tc.project_id = ?";
            $params = [$projectId];
        } else {
            // Statistiche per tutti i progetti accessibili
            if ($currentUser->isAdmin()) {
                $projects = Project::getAll();
            } else {
                $projects = Project::getByUser($currentUser->id);
            }
            
            $projectIds = array_column($projects, 'id');
            
            if (empty($projectIds)) {
                return ['by_status' => [], 'by_priority' => [], 'total' => 0];
            }
            
            $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
            $whereClause = "WHERE tc.project_id IN ($placeholders)";
            $params = $projectIds;
        }
        
        // Statistiche per status
        $statusStats = $this->db->fetchAll(
            "SELECT tc.test_status, COUNT(*) as count FROM test_cases tc $whereClause GROUP BY tc.test_status",
            $params
        );
        
        // Statistiche per priorità
        $priorityStats = $this->db->fetchAll(
            "SELECT tc.priority, COUNT(*) as count FROM test_cases tc $whereClause GROUP BY tc.priority",
            $params
        );
        
        // Totale
        $total = $this->db->fetch(
            "SELECT COUNT(*) as count FROM test_cases tc $whereClause",
            $params
        )['count'] ?? 0;
        
        return [
            'by_status' => $statusStats,
            'by_priority' => $priorityStats,
            'total' => (int)$total
        ];
        
    } catch (Exception $e) {
        error_log("Error getting test case stats: " . $e->getMessage());
        return ['by_status' => [], 'by_priority' => [], 'total' => 0];
    }
}

// ================================
// METODI API TRADIZIONALI (JSON response dirette)
// ================================

/**
 * API: Crea un nuovo test case (metodo tradizionale)
 */
public function create(): void 
{
    error_log("TestCaseController::create() called - Method: " . $_SERVER['REQUEST_METHOD']);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error_log("Method not allowed: " . $_SERVER['REQUEST_METHOD']);
        $this->jsonResponse(['error' => 'Metodo non consentito'], 405);
        return;
    }
    
    error_log("Calling createFromApi()");
    $result = $this->createFromApi();
    error_log("createFromApi() result: " . json_encode($result));
    
    $statusCode = $result['success'] ? 201 : 400;
    $this->jsonResponse($result, $statusCode);
}

/**
 * API: Aggiorna un test case (metodo tradizionale)
 */
public function update(int $id): void 
{
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'PATCH') {
        $this->jsonResponse(['error' => 'Metodo non consentito'], 405);
        return;
    }
    
    $result = $this->updateFromApi($id);
    $statusCode = $result['success'] ? 200 : 400;
    $this->jsonResponse($result, $statusCode);
}

/**
 * API: Sposta un test case (metodo tradizionale)
 */
public function move(int $id): void 
{
    if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
        $this->jsonResponse(['error' => 'Metodo non consentito'], 405);
        return;
    }
    
    $result = $this->moveFromApi($id);
    $statusCode = $result['success'] ? 200 : 400;
    $this->jsonResponse($result, $statusCode);
}

/**
 * API: Elimina un test case (metodo tradizionale)
 */
public function delete(int $id): void 
{
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        $this->jsonResponse(['error' => 'Metodo non consentito'], 405);
        return;
    }
    
    $result = $this->deleteFromApi($id);
    $statusCode = $result['success'] ? 200 : 400;
    $this->jsonResponse($result, $statusCode);
}

/**
 * API: Ottiene statistiche test cases per un progetto
 */
public function getStats(): void 
{
    $projectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;
    $stats = $this->getStatsForApi($projectId);
    
    $this->jsonResponse([
        'success' => true,
        'data' => $stats
    ]);
}

// ================================
// METODI HELPER PRIVATI
// ================================

/**
 * Determina lo status in base alla colonna
 */
private function getStatusFromColumn(int $columnId): string 
{
    $column = $this->db->fetch("SELECT name FROM kanban_columns WHERE id = ?", [$columnId]);
    
    if (!$column) {
        return 'not_started';
    }
    
    $columnName = strtolower(trim($column['name']));
    
    // Mappa SOLO ai valori permessi nell'ENUM: not_started, passed, failed, blocked
    switch ($columnName) {
        case 'to do':
        case 'todo':
        case 'backlog':
        case 'da fare':
        case 'not started':
            return 'not_started';
            
        case 'in progress':
        case 'doing':
        case 'development':
        case 'in corso':
        case 'testing':
        case 'review':
        case 'test':
            // ATTENZIONE: 'in_progress' non esiste nell'ENUM!
            // Usiamo 'not_started' per "work in progress"
            return 'not_started';
            
        case 'done':
        case 'completed':
        case 'fatto':
        case 'completato':
        case 'finished':
            return 'passed';
            
        case 'failed':
        case 'fallito':
        case 'error':
        case 'errore':
            return 'failed';
            
        case 'blocked':
        case 'bloccato':
        case 'waiting':
        case 'attesa':
            return 'blocked';
            
        default:
            return 'not_started';
    }
}

/**
 * Valida i dati del test case
 */
private function validateTestCase(array $data, bool $isUpdate = false): array 
{
    $errors = [];
    
    // Titolo obbligatorio solo se presente o se non è un update
    if (!$isUpdate || isset($data['title'])) {
        if (empty($data['title'])) {
            $errors[] = 'Il titolo è obbligatorio';
        } elseif (strlen($data['title']) < 3) {
            $errors[] = 'Il titolo deve essere di almeno 3 caratteri';
        } elseif (strlen($data['title']) > 255) {
            $errors[] = 'Il titolo non può superare i 255 caratteri';
        }
    }
    
    // Validazione priorità
    // Validazione priorità
    if (isset($data['priority'])) {
        $validPriorities = ['low', 'medium', 'high', 'critical'];
        if (!in_array($data['priority'], $validPriorities)) {
            $errors[] = 'Priorità non valida';
        }
    }
    
    // Validazione status - must match database ENUM values exactly
    if (isset($data['test_status'])) {
        $validStatuses = ['not_started', 'in_progress', 'passed', 'failed', 'blocked'];
        if (!in_array($data['test_status'], $validStatuses)) {
            $errors[] = 'Status non valido. Valori permessi: ' . implode(', ', $validStatuses);
        }
    }
    
    // Validazione ore
    if (isset($data['estimated_hours']) && $data['estimated_hours'] !== null && $data['estimated_hours'] < 0) {
        $errors[] = 'Le ore stimate non possono essere negative';
    }
    
    if (isset($data['actual_hours']) && $data['actual_hours'] !== null && $data['actual_hours'] < 0) {
        $errors[] = 'Le ore effettive non possono essere negative';
    }
    
    // Validazione lunghezza descrizione
    if (isset($data['description']) && strlen($data['description']) > 5000) {
        $errors[] = 'La descrizione non può superare i 5000 caratteri';
    }
    
    // Validazione assigned_to
    if (isset($data['assigned_to']) && $data['assigned_to'] !== null) {
        $user = $this->db->fetch("SELECT id FROM users WHERE id = ? AND is_active = 1", [$data['assigned_to']]);
        if (!$user) {
            $errors[] = 'Utente assegnato non valido';
        }
    }
    
    // Validazione project_id per nuovi test case
    if (!$isUpdate && isset($data['project_id'])) {
        $project = $this->db->fetch("SELECT id FROM projects WHERE id = ?", [$data['project_id']]);
        if (!$project) {
            $errors[] = 'Progetto non valido';
        }
    }
    
    return $errors;
}

/**
 * Ottiene tutti i test cases (per admin)
 */
private function getAllTestCases(array $filters = []): array 
{
    $sql = "SELECT tc.*, u.username as assignee_username, u.first_name as assignee_first_name, u.last_name as assignee_last_name,
                   kc.name as column_name, kc.color as column_color, kc.position as column_position,
                   p.name as project_name
            FROM test_cases tc 
            LEFT JOIN users u ON tc.assigned_to = u.id 
            LEFT JOIN kanban_columns kc ON tc.column_id = kc.id
            LEFT JOIN projects p ON tc.project_id = p.id
            WHERE 1=1";
    
    $params = [];
    
    // Applica filtri
    if (!empty($filters['project_id'])) {
        $sql .= " AND tc.project_id = ?";
        $params[] = $filters['project_id'];
    }
    
    if (!empty($filters['priority'])) {
        $sql .= " AND tc.priority = ?";
        $params[] = $filters['priority'];
    }
    
    if (!empty($filters['test_status'])) {
        $sql .= " AND tc.test_status = ?";
        $params[] = $filters['test_status'];
    }
    
    if (!empty($filters['assigned_to'])) {
        $sql .= " AND tc.assigned_to = ?";
        $params[] = $filters['assigned_to'];
    }
    
    $sql .= " ORDER BY tc.created_at DESC";
    
    $testCasesData = $this->db->fetchAll($sql, $params);
    
    $testCases = [];
    foreach ($testCasesData as $testCaseData) {
        $testCaseObj = new TestCase();
        $testCases[] = $testCaseObj->mapFromArray($testCaseData);
    }
    
    return $testCases;
}

/**
 * Genera token CSRF se non esiste
 */
private function generateCSRFToken(): string 
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica token CSRF
 */
private function verifyCSRFToken(string $token): bool 
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitizza input per prevenire XSS
 */
private function sanitizeInput($input) 
{
    if (is_array($input)) {
        return array_map([$this, 'sanitizeInput'], $input);
    }
    
    if (is_string($input)) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    return $input;
}

/**
 * Renderizza una vista
 */
private function render(string $view, array $data = []): void 
{
    // Aggiungi token CSRF ai dati
    $data['csrf_token'] = $this->generateCSRFToken();
    
    // Estrai variabili per la vista
    extract($data);
    
    $viewFile = VIEWS_PATH . '/' . $view . '.php';
    
    if (file_exists($viewFile)) {
        include $viewFile;
    } else {
        throw new Exception("Vista non trovata: $view");
    }
}

/**
 * Reindirizza a un URL
 */
private function redirect(string $url): void 
{
    // Se l'URL è relativo, aggiungi base URL
    if (strpos($url, '/') === 0) {
        $baseUrl = $this->config['base_url'] ?? '';
        $url = rtrim($baseUrl, '/') . $url;
    }
    
    header("Location: $url");
    exit;
}

/**
 * Invia una risposta JSON
 */
private function jsonResponse(array $data, int $statusCode = 200): void 
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    
    // Aggiungi headers di sicurezza
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Log delle azioni per audit
 */
private function logAction(string $action, int $testCaseId, string $description): void 
{
    try {
        $currentUser = $this->auth->getCurrentUser();
        
        if (class_exists('AuditLog')) {
            AuditLog::create([
                'user_id' => $currentUser->id,
                'action' => $action,
                'target_type' => 'test_case',
                'target_id' => $testCaseId,
                'description' => $description,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        }
    } catch (Exception $e) {
        // Non bloccare l'operazione se il log fallisce
        error_log("Failed to log action: " . $e->getMessage());
    }
}

/**
 * Verifica se l'utente può accedere al test case
 */
private function canAccessTestCase(int $testCaseId, $user): bool 
{
    try {
        $testCase = TestCase::findById($testCaseId);
        if (!$testCase) {
            return false;
        }
        
        // Admin può accedere a tutto
        if ($user->isAdmin()) {
            return true;
        }
        
        // Verifica se l'utente è membro del progetto
        $project = Project::findById($testCase->project_id);
        return $project && $project->isMember($user->id);
        
    } catch (Exception $e) {
        error_log("Error checking test case access: " . $e->getMessage());
        return false;
    }
}

/**
 * Verifica se l'utente può modificare il test case
 */
private function canEditTestCase(int $testCaseId, $user): bool 
{
    try {
        if (!$this->canAccessTestCase($testCaseId, $user)) {
            return false;
        }
        
        $testCase = TestCase::findById($testCaseId);
        if (!$testCase) {
            return false;
        }
        
        // Admin può modificare tutto
        if ($user->isAdmin()) {
            return true;
        }
        
        // Creatore o assegnato possono modificare
        return $testCase->created_by == $user->id || $testCase->assigned_to == $user->id;
        
    } catch (Exception $e) {
        error_log("Error checking test case edit permission: " . $e->getMessage());
        return false;
    }
}

/**
 * Formatta i dati del test case per l'output
 */
private function formatTestCaseForOutput(TestCase $testCase): array 
{
    $data = $testCase->toArray();
    
    // Formatta le date
    if ($data['created_at']) {
        $data['created_at_formatted'] = date('d/m/Y H:i', strtotime($data['created_at']));
    }
    
    if ($data['updated_at']) {
        $data['updated_at_formatted'] = date('d/m/Y H:i', strtotime($data['updated_at']));
    }
    
    // Formatta i tag come array
    if ($data['tags']) {
        $data['tags_array'] = array_map('trim', explode(',', $data['tags']));
    } else {
        $data['tags_array'] = [];
    }
    
    // Calcola progress se ci sono ore
    if ($data['estimated_hours'] && $data['actual_hours']) {
        $data['progress_percentage'] = min(100, ($data['actual_hours'] / $data['estimated_hours']) * 100);
    }
    
    return $data;
}

/**
 * Ottieni test cases con paginazione
 */
public function getPaginated(int $page = 1, int $perPage = 20, array $filters = []): array 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        $offset = ($page - 1) * $perPage;
        
        // Costruisci query base
        $sql = "SELECT tc.*, u.username as assignee_username, p.name as project_name
                FROM test_cases tc 
                LEFT JOIN users u ON tc.assigned_to = u.id 
                LEFT JOIN projects p ON tc.project_id = p.id
                WHERE 1=1";
        
        $params = [];
        
        // Applica filtri di accesso
        if (!$currentUser->isAdmin()) {
            $userProjects = Project::getByUser($currentUser->id);
            $projectIds = array_column($userProjects, 'id');
            
            if (empty($projectIds)) {
                return ['data' => [], 'total' => 0, 'pages' => 0];
            }
            
            $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
            $sql .= " AND tc.project_id IN ($placeholders)";
            $params = array_merge($params, $projectIds);
        }
        
        // Applica altri filtri
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $sql .= " AND tc.$field = ?";
                $params[] = $value;
            }
        }
        
        // Query per il conteggio totale
        $countSql = str_replace('SELECT tc.*, u.username as assignee_username, p.name as project_name', 'SELECT COUNT(*)', $sql);
        $total = $this->db->fetch($countSql, $params)['COUNT(*)'] ?? 0;
        
        // Query con paginazione
        $sql .= " ORDER BY tc.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $testCasesData = $this->db->fetchAll($sql, $params);
        
        $testCases = [];
        foreach ($testCasesData as $testCaseData) {
            $testCase = new TestCase();
            $testCases[] = $testCase->mapFromArray($testCaseData)->toArray();
        }
        
        return [
            'data' => $testCases,
            'total' => (int)$total,
            'pages' => ceil($total / $perPage),
            'current_page' => $page,
            'per_page' => $perPage
        ];
        
    } catch (Exception $e) {
        error_log("Error getting paginated test cases: " . $e->getMessage());
        return ['data' => [], 'total' => 0, 'pages' => 0];
    }
}

/**
 * Esporta test cases in CSV
 */
public function exportCSV(array $filters = []): void 
{
    try {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        // Ottieni test cases
        if ($currentUser->isAdmin()) {
            $testCases = $this->getAllTestCases($filters);
        } else {
            $testCases = [];
            $projects = Project::getByUser($currentUser->id);
            foreach ($projects as $project) {
                $projectTestCases = TestCase::getByProject($project->id, $filters);
                $testCases = array_merge($testCases, $projectTestCases);
            }
        }
        
        // Imposta headers per download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="test_cases_' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Crea output CSV
        $output = fopen('php://output', 'w');
        
        // Header CSV
        fputcsv($output, [
            'ID',
            'Titolo',
            'Descrizione',
            'Progetto',
            'Priorità',
            'Status',
            'Assegnato a',
            'Ore stimate',
            'Ore effettive',
            'Tags',
            'Creato il',
            'Aggiornato il'
        ]);
        
        // Righe dati
        foreach ($testCases as $testCase) {
            fputcsv($output, [
                $testCase->id,
                $testCase->title,
                $testCase->description,
                $testCase->project['name'] ?? '',
                $testCase->priority,
                $testCase->test_status,
                $testCase->assignee['username'] ?? '',
                $testCase->estimated_hours,
                $testCase->actual_hours,
                $testCase->tags,
                $testCase->created_at,
                $testCase->updated_at
            ]);
        }
        
        fclose($output);
        exit;
        
    } catch (Exception $e) {
        error_log("Error exporting test cases: " . $e->getMessage());
        $_SESSION['error'] = 'Errore nell\'esportazione dei test cases';
        $this->redirect('/test-cases');
    }
}

/**
 * Mostra form di importazione test cases
 */
public function import(): void 
{
    $this->auth->requireAuth();
    $currentUser = $this->auth->getCurrentUser();
    
    // Ottieni progetti accessibili all'utente
    if ($currentUser->isAdmin()) {
        $projects = Project::getAll();
    } else {
        $projects = Project::getByUser($currentUser->id);
    }
    
    $error = $_SESSION['error'] ?? null;
    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['error'], $_SESSION['success']);
    
    include VIEWS_PATH . '/layouts/header.php';
    include VIEWS_PATH . '/test-cases/import.php';
    include VIEWS_PATH . '/layouts/footer.php';
}

/**
 * Processa l'importazione da file
 */
public function processImport(): void 
{
    $this->auth->requireAuth();
    $currentUser = $this->auth->getCurrentUser();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /test-cases/import');
        return;
    }
    
    try {
        // Validazione input
        $projectId = (int)($_POST['project_id'] ?? 0);
        if (!$projectId) {
            throw new Exception("Seleziona un progetto");
        }
        
        // Verifica accesso al progetto
        $project = Project::findById($projectId);
        if (!$project || (!$currentUser->isAdmin() && !$project->isMember($currentUser->id))) {
            throw new Exception("Accesso negato al progetto");
        }
        
        // Verifica upload file
        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Errore nell'upload del file");
        }
        
        $uploadedFile = $_FILES['import_file'];
        $allowedTypes = ['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        
        if (!in_array($uploadedFile['type'], $allowedTypes)) {
            $extension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['csv', 'xlsx', 'xls'])) {
                throw new Exception("Tipo di file non supportato. Utilizzare CSV o XLSX");
            }
        }
        
        // Sposta file in directory temporanea
        $tempPath = UPLOADS_PATH . '/temp/' . uniqid() . '_' . $uploadedFile['name'];
        if (!move_uploaded_file($uploadedFile['tmp_name'], $tempPath)) {
            throw new Exception("Errore nel salvare il file temporaneo");
        }
        
        try {
            // Leggi i dati dal file
            require_once SRC_PATH . '/utils/ExcelReader.php';
            $reader = new ExcelReader($tempPath);
            $rawData = $reader->read();
            
            if (empty($rawData)) {
                throw new Exception("Il file è vuoto o non contiene dati validi");
            }
            
            // Valida i dati
            $validatedData = ExcelReader::validateImportData($rawData);
            
            // Ottieni colonne e utenti del progetto per la mappatura
            $columns = $this->db->fetchAll(
                "SELECT id, name FROM kanban_columns WHERE project_id = ? ORDER BY position ASC",
                [$projectId]
            );
            
            $users = $this->db->fetchAll(
                "SELECT id, username FROM users WHERE is_active = 1",
                []
            );
            
            // Crea mapping per performance
            $columnMap = [];
            foreach ($columns as $col) {
                $columnMap[strtolower(trim($col['name']))] = $col['id'];
            }
            
            $userMap = [];
            foreach ($users as $user) {
                $userMap[strtolower(trim($user['username']))] = $user['id'];
            }
            
            $defaultColumnId = $columns[0]['id'] ?? null;
            if (!$defaultColumnId) {
                throw new Exception("Il progetto non ha colonne kanban configurate");
            }
            
            // Importa i test cases
            $imported = 0;
            $errors = [];
            
            foreach ($validatedData as $index => $row) {
                try {
                    // Determina colonna
                    $columnId = $defaultColumnId;
                    if (!empty($row['column'])) {
                        $columnKey = strtolower(trim($row['column']));
                        if (isset($columnMap[$columnKey])) {
                            $columnId = $columnMap[$columnKey];
                        }
                    }
                    
                    // Determina utente assegnato
                    $assignedTo = null;
                    if (!empty($row['assigned_to'])) {
                        $userKey = strtolower(trim($row['assigned_to']));
                        if (isset($userMap[$userKey])) {
                            $assignedTo = $userMap[$userKey];
                        }
                    }
                    
                    // Crea test case
                    $testCaseData = [
                        'project_id' => $projectId,
                        'title' => $row['title'],
                        'description' => $row['description'],
                        'priority' => $row['priority'],
                        'assigned_to' => $assignedTo,
                        'column_id' => $columnId,
                        'tags' => $row['tags'],
                        'estimated_hours' => $row['estimated_hours'],
                        'created_by' => $currentUser->id
                    ];
                    
                    TestCase::create($testCaseData);
                    $imported++;
                    
                } catch (Exception $e) {
                    $errors[] = "Riga " . ($index + 2) . ": " . $e->getMessage();
                }
            }
            
            // Rimuovi file temporaneo
            unlink($tempPath);
            
            // Messaggio di risultato
            $message = "Importati $imported test case con successo.";
            if (!empty($errors)) {
                $message .= " Errori: " . implode("; ", array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= " e altri " . (count($errors) - 5) . " errori.";
                }
            }
            
            $_SESSION['success'] = $message;
            header('Location: /projects/' . $projectId . '/kanban');
            
        } catch (Exception $e) {
            // Rimuovi file temporaneo in caso di errore
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Error importing test cases: " . $e->getMessage());
        $_SESSION['error'] = $e->getMessage();
        header('Location: /test-cases/import');
    }
}

/**
 * Download template CSV per l'importazione
 */
public function downloadTemplate(): void 
{
    try {
        require_once SRC_PATH . '/utils/ExcelReader.php';
        
        $filename = 'test_cases_template.csv';
        $template = ExcelReader::getTemplate();
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($template));
        
        echo $template;
        exit;
        
    } catch (Exception $e) {
        error_log("Error downloading template: " . $e->getMessage());
        $_SESSION['error'] = 'Errore nel download del template';
        header('Location: /test-cases/import');
    }
}
}