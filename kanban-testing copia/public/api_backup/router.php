<?php
/**
 * API Router - Kanban Testing Platform
 * Gestisce tutte le richieste API REST
 */

// Carica la configurazione
require_once dirname(__DIR__, 2) . '/config/config.php';

// Headers CORS e JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Gestisci richieste OPTIONS per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Classe API Router
 */
class ApiRouter 
{
    private $method;
    private $path;
    private $pathSegments;

    public function __construct() 
    {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Rimuovi /api/ dal path
        $this->path = preg_replace('#^/api#', '', $this->path);
        $this->pathSegments = array_filter(explode('/', $this->path));
        $this->pathSegments = array_values($this->pathSegments); // Reindex array
    }

    /**
     * Gestisce il routing delle API
     */
    public function handle(): void 
    {
        try {
            // Verifica autenticazione per tutte le API (eccetto status pubblico)
            if (!$this->matchRoute('GET', '/status')) {
                AuthMiddleware::check();
            }
            
            // Log della richiesta API
            $this->logApiRequest();
            
            // Routing basato sul path
            switch (true) {
                // Test Cases API
                case $this->matchRoute('GET', '/test-cases') && empty($_GET['project_id']):
                    $this->getAllTestCases();
                    break;
                    
                case $this->matchRoute('GET', '/test-cases') && !empty($_GET['project_id']):
                    $this->getTestCasesByProject();
                    break;
                    
                case $this->matchRoute('POST', '/test-cases'):
                    $this->createTestCase();
                    break;
                    
                case $this->matchRoute('GET', '/test-cases/{id}'):
                    $this->getTestCase();
                    break;
                    
                case $this->matchRoute('PUT', '/test-cases/{id}'):
                case $this->matchRoute('PATCH', '/test-cases/{id}'):
                    $this->updateTestCase();
                    break;
                    
                case $this->matchRoute('DELETE', '/test-cases/{id}'):
                    $this->deleteTestCase();
                    break;
                    
                case $this->matchRoute('PATCH', '/test-cases/{id}/move'):
                    $this->moveTestCase();
                    break;
                    
                case $this->matchRoute('GET', '/test-cases/stats'):
                    $this->getTestCaseStats();
                    break;

                // Projects API
                case $this->matchRoute('GET', '/projects'):
                    $this->getProjects();
                    break;
                    
                case $this->matchRoute('GET', '/projects/{id}'):
                    $this->getProject();
                    break;
                    
                case $this->matchRoute('GET', '/projects/{id}/members'):
                    $this->getProjectMembers();
                    break;
                    
                case $this->matchRoute('POST', '/projects/{id}/members'):
                    $this->addProjectMember();
                    break;
                    
                case $this->matchRoute('DELETE', '/projects/{id}/members'):
                    $this->removeProjectMember();
                    break;
                    
                case $this->matchRoute('GET', '/projects/{id}/columns'):
                    $this->getProjectColumns();
                    break;

                // Users API
                case $this->matchRoute('GET', '/users/search'):
                    $this->searchUsers();
                    break;
                
                case $this->matchRoute('GET', '/users/{id}'):
                    $this->getUser();
                    break;
                    
                case $this->matchRoute('GET', '/users'):
                    $this->getUsers();
                    break;
                
                
                // Reports API
                case $this->matchRoute('GET', '/reports/chart-data'):
                    $this->getReportChartData();
                    break;
                    
                case $this->matchRoute('GET', '/reports/project/{id}'):
                    $this->getProjectReport();
                    break;

                // Notifications API
                case $this->matchRoute('GET', '/notifications'):
                    $this->getNotifications();
                    break;
                    
                case $this->matchRoute('POST', '/notifications/{id}/read'):
                    $this->markNotificationRead();
                    break;

                // Status/Health Check
                case $this->matchRoute('GET', '/status'):
                    $this->getStatus();
                    break;

                default:
                    $this->notFound();
            }
            
        } catch (Exception $e) {
            $this->handleError($e);
        }
    }

