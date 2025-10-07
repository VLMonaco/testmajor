<?php

/**
 * UserController
 * Gestisce le operazioni sugli utenti con controllo permessi
 */
class UserController 
{
    private $db;
    private $config;

    public function __construct() 
    {
        $this->db = Database::getInstance();
        $this->config = require CONFIG_PATH . '/config.php';
    }

    /**
     * Mostra la lista degli utenti (solo admin)
     */
    public function index(): void 
    {
        // Solo admin può vedere tutti gli utenti
        RoleMiddleware::requireRole('admin');
        
        $currentUser = AuthMiddleware::getCurrentUser();
        
        // Parametri per paginazione e ricerca
        $search = $_GET['search'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        // Query base
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $whereClause .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
            $searchTerm = "%$search%";
            $params = array_fill(0, 4, $searchTerm);
        }
        
        // Conta totale utenti
        $totalUsers = $this->db->fetch(
            "SELECT COUNT(*) as count FROM users $whereClause",
            $params
        )['count'] ?? 0;
        
        // Ottieni utenti con paginazione e statistiche progetti
        $users = $this->db->fetchAll(
            "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.role, u.is_active, u.created_at,
                    COUNT(DISTINCT p.id) as owned_projects,
                    COUNT(DISTINCT pm.project_id) as member_projects
             FROM users u 
             LEFT JOIN projects p ON u.id = p.owner_id
             LEFT JOIN project_members pm ON u.id = pm.user_id
             $whereClause 
             GROUP BY u.id, u.username, u.email, u.first_name, u.last_name, u.role, u.is_active, u.created_at
             ORDER BY u.created_at DESC 
             LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        
        // Calcola paginazione
        $totalPages = ceil($totalUsers / $limit);
        
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/users/index.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Mostra il form per creare un nuovo utente
     */
    public function create(): void 
    {
        RoleMiddleware::requireRole('admin');
        
        $currentUser = AuthMiddleware::getCurrentUser();
        
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/users/create.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Processa la creazione di un nuovo utente
     */
    public function store(): void 
    {
        RoleMiddleware::requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /users/create');
            return;
        }
        
        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'password_confirm' => $_POST['password_confirm'] ?? '',
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'role' => $_POST['role'] ?? 'tester',
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Validazione
        $errors = $this->validateUser($data, true);
        
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            header('Location: /users/create');
            return;
        }
        
        try {
            $newUser = User::create($data);
            
            if ($newUser) {
                // Log dell'azione
                $this->logUserAction('create', $newUser->id, "Utente creato: {$data['username']}");
                
                $_SESSION['success'] = "Utente '{$data['username']}' creato con successo!";
                header('Location: /users');
            } else {
                $_SESSION['error'] = 'Errore nella creazione dell\'utente';
                header('Location: /users/create');
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: /users/create');
        }
    }

    /**
     * Mostra il form per modificare un utente
     */
    public function edit(int $id): void 
    {
        RoleMiddleware::requireRole('admin');
        
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$id]);
        
        if (!$user) {
            $_SESSION['error'] = 'Utente non trovato';
            header('Location: /users');
            return;
        }
        
        $currentUser = AuthMiddleware::getCurrentUser();
        
        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        include VIEWS_PATH . '/layouts/header.php';
        include VIEWS_PATH . '/users/edit.php';
        include VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Processa l'aggiornamento di un utente
     */
    public function update(int $id): void 
    {
        RoleMiddleware::requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /users/' . $id . '/edit');
            return;
        }
        
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$id]);
        
        if (!$user) {
            $_SESSION['error'] = 'Utente non trovato';
            header('Location: /users');
            return;
        }
        
        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'role' => $_POST['role'] ?? 'tester',
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Password opzionale nell'update
        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
            $data['password_confirm'] = $_POST['password_confirm'] ?? '';
        }
        
        // Validazione
        $errors = $this->validateUser($data, false, $id);
        
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            header('Location: /users/' . $id . '/edit');
            return;
        }
        
        try {
            $updateData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'role' => $data['role'],
                'is_active' => $data['is_active']
            ];
            
            // Se c'è una nuova password, aggiornala
            if (!empty($data['password'])) {
                $updateData['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            $fields = [];
            $params = [];
            
            foreach ($updateData as $field => $value) {
                $fields[] = "$field = ?";
                $params[] = $value;
            }
            
            $params[] = $id;
            
            $this->db->execute(
                "UPDATE users SET " . implode(', ', $fields) . ", updated_at = DATETIME('now') WHERE id = ?",
                $params
            );
            
            // Log dell'azione
            $this->logUserAction('update', $id, "Utente aggiornato: {$data['username']}");
            
            $_SESSION['success'] = "Utente '{$data['username']}' aggiornato con successo!";
            header('Location: /users');
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Errore nell\'aggiornamento: ' . $e->getMessage();
            header('Location: /users/' . $id . '/edit');
        }
    }

    /**
     * Elimina un utente (disattivazione)
     */
    public function delete(int $id): void 
    {
        RoleMiddleware::requireRole('admin');
        
        $currentUser = AuthMiddleware::getCurrentUser();
        
        // Non permettere di eliminare se stesso
        if ($id == $currentUser['id']) {
            $_SESSION['error'] = 'Non puoi eliminare il tuo stesso account';
            header('Location: /users');
            return;
        }
        
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$id]);
        
        if (!$user) {
            $_SESSION['error'] = 'Utente non trovato';
            header('Location: /users');
            return;
        }
        
        try {
            // Invece di eliminare, disattiviamo l'utente
            $this->db->execute(
                "UPDATE users SET is_active = 0, updated_at = DATETIME('now') WHERE id = ?",
                [$id]
            );
            
            // Rimuovi l'utente da tutti i progetti
            $this->db->execute("DELETE FROM project_members WHERE user_id = ?", [$id]);
            
            // Log dell'azione
            $this->logUserAction('delete', $id, "Utente disattivato: {$user['username']}");
            
            $_SESSION['success'] = "Utente '{$user['username']}' disattivato con successo";
            header('Location: /users');
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Errore nell\'eliminazione: ' . $e->getMessage();
            header('Location: /users');
        }
    }

    /**
     * API: Ricerca utenti per autocomplete
     */
    public function searchUsers(): void 
    {
        AuthMiddleware::check();
        
        header('Content-Type: application/json');
        
        $query = $_GET['q'] ?? '';
        $activeOnly = isset($_GET['active']) ? (bool)$_GET['active'] : true;
        $availableForProject = isset($_GET['available_for_project']) ? (int)$_GET['available_for_project'] : null;
        
        if (strlen($query) < 2 && !$activeOnly && !$availableForProject) {
            echo json_encode(['success' => true, 'data' => []]);
            return;
        }
        
        try {
            $sql = "SELECT id, username, email, first_name, last_name, role FROM users WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            
            if (!empty($query)) {
                $sql .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
                $searchTerm = "%$query%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }
            
            if ($availableForProject) {
                $sql .= " AND id NOT IN (
                    SELECT pm.user_id FROM project_members pm WHERE pm.project_id = ?
                    UNION 
                    SELECT p.owner_id FROM projects p WHERE p.id = ?
                )";
                $params = array_merge($params, [$availableForProject, $availableForProject]);
            }
            
            $sql .= " ORDER BY username ASC LIMIT 10";
            
            $users = $this->db->fetchAll($sql, $params);
            
            // Formatta per autocomplete
            $results = array_map(function($user) {
                return [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'full_name' => trim($user['first_name'] . ' ' . $user['last_name']),
                    'role' => $user['role'],
                    'display' => $user['username'] . ' (' . $user['email'] . ')'
                ];
            }, $users);
            
            echo json_encode(['success' => true, 'data' => $results]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Ottieni membri di un progetto
     */
    public function getProjectMembers(int $projectId): void 
    {
        AuthMiddleware::check();
        
        header('Content-Type: application/json');
        
        try {
            // Verifica accesso al progetto
            $currentUser = AuthMiddleware::getCurrentUser();
            $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$projectId]);
            
            if (!$project) {
                echo json_encode(['success' => false, 'error' => 'Progetto non trovato']);
                return;
            }
            
            // Verifica se l'utente può accedere al progetto
            $hasAccess = false;
            if ($currentUser['role'] === 'admin' || $project['owner_id'] == $currentUser['id']) {
                $hasAccess = true;
            } else {
                $membership = $this->db->fetch(
                    "SELECT id FROM project_members WHERE project_id = ? AND user_id = ?",
                    [$projectId, $currentUser['id']]
                );
                $hasAccess = (bool)$membership;
            }
            
            if (!$hasAccess) {
                echo json_encode(['success' => false, 'error' => 'Accesso negato al progetto']);
                return;
            }
            
            $members = $this->db->fetchAll(
                "SELECT u.id as user_id, u.username, u.email, u.first_name, u.last_name, u.role,
                        pm.role as project_role, pm.assigned_at,
                        'member' as membership_type
                 FROM users u
                 JOIN project_members pm ON u.id = pm.user_id
                 WHERE pm.project_id = ? AND u.is_active = 1
                 
                 UNION
                 
                 SELECT u.id as user_id, u.username, u.email, u.first_name, u.last_name, u.role,
                        'owner' as project_role, p.created_at as assigned_at,
                        'owner' as membership_type
                 FROM users u
                 JOIN projects p ON u.id = p.owner_id
                 WHERE p.id = ? AND u.is_active = 1
                 
                 ORDER BY membership_type ASC, assigned_at ASC",
                [$projectId, $projectId]
            );
            
            echo json_encode(['success' => true, 'data' => $members]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Ottieni membri di un progetto per le select (formato semplificato)
     */
    public function getProjectMembersForSelect(int $projectId): void 
    {
        try {
            AuthMiddleware::check();
            
            header('Content-Type: application/json');
            
            // Verifica accesso al progetto
            $currentUser = AuthMiddleware::getCurrentUser();
            $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$projectId]);
            
            if (!$project) {
                echo json_encode(['success' => false, 'error' => 'Progetto non trovato']);
                return;
            }
            
            // Verifica se l'utente può accedere al progetto
            $hasAccess = false;
            if ($currentUser['role'] === 'admin' || $project['owner_id'] == $currentUser['id']) {
                $hasAccess = true;
            } else {
                $membership = $this->db->fetch(
                    "SELECT id FROM project_members WHERE project_id = ? AND user_id = ?",
                    [$projectId, $currentUser['id']]
                );
                $hasAccess = (bool)$membership;
            }
            
            if (!$hasAccess) {
                echo json_encode(['success' => false, 'error' => 'Accesso negato al progetto']);
                return;
            }
            
            $members = $this->db->fetchAll(
                "SELECT u.id as user_id, u.username, u.email, u.first_name, u.last_name, 
                        pm.role as project_role, 'member' as membership_type
                 FROM users u
                 JOIN project_members pm ON u.id = pm.user_id
                 WHERE pm.project_id = ? AND u.is_active = 1
                 
                 UNION
                 
                 SELECT u.id as user_id, u.username, u.email, u.first_name, u.last_name,
                        'owner' as project_role, 'owner' as membership_type
                 FROM users u
                 JOIN projects p ON u.id = p.owner_id
                 WHERE p.id = ? AND u.is_active = 1
                 
                 ORDER BY membership_type ASC, username ASC",
                [$projectId, $projectId]
            );
            
            echo json_encode([
                'success' => true,
                'data' => $members
            ]);
            
        } catch (Exception $e) {
            error_log("Error getting project members: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Aggiungi membro a progetto
     */
    public function addMemberToProject(int $projectId): void 
    {
        AuthMiddleware::check();
        
        header('Content-Type: application/json');
        
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? null;
        $role = $input['role'] ?? 'tester';
        
        if (!$userId) {
            echo json_encode(['success' => false, 'error' => 'ID utente richiesto']);
            return;
        }
        
        try {
            // Verifica accesso (solo owner, admin o project_manager)
            $currentUser = AuthMiddleware::getCurrentUser();
            $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$projectId]);
            
            if (!$project) {
                echo json_encode(['success' => false, 'error' => 'Progetto non trovato']);
                return;
            }
            
            $canManage = ($currentUser['role'] === 'admin' || 
                         $project['owner_id'] == $currentUser['id'] || 
                         $currentUser['role'] === 'project_manager');
            
            if (!$canManage) {
                echo json_encode(['success' => false, 'error' => 'Non hai i permessi per gestire i membri']);
                return;
            }
            
            // Verifica che l'utente esista
            $user = $this->db->fetch("SELECT * FROM users WHERE id = ? AND is_active = 1", [$userId]);
            if (!$user) {
                echo json_encode(['success' => false, 'error' => 'Utente non trovato o non attivo']);
                return;
            }
            
            // Verifica che non sia già membro
            $existing = $this->db->fetch(
                "SELECT id FROM project_members WHERE project_id = ? AND user_id = ?",
                [$projectId, $userId]
            );
            
            if ($existing || $project['owner_id'] == $userId) {
                echo json_encode(['success' => false, 'error' => 'Utente già membro del progetto']);
                return;
            }
            
            // Aggiungi il membro
            $this->db->execute(
                "INSERT INTO project_members (project_id, user_id, role, assigned_at) VALUES (?, ?, ?, DATETIME('now'))",
                [$projectId, $userId, $role]
            );
            
            // Log dell'azione
            $this->logUserAction(
                'project_member_add', 
                $userId, 
                "Utente {$user['username']} aggiunto al progetto {$project['name']}"
            );
            
            echo json_encode(['success' => true, 'message' => 'Utente aggiunto al progetto']);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Rimuovi membro da progetto
     */
    public function removeMemberFromProject(int $projectId): void 
    {
        AuthMiddleware::check();
        
        header('Content-Type: application/json');
        
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? null;
        
        if (!$userId) {
            echo json_encode(['success' => false, 'error' => 'ID utente richiesto']);
            return;
        }
        
        try {
            // Verifica accesso
            $currentUser = AuthMiddleware::getCurrentUser();
            $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$projectId]);
            
            if (!$project) {
                echo json_encode(['success' => false, 'error' => 'Progetto non trovato']);
                return;
            }
            
            $canManage = ($currentUser['role'] === 'admin' || 
                         $project['owner_id'] == $currentUser['id'] || 
                         $currentUser['role'] === 'project_manager');
            
            if (!$canManage) {
                echo json_encode(['success' => false, 'error' => 'Non hai i permessi per gestire i membri']);
                return;
            }
            
            // Non permettere di rimuovere l'owner
            if ($project['owner_id'] == $userId) {
                echo json_encode(['success' => false, 'error' => 'Non puoi rimuovere il proprietario del progetto']);
                return;
            }
            
            // Rimuovi il membro
            $removed = $this->db->execute(
                "DELETE FROM project_members WHERE project_id = ? AND user_id = ?",
                [$projectId, $userId]
            );
            
            if ($removed > 0) {
                // Log dell'azione
                $user = $this->db->fetch("SELECT username FROM users WHERE id = ?", [$userId]);
                $this->logUserAction(
                    'project_member_remove', 
                    $userId, 
                    "Utente {$user['username']} rimosso dal progetto {$project['name']}"
                );
                
                echo json_encode(['success' => true, 'message' => 'Utente rimosso dal progetto']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Utente non era membro del progetto']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Valida i dati dell'utente
     */
    private function validateUser(array $data, bool $isCreate = true, ?int $userId = null): array 
    {
        $errors = [];
        
        // Username
        if (empty($data['username'])) {
            $errors[] = 'Username è obbligatorio';
        } elseif (strlen($data['username']) < 3) {
            $errors[] = 'Username deve essere di almeno 3 caratteri';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors[] = 'Username può contenere solo lettere, numeri e underscore';
        } else {
            // Verifica unicità username
            $existing = $this->db->fetch(
                "SELECT id FROM users WHERE username = ?" . ($userId ? " AND id != ?" : ""),
                $userId ? [$data['username'], $userId] : [$data['username']]
            );
            if ($existing) {
                $errors[] = 'Username già esistente';
            }
        }
        
        // Email
        if (empty($data['email'])) {
            $errors[] = 'Email è obbligatoria';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Formato email non valido';
        } else {
            // Verifica unicità email
            $existing = $this->db->fetch(
                "SELECT id FROM users WHERE email = ?" . ($userId ? " AND id != ?" : ""),
                $userId ? [$data['email'], $userId] : [$data['email']]
            );
            if ($existing) {
                $errors[] = 'Email già esistente';
            }
        }
        
        // Password (obbligatoria solo in creazione)
        if ($isCreate || !empty($data['password'])) {
            if (empty($data['password'])) {
                $errors[] = 'Password è obbligatoria';
            } elseif (strlen($data['password']) < 6) {
                $errors[] = 'Password deve essere di almeno 6 caratteri';
            }
            
            if ($data['password'] !== ($data['password_confirm'] ?? '')) {
                $errors[] = 'Le password non coincidono';
            }
        }
        
        // Ruolo
        if (!array_key_exists($data['role'], $this->config['roles'])) {
            $errors[] = 'Ruolo non valido';
        }
        
        return $errors;
    }
        /**
 * API: Ottieni dati di un singolo utente
 */
    public function getUserById(int $id): void 
    {
        try {
            AuthMiddleware::check();
        
            header('Content-Type: application/json');
        
            $user = $this->db->fetch(
                "SELECT id, username, email, first_name, last_name, role FROM users WHERE id = ? AND is_active = 1",
                [$id]
            );
        
            if ($user) {
                echo json_encode([
                    'success' => true,
                    'data' => $user
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => 'Utente non trovato'
                ]);
            }
        
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    
    /**
     * Log delle azioni sugli utenti
     */
    private function logUserAction(string $action, int $targetUserId, string $description): void 
    {
        try {
            $currentUser = AuthMiddleware::getCurrentUser();
            
            $this->db->execute(
                "INSERT INTO audit_logs (user_id, action, target_type, target_id, description, ip_address, created_at) 
                 VALUES (?, ?, 'user', ?, ?, ?, DATETIME('now'))",
                [
                    $currentUser['id'],
                    $action,
                    $targetUserId,
                    $description,
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]
            );
        } catch (Exception $e) {
            error_log("Error logging user action: " . $e->getMessage());
        }
    }
}