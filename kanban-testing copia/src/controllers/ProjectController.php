<?php

/**
 * ProjectController
 * Gestisce le operazioni sui progetti con controllo permessi avanzato
 */
class ProjectController 
{
    private $db;
    private $config;

    public function __construct() 
    {
        $this->db = Database::getInstance();
        $this->config = require CONFIG_PATH . '/config.php';
    }

    /**
     * Mostra la lista dei progetti accessibili all'utente
     */
    public function index(): void 
    {
        AuthMiddleware::check();
        
        // Usa il nuovo middleware per ottenere solo i progetti accessibili
        $projects = RoleMiddleware::getUserAccessibleProjects();
        $currentUser = AuthMiddleware::getCurrentUser();
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/projects/index.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Mostra il form per creare un nuovo progetto
     */
    public function create(): void 
    {
        // Solo project_manager e admin possono creare progetti
        RoleMiddleware::requireRole('project_manager');
        
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        $currentUser = AuthMiddleware::getCurrentUser();
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/projects/create.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Processa la creazione di un nuovo progetto
     */
    public function store(): void 
    {
        RoleMiddleware::requireRole('project_manager');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /projects/create');
            return;
        }
        
        $currentUser = AuthMiddleware::getCurrentUser();
        
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'owner_id' => $currentUser['id'],
            'status' => $_POST['status'] ?? 'active',
            'start_date' => $_POST['start_date'] ?: null,
            'end_date' => $_POST['end_date'] ?: null
        ];
        
        // Validazione
        $errors = $this->validateProject($data);
        
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            header('Location: /projects/create');
            return;
        }
        
        try {
            // Crea il progetto
            $this->db->execute(
                "INSERT INTO projects (name, description, owner_id, status, start_date, end_date, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, DATETIME('now'))",
                [$data['name'], $data['description'], $data['owner_id'], $data['status'], $data['start_date'], $data['end_date']]
            );
            
            $projectId = $this->db->lastInsertId();
            
            // Crea le colonne kanban di default
            $defaultColumns = [
                ['name' => 'To Do', 'position' => 1],
                ['name' => 'In Progress', 'position' => 2],
                ['name' => 'Testing', 'position' => 3],
                ['name' => 'Done', 'position' => 4]
            ];
            
            foreach ($defaultColumns as $column) {
                $this->db->execute(
                    "INSERT INTO kanban_columns (project_id, name, position, created_at) VALUES (?, ?, ?, DATETIME('now'))",
                    [$projectId, $column['name'], $column['position']]
                );
            }
            
            $_SESSION['success'] = 'Progetto creato con successo!';
            header('Location: /projects/' . $projectId);
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Errore nella creazione del progetto: ' . $e->getMessage();
            header('Location: /projects/create');
        }
    }

    /**
     * Mostra i dettagli di un progetto
     */
    public function show(int $id): void 
    {
        // Verifica accesso al progetto
        RoleMiddleware::checkProjectAccess($id);
        
        $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
        $members = RoleMiddleware::getProjectMembers($id);
        $currentUser = AuthMiddleware::getCurrentUser();
        
        // Statistiche del progetto
        $stats = $this->getProjectStats($id);
        
        // Verifica se può modificare
        $canEdit = ($currentUser['role'] === 'admin' || $project['owner_id'] == $currentUser['id']);
        $canManageMembers = $canEdit || $currentUser['role'] === 'project_manager';
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/projects/show.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Mostra il form per modificare un progetto
     */
    public function edit(int $id): void 
    {
        // Solo owner e admin possono modificare
        RoleMiddleware::checkProjectEditAccess($id);
        
        $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
        $currentUser = AuthMiddleware::getCurrentUser();
        
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/projects/edit.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Processa l'aggiornamento di un progetto
     */
    public function update(int $id): void 
    {
        RoleMiddleware::checkProjectEditAccess($id);
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /projects/' . $id . '/edit');
            return;
        }
        
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'status' => $_POST['status'] ?? 'active',
            'start_date' => $_POST['start_date'] ?: null,
            'end_date' => $_POST['end_date'] ?: null
        ];
        
        $errors = $this->validateProject($data);
        
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            header('Location: /projects/' . $id . '/edit');
            return;
        }
        
        try {
            $this->db->execute(
                "UPDATE projects SET name = ?, description = ?, status = ?, start_date = ?, end_date = ?, updated_at = DATETIME('now') WHERE id = ?",
                [$data['name'], $data['description'], $data['status'], $data['start_date'], $data['end_date'], $id]
            );
            
            $_SESSION['success'] = 'Progetto aggiornato con successo!';
            header('Location: /projects/' . $id);
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Errore nell\'aggiornamento: ' . $e->getMessage();
            header('Location: /projects/' . $id . '/edit');
        }
    }

    /**
     * Elimina un progetto
     */
    public function delete(int $id): void 
    {
        RoleMiddleware::checkProjectEditAccess($id);
        
        try {
            // Elimina in cascata
            $this->db->execute("DELETE FROM test_cases WHERE project_id = ?", [$id]);
            $this->db->execute("DELETE FROM project_members WHERE project_id = ?", [$id]);
            $this->db->execute("DELETE FROM kanban_columns WHERE project_id = ?", [$id]);
            $this->db->execute("DELETE FROM projects WHERE id = ?", [$id]);
            
            $_SESSION['success'] = 'Progetto eliminato con successo';
            header('Location: /projects');
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Errore nell\'eliminazione: ' . $e->getMessage();
            header('Location: /projects/' . $id);
        }
    }

    /**
     * Mostra la board Kanban di un progetto
     */
    public function kanban(int $id): void 
    {
        RoleMiddleware::checkProjectAccess($id);
        
        $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
        $currentUser = AuthMiddleware::getCurrentUser();
        
        // Ottieni colonne e test cases
        $columns = $this->db->fetchAll(
            "SELECT * FROM kanban_columns WHERE project_id = ? ORDER BY position ASC", 
            [$id]
        );
        
        $testCases = $this->db->fetchAll(
            "SELECT tc.*, u.username as assigned_user, kc.name as column_name
             FROM test_cases tc
             LEFT JOIN users u ON tc.assigned_to = u.id
             LEFT JOIN kanban_columns kc ON tc.column_id = kc.id
             WHERE tc.project_id = ?
             ORDER BY tc.priority DESC, tc.created_at ASC",
            [$id]
        );
        
        // Organizza test cases per colonna
        $testCasesByColumn = [];
        foreach ($testCases as $testCase) {
            $columnId = $testCase['column_id'] ?: 0;
            $testCasesByColumn[$columnId][] = $testCase;
        }
        
        // Membri del progetto per assegnazione
        $members = RoleMiddleware::getProjectMembers($id);
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/projects/kanban.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Gestione membri progetto - Mostra form
     */
    public function manageMembers(int $id): void 
    {
        RoleMiddleware::checkProjectMembershipAccess($id);
        
        $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
        $members = RoleMiddleware::getProjectMembers($id);
        $currentUser = AuthMiddleware::getCurrentUser();
        
        // Lista utenti per aggiungere membri
        $availableUsers = $this->db->fetchAll(
            "SELECT u.id, u.username, u.email, u.role 
             FROM users u 
             WHERE u.id NOT IN (
                 SELECT pm.user_id FROM project_members pm WHERE pm.project_id = ?
                 UNION 
                 SELECT p.owner_id FROM projects p WHERE p.id = ?
             )
             ORDER BY u.username ASC",
            [$id, $id]
        );
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/projects/members.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * API: Aggiungi membro al progetto
     */
    public function addMember(int $projectId): void 
    {
        try {
            RoleMiddleware::checkProjectMembershipAccess($projectId);
            
            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $input['user_id'] ?? $_POST['user_id'] ?? null;
            $role = $input['role'] ?? $_POST['role'] ?? 'member';
            
            if (!$userId) {
                throw new Exception('ID utente richiesto');
            }
            
            RoleMiddleware::addUserToProject($projectId, $userId, $role);
            
            if (isset($_POST['user_id'])) {
                $_SESSION['success'] = 'Utente aggiunto al progetto con successo';
                header('Location: /projects/' . $projectId . '/members');
                return;
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Utente aggiunto al progetto']);
            
        } catch (Exception $e) {
            if (isset($_POST['user_id'])) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: /projects/' . $projectId . '/members');
                return;
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Rimuovi membro dal progetto
     */
    public function removeMember(int $projectId): void 
    {
        try {
            RoleMiddleware::checkProjectMembershipAccess($projectId);
            
            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $input['user_id'] ?? $_POST['user_id'] ?? null;
            
            if (!$userId) {
                throw new Exception('ID utente richiesto');
            }
            
            RoleMiddleware::removeUserFromProject($projectId, $userId);
            
            if (isset($_POST['user_id'])) {
                $_SESSION['success'] = 'Utente rimosso dal progetto';
                header('Location: /projects/' . $projectId . '/members');
                return;
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Utente rimosso dal progetto']);
            
        } catch (Exception $e) {
            if (isset($_POST['user_id'])) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: /projects/' . $projectId . '/members');
                return;
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Ottieni statistiche del progetto
     */
    private function getProjectStats(int $projectId): array 
    {
        $stats = [];
        
        // Test cases per status
        $testCaseStats = $this->db->fetchAll(
            "SELECT test_status, COUNT(*) as count 
             FROM test_cases 
             WHERE project_id = ? 
             GROUP BY test_status",
            [$projectId]
        );
        
        $stats['test_cases'] = [
            'total' => 0,
            'passed' => 0,
            'failed' => 0,
            'in_progress' => 0,
            'not_started' => 0,
            'blocked' => 0
        ];
        
        foreach ($testCaseStats as $stat) {
            $stats['test_cases'][$stat['test_status']] = (int)$stat['count'];
            $stats['test_cases']['total'] += (int)$stat['count'];
        }
        
        // Membri del progetto
        $stats['members_count'] = $this->db->fetch(
            "SELECT COUNT(*) + 1 as count FROM project_members WHERE project_id = ?", 
            [$projectId]
        )['count'] ?? 1; // +1 per l'owner
        
        // Progresso generale
        $total = $stats['test_cases']['total'];
        if ($total > 0) {
            $completed = $stats['test_cases']['passed'] + $stats['test_cases']['failed'];
            $stats['progress'] = round(($completed / $total) * 100, 1);
        } else {
            $stats['progress'] = 0;
        }
        
        return $stats;
    }

    /**
     * Valida i dati del progetto
     */
    private function validateProject(array $data): array 
    {
        $errors = [];
        
        if (empty($data['name'])) {
            $errors[] = 'Il nome del progetto è obbligatorio';
        } elseif (strlen($data['name']) < 3) {
            $errors[] = 'Il nome del progetto deve essere di almeno 3 caratteri';
        }
        
        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            if (strtotime($data['start_date']) > strtotime($data['end_date'])) {
                $errors[] = 'La data di fine deve essere successiva alla data di inizio';
            }
        }
        
        $validStatuses = ['active', 'completed', 'archived', 'planning'];
        if (!in_array($data['status'], $validStatuses)) {
            $errors[] = 'Status del progetto non valido';
        }
        
        return $errors;
    }
}