    /**
     * Verifica se la route corrisponde
     */
    private function matchRoute(string $method, string $pattern): bool 
    {
        if ($this->method !== $method) {
            return false;
        }
        
        // Converti pattern con parametri in regex
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';
        
        return preg_match($pattern, $this->path);
    }

    /**
     * Estrae parametri dalla URL
     */
    private function getParameter(int $position): ?string 
    {
        return $this->pathSegments[$position] ?? null;
    }

    /**
     * Ottiene l'input JSON
     */
    private function getJsonInput(): array 
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    // ================================
    // TEST CASES API
    // ================================

    private function getAllTestCases(): void 
    {
        $currentUser = AuthMiddleware::getCurrentUser();
        $controller = new TestCaseController();
        $testCases = $controller->getAllForUser($currentUser['id']);
        
        $this->jsonResponse(['success' => true, 'data' => $testCases]);
    }

    private function getTestCasesByProject(): void 
    {
        $controller = new TestCaseController();
        $controller->getByProject();
    }

    private function createTestCase(): void 
    {
        $controller = new TestCaseController();
        $result = $controller->createFromApi();
        
        $statusCode = $result['success'] ? 201 : 400;
        $this->jsonResponse($result, $statusCode);
    }

    private function getTestCase(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        $controller = new TestCaseController();
        $testCase = $controller->getById($id);
        
        if ($testCase) {
            $this->jsonResponse(['success' => true, 'data' => $testCase]);
        } else {
            $this->notFound('Test case non trovato');
        }
    }

    private function updateTestCase(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        $controller = new TestCaseController();
        $result = $controller->updateFromApi($id);
        
        $statusCode = $result['success'] ? 200 : 400;
        $this->jsonResponse($result, $statusCode);
    }

    private function deleteTestCase(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        $controller = new TestCaseController();
        $result = $controller->deleteFromApi($id);
        
        $statusCode = $result['success'] ? 200 : 400;
        $this->jsonResponse($result, $statusCode);
    }

    private function moveTestCase(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        $controller = new TestCaseController();
        $result = $controller->moveFromApi($id);
        
        $statusCode = $result['success'] ? 200 : 400;
        $this->jsonResponse($result, $statusCode);
    }

    private function getTestCaseStats(): void 
    {
        $projectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;
        $controller = new TestCaseController();
        $stats = $controller->getStatsForApi($projectId);
        
        $this->jsonResponse(['success' => true, 'data' => $stats]);
    }

    // ================================
    // PROJECTS API
    // ================================

    private function getProjects(): void 
    {
        try {
            $currentUser = AuthMiddleware::getCurrentUser();
            $projects = RoleMiddleware::getUserAccessibleProjects();
            $this->jsonResponse(['success' => true, 'data' => $projects]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function getProject(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            RoleMiddleware::checkProjectAccess($id);
            
            $db = Database::getInstance();
            $project = $db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
            
            if ($project) {
                $this->jsonResponse(['success' => true, 'data' => $project]);
            } else {
                $this->notFound('Progetto non trovato');
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 403);
        }
    }

    private function getProjectMembers(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            RoleMiddleware::checkProjectAccess($id);
            
            $db = Database::getInstance();
            $members = $db->fetchAll(
                "SELECT pm.user_id, pm.role, u.username, u.email, u.first_name, u.last_name, u.is_active
                 FROM project_members pm
                 JOIN users u ON pm.user_id = u.id
                 WHERE pm.project_id = ? AND u.is_active = 1
                 ORDER BY u.username ASC",
                [$id]
            );
            
            $this->jsonResponse(['success' => true, 'data' => $members]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 403);
        }
    }

    private function addProjectMember(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            RoleMiddleware::checkProjectAccess($id);
            $currentUser = AuthMiddleware::getCurrentUser();
            
            // Solo admin o project manager possono aggiungere membri
            if ($currentUser['role'] !== 'admin') {
                $userRole = RoleMiddleware::getUserProjectRole($currentUser['id'], $id);
                if ($userRole !== 'manager') {
                    $this->jsonResponse(['success' => false, 'error' => 'Permessi insufficienti'], 403);
                    return;
                }
            }
            
            $input = $this->getJsonInput();
            $userId = (int)($input['user_id'] ?? 0);
            $role = $input['role'] ?? 'tester';
            
            if (!$userId) {
                $this->jsonResponse(['success' => false, 'error' => 'user_id richiesto'], 400);
                return;
            }
            
            // Verifica che l'utente esista
            $db = Database::getInstance();
            $user = $db->fetch("SELECT id FROM users WHERE id = ? AND is_active = 1", [$userId]);
            if (!$user) {
                $this->jsonResponse(['success' => false, 'error' => 'Utente non trovato'], 404);
                return;
            }
            
            // Verifica che non sia già membro
            $existingMember = $db->fetch(
                "SELECT id FROM project_members WHERE project_id = ? AND user_id = ?",
                [$id, $userId]
            );
            
            if ($existingMember) {
                $this->jsonResponse(['success' => false, 'error' => 'Utente già membro del progetto'], 400);
                return;
            }
            
            // Aggiungi membro
            $db->execute(
                "INSERT INTO project_members (project_id, user_id, role, added_at) VALUES (?, ?, ?, NOW())",
                [$id, $userId, $role]
            );
            
            // Log azione
            if (class_exists('AuditLog')) {
                AuditLog::create([
                    'user_id' => $currentUser['id'],
                    'action' => 'add_member',
                    'target_type' => 'project',
                    'target_id' => $id,
                    'description' => "Aggiunto utente #$userId al progetto"
                ]);
            }
            
            $this->jsonResponse(['success' => true, 'message' => 'Membro aggiunto con successo']);
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function removeProjectMember(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            RoleMiddleware::checkProjectAccess($id);
            $currentUser = AuthMiddleware::getCurrentUser();
            
            $input = $this->getJsonInput();
            $userId = (int)($input['user_id'] ?? 0);
            
            if (!$userId) {
                $this->jsonResponse(['success' => false, 'error' => 'user_id richiesto'], 400);
                return;
            }
            
            // Solo admin o il membro stesso possono rimuovere
            if ($currentUser['role'] !== 'admin' && $currentUser['id'] !== $userId) {
                $userRole = RoleMiddleware::getUserProjectRole($currentUser['id'], $id);
                if ($userRole !== 'manager') {
                    $this->jsonResponse(['success' => false, 'error' => 'Permessi insufficienti'], 403);
                    return;
                }
            }
            
            $db = Database::getInstance();
            $deleted = $db->execute(
                "DELETE FROM project_members WHERE project_id = ? AND user_id = ?",
                [$id, $userId]
            );
            
            if ($deleted > 0) {
                // Log azione
                if (class_exists('AuditLog')) {
                    AuditLog::create([
                        'user_id' => $currentUser['id'],
                        'action' => 'remove_member',
                        'target_type' => 'project',
                        'target_id' => $id,
                        'description' => "Rimosso utente #$userId dal progetto"
                    ]);
                }
                
                $this->jsonResponse(['success' => true, 'message' => 'Membro rimosso con successo']);
            } else {
                $this->jsonResponse(['success' => false, 'error' => 'Membro non trovato'], 404);
            }
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function getProjectColumns(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            RoleMiddleware::checkProjectAccess($id);
            
            $db = Database::getInstance();
            $columns = $db->fetchAll(
                "SELECT * FROM kanban_columns WHERE project_id = ? ORDER BY position ASC",
                [$id]
            );
            
            $this->jsonResponse(['success' => true, 'data' => $columns]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 403);
        }
    }

    // ================================
    // USERS API
    // ================================

    private function searchUsers(): void 
    {
        try {
            $search = $_GET['search'] ?? '';
            $projectId = !empty($_GET['available_for_project']) ? (int)$_GET['available_for_project'] : null;
            $limit = min((int)($_GET['limit'] ?? 20), 50); // Max 50 risultati
            
            $db = Database::getInstance();
            
            if ($projectId) {
                // Utenti non ancora membri del progetto
                $users = $db->fetchAll(
                    "SELECT u.id, u.username, u.email, u.first_name, u.last_name 
                     FROM users u 
                     WHERE u.is_active = 1 
                     AND u.id NOT IN (
                         SELECT pm.user_id FROM project_members pm WHERE pm.project_id = ?
                     )
                     AND (u.username LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)
                     ORDER BY u.username ASC 
                     LIMIT ?",
                    [$projectId, "%$search%", "%$search%", "%$search%", $limit]
                );
            } else {
                // Tutti gli utenti attivi
                $users = $db->fetchAll(
                    "SELECT u.id, u.username, u.email, u.first_name, u.last_name 
                     FROM users u 
                     WHERE u.is_active = 1 
                     AND (u.username LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)
                     ORDER BY u.username ASC 
                     LIMIT ?",
                    ["%$search%", "%$search%", "%$search%", $limit]
                );
            }
            
            $this->jsonResponse(['success' => true, 'data' => $users]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function getUser(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
    
        try {
            $db = Database::getInstance();
            $user = $db->fetch(
                "SELECT id, username, email, first_name, last_name, role FROM users WHERE id = ? AND is_active = 1",
                [$id]
            );
        
            if ($user) {
                $this->jsonResponse(['success' => true, 'data' => $user]);
            } else {
                $this->jsonResponse(['success' => false, 'error' => 'Utente non trovato'], 404);
            }
        
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ================================
    // REPORTS API
    // ================================

    private function getReportChartData(): void 
    {
        try {
            $projectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;
            $timeframe = $_GET['timeframe'] ?? '30d';
            
            if ($projectId) {
                RoleMiddleware::checkProjectAccess($projectId);
            }
            
            $db = Database::getInstance();
            $currentUser = AuthMiddleware::getCurrentUser();
            
            // Prepara condizioni WHERE
            $whereConditions = [];
            $params = [];
            
            if ($projectId) {
                $whereConditions[] = "tc.project_id = ?";
                $params[] = $projectId;
            } else {
                // Solo progetti accessibili all'utente
                $projects = RoleMiddleware::getUserAccessibleProjects();
                $projectIds = array_column($projects, 'id');
                
                if (empty($projectIds)) {
                    $this->jsonResponse(['success' => true, 'data' => []]);
                    return;
                }
                
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $whereConditions[] = "tc.project_id IN ($placeholders)";
                $params = array_merge($params, $projectIds);
            }
            
            // Timeframe
            switch ($timeframe) {
                case '7d':
                    $whereConditions[] = "tc.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case '30d':
                    $whereConditions[] = "tc.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
                case '90d':
                    $whereConditions[] = "tc.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
                    break;
            }
            
            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
            
            // Dati per i grafici
            $statusData = $db->fetchAll(
                "SELECT tc.test_status, COUNT(*) as count 
                 FROM test_cases tc $whereClause 
                 GROUP BY tc.test_status",
                $params
            );
            
            $priorityData = $db->fetchAll(
                "SELECT tc.priority, COUNT(*) as count 
                 FROM test_cases tc $whereClause 
                 GROUP BY tc.priority",
                $params
            );
            
            // Trend nel tempo (ultimi 30 giorni)
            $trendData = $db->fetchAll(
                "SELECT DATE(tc.created_at) as date, COUNT(*) as count 
                 FROM test_cases tc $whereClause 
                 AND tc.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY DATE(tc.created_at) 
                 ORDER BY date ASC",
                $params
            );
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'status' => $statusData,
                    'priority' => $priorityData,
                    'trend' => $trendData
                ]
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function getProjectReport(): void 
    {
        $id = (int)$this->getParameter(2);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            RoleMiddleware::checkProjectAccess($id);
            
            $db = Database::getInstance();
            
            // Informazioni base del progetto
            $project = $db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
            if (!$project) {
                $this->notFound('Progetto non trovato');
                return;
            }
            
            // Statistiche test cases
            $stats = $db->fetch(
                "SELECT 
                    COUNT(*) as total_tests,
                    SUM(CASE WHEN test_status = 'passed' THEN 1 ELSE 0 END) as passed_tests,
                    SUM(CASE WHEN test_status = 'failed' THEN 1 ELSE 0 END) as failed_tests,
                    SUM(CASE WHEN test_status = 'blocked' THEN 1 ELSE 0 END) as blocked_tests,
                    SUM(CASE WHEN test_status = 'not_started' THEN 1 ELSE 0 END) as not_started_tests,
                    AVG(estimated_hours) as avg_estimated_hours,
                    SUM(estimated_hours) as total_estimated_hours,
                    SUM(actual_hours) as total_actual_hours
                 FROM test_cases 
                 WHERE project_id = ?",
                [$id]
            );
            
            // Distribuzione per priorità
            $priorityDist = $db->fetchAll(
                "SELECT priority, COUNT(*) as count 
                 FROM test_cases 
                 WHERE project_id = ? 
                 GROUP BY priority",
                [$id]
            );
            
            // Membri del progetto
            $members = $db->fetchAll(
                "SELECT pm.role, u.username, u.first_name, u.last_name,
                        COUNT(tc.id) as assigned_tests,
                        SUM(CASE WHEN tc.test_status = 'passed' THEN 1 ELSE 0 END) as completed_tests
                 FROM project_members pm
                 JOIN users u ON pm.user_id = u.id
                 LEFT JOIN test_cases tc ON tc.assigned_to = u.id AND tc.project_id = ?
                 WHERE pm.project_id = ?
                 GROUP BY pm.user_id, pm.role, u.username, u.first_name, u.last_name
                 ORDER BY u.username",
                [$id, $id]
            );
            
            // Attività recente (ultimi 30 giorni)
            $recentActivity = $db->fetchAll(
                "SELECT DATE(created_at) as date, COUNT(*) as tests_created
                 FROM test_cases 
                 WHERE project_id = ? 
                 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY DATE(created_at) 
                 ORDER BY date ASC",
                [$id]
            );
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'project' => $project,
                    'statistics' => $stats,
                    'priority_distribution' => $priorityDist,
                    'members' => $members,
                    'recent_activity' => $recentActivity
                ]
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ================================
    // NOTIFICATIONS API
    // ================================

    private function getNotifications(): void 
    {
        try {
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
            
            $this->jsonResponse([
                'success' => true,
                'data' => $notifications,
                'unread_count' => (int)$unreadCount
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function markNotificationRead(): void 
    {
        $id = (int)$this->getParameter(1);
        if (!$id) {
            $this->jsonResponse(['success' => false, 'error' => 'ID non valido'], 400);
            return;
        }
        
        try {
            $currentUser = AuthMiddleware::getCurrentUser();
            $db = Database::getInstance();
            
            $updated = $db->execute(
                "UPDATE notifications SET is_read = 1, read_at = NOW() 
                 WHERE id = ? AND user_id = ?",
                [$id, $currentUser['id']]
            );
            
            $this->jsonResponse([
                'success' => $updated > 0,
                'message' => $updated > 0 ? 'Notifica segnata come letta' : 'Notifica non trovata'
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ================================
    // STATUS/HEALTH CHECK
    // ================================

    private function getStatus(): void 
    {
        try {
            // Verifica connessione database
            $db = Database::getInstance();
            $dbStatus = 'ok';
            
            try {
                $db->fetch("SELECT 1");
            } catch (Exception $e) {
                $dbStatus = 'error';
            }
            
            $stats = [
                'timestamp' => date('Y-m-d H:i:s'),
                'status' => 'ok',
                'database' => $dbStatus,
                'version' => '1.0.0',
                'php_version' => PHP_VERSION,
                'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB'
            ];
            
            // Se autenticato, aggiungi info utente
            try {
                AuthMiddleware::check();
                $currentUser = AuthMiddleware::getCurrentUser();
                $stats['user'] = [
                    'id' => $currentUser['id'],
                    'username' => $currentUser['username'],
                    'role' => $currentUser['role']
                ];
            } catch (Exception $e) {
                $stats['user'] = null;
            }
            
            $this->jsonResponse(['success' => true, 'data' => $stats]);
            
        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => 'Errore nel controllo stato',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    // ================================
    // UTILITY METHODS
    // ================================

    /**
     * Invia risposta JSON
     */
    private function jsonResponse(array $data, int $statusCode = 200): void 
    {
        http_response_code($statusCode);
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Gestisce errore 404
     */
    private function notFound(string $message = 'Endpoint non trovato'): void 
    {
        $this->jsonResponse([
            'success' => false,
            'error' => $message,
            'code' => 404
        ], 404);
    }

    /**
     * Gestisce gli errori
     */
    private function handleError(Exception $e): void 
    {
        error_log("API Error: " . $e->getMessage());
        
        $statusCode = 500;
        
        // Determina il codice di stato in base al tipo di errore
        if (strpos($e->getMessage(), 'Authentication') !== false || strpos($e->getMessage(), 'auth') !== false) {
            $statusCode = 401;
        } elseif (strpos($e->getMessage(), 'permission') !== false || strpos($e->getMessage(), 'access') !== false || strpos($e->getMessage(), 'Permessi') !== false) {
            $statusCode = 403;
        } elseif (strpos($e->getMessage(), 'not found') !== false || strpos($e->getMessage(), 'non trovato') !== false) {
            $statusCode = 404;
        }
        
        $response = [
            'success' => false,
            'error' => $e->getMessage(),
            'code' => $statusCode
        ];
        
        // In modalità debug, includi stack trace
        if (defined('DEBUG') && DEBUG) {
            $response['trace'] = $e->getTraceAsString();
        }
        
        $this->jsonResponse($response, $statusCode);
    }

    /**
     * Log delle richieste API
     */
    private function logApiRequest(): void 
    {
        try {
            $currentUser = AuthMiddleware::getCurrentUser();
            
            if (class_exists('AuditLog')) {
                AuditLog::create([
                    'user_id' => $currentUser['id'],
                    'action' => 'api_request',
                    'target_type' => 'api',
                    'target_id' => null,
                    'description' => "API {$this->method} {$this->path}",
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                ]);
            }
        } catch (Exception $e) {
            // Non bloccare se il log fallisce
            error_log("Failed to log API request: " . $e->getMessage());
        }
    }

    /**
     * Valida parametri richiesti
     */
    private function validateRequiredParams(array $data, array $required): array 
    {
        $errors = [];
        
        foreach ($required as $param) {
            if (!isset($data[$param]) || (is_string($data[$param]) && trim($data[$param]) === '')) {
                $errors[] = "Parametro '$param' è obbligatorio";
            }
        }
        
        return $errors;
    }

    /**
     * Sanitizza input
     */
    private function sanitizeInput(array $data): array 
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim(strip_tags($value));
            } else {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }
}

// ================================
// ESECUZIONE ROUTER
// ================================

try {
    $apiRouter = new ApiRouter();
    $apiRouter->handle();
} catch (Exception $e) {
    // Fallback per errori critici
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore interno del server',
        'code' => 500
    ], JSON_UNESCAPED_UNICODE);
}