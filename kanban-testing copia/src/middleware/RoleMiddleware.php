<?php
// src/middleware/RoleMiddleware.php - Versione pulita

class RoleMiddleware
{
    /**
     * Verifica se l'utente ha accesso ad un progetto specifico
     */
    public static function checkProjectAccess($projectId)
    {
        // Prima verifica l'autenticazione
        AuthMiddleware::check();
        
        $user = AuthMiddleware::getCurrentUser();
        if (!$user) {
            http_response_code(403);
            die('Accesso negato: utente non autenticato');
        }
        
        // Gli admin possono accedere a tutti i progetti
        if ($user['role'] === 'admin') {
            return true;
        }
        
        $db = Database::getInstance();
        
        // Verifica se l'utente è il proprietario del progetto
        $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
        if (!$project) {
            http_response_code(404);
            die('Progetto non trovato');
        }
        
        if ($project['owner_id'] == $user['id']) {
            return true;
        }
        
        // Verifica se l'utente è membro del progetto
        $membership = $db->fetch(
            "SELECT * FROM project_members WHERE project_id = ? AND user_id = ?", 
            [$projectId, $user['id']]
        );
        
        if (!$membership) {
            http_response_code(403);
            die('Accesso negato: non sei membro di questo progetto');
        }
        
        return true;
    }
    
    /**
     * Verifica se l'utente può modificare un progetto
     */
    public static function checkProjectEditAccess($projectId)
    {
        AuthMiddleware::check();
        $user = AuthMiddleware::getCurrentUser();
        
        // Admin possono modificare tutto
        if ($user['role'] === 'admin') {
            return true;
        }
        
        $db = Database::getInstance();
        
        // Solo il proprietario può modificare il progetto
        $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
        if (!$project) {
            http_response_code(404);
            die('Progetto non trovato');
        }
        
        if ($project['owner_id'] != $user['id']) {
            http_response_code(403);
            die('Accesso negato: solo il proprietario può modificare il progetto');
        }
        
        return true;
    }
    
    /**
     * Verifica se l'utente può gestire i membri di un progetto
     */
    public static function checkProjectMembershipAccess($projectId)
    {
        AuthMiddleware::check();
        $user = AuthMiddleware::getCurrentUser();
        
        // Admin e project_manager possono gestire membri
        if (in_array($user['role'], ['admin', 'project_manager'])) {
            return true;
        }
        
        $db = Database::getInstance();
        
        // Solo il proprietario può gestire i membri
        $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
        if (!$project) {
            http_response_code(404);
            die('Progetto non trovato');
        }
        
        if ($project['owner_id'] != $user['id']) {
            http_response_code(403);
            die('Accesso negato: solo il proprietario può gestire i membri');
        }
        
        return true;
    }
    
    /**
     * Verifica ruolo minimo richiesto
     */
    public static function requireRole($requiredRole)
    {
        AuthMiddleware::check();
        
        $user = AuthMiddleware::getCurrentUser();
        
        // Debug dettagliato se richiesto (opzionale - rimuovi in produzione)
        if (isset($_GET['debug'])) {
            echo "<div style='background: #f0f0f0; padding: 15px; margin: 10px; border: 1px solid #ccc;'>";
            echo "<h3>🔍 RoleMiddleware::requireRole Debug</h3>";
            echo "<p><strong>Required role:</strong> " . htmlspecialchars($requiredRole) . "</p>";
            echo "<p><strong>Current user:</strong></p>";
            echo "<pre>" . print_r($user, true) . "</pre>";
            echo "<p><strong>hasRole check:</strong> " . (AuthMiddleware::hasRole($requiredRole) ? '✅ YES' : '❌ NO') . "</p>";
            echo "<p><strong>hasMinRole check:</strong> " . (AuthMiddleware::hasMinRole($requiredRole) ? '✅ YES' : '❌ NO') . "</p>";
            
            // Test manuale della gerarchia
            $hierarchy = [
                'viewer' => 1,
                'tester' => 2,
                'project_manager' => 3,
                'admin' => 4
            ];
            
            $userLevel = $hierarchy[$user['role'] ?? ''] ?? 0;
            $requiredLevel = $hierarchy[$requiredRole] ?? 0;
            
            echo "<p><strong>Manual hierarchy check:</strong></p>";
            echo "<ul>";
            echo "<li>User level: " . $userLevel . " (role: " . ($user['role'] ?? 'none') . ")</li>";
            echo "<li>Required level: " . $requiredLevel . " (role: " . $requiredRole . ")</li>";
            echo "<li>Should pass: " . ($userLevel >= $requiredLevel ? '✅ YES' : '❌ NO') . "</li>";
            echo "</ul>";
            echo "</div>";
        }
        
        // Verifica principale
        if (!AuthMiddleware::hasMinRole($requiredRole)) {
            // Debug il fallimento
            if (isset($_GET['debug'])) {
                echo "<div style='background: #ffebee; padding: 15px; margin: 10px; border: 1px solid #f44336;'>";
                echo "<h3>❌ PERMISSION DENIED</h3>";
                echo "<p><strong>User role:</strong> " . htmlspecialchars($user['role'] ?? 'none') . "</p>";
                echo "<p><strong>Required role:</strong> " . htmlspecialchars($requiredRole) . "</p>";
                echo "</div>";
                exit(); // Stop qui per vedere il debug
            }
            
            http_response_code(403);
            
            // Messaggio di errore più dettagliato
            $userRole = $user['role'] ?? 'none';
            die("Accesso negato: ruolo '$requiredRole' richiesto. Il tuo ruolo attuale è: '$userRole'");
        }
        
        // Se arriviamo qui, l'accesso è consentito
        if (isset($_GET['debug'])) {
            echo "<div style='background: #e8f5e8; padding: 15px; margin: 10px; border: 1px solid #4caf50;'>";
            echo "<h3>✅ ACCESS GRANTED</h3>";
            echo "<p>User has sufficient permissions to access this resource.</p>";
            echo "</div>";
        }
        
        return true;
    }
    
    /**
     * Ottieni tutti i progetti accessibili dall'utente corrente
     */
    public static function getUserAccessibleProjects()
    {
        $user = AuthMiddleware::getCurrentUser();
        if (!$user) return [];
        
        $db = Database::getInstance();
        
        // Admin vedono tutti i progetti
        if ($user['role'] === 'admin') {
            return $db->fetchAll("SELECT * FROM projects ORDER BY created_at DESC");
        }
        
        // Altri utenti vedono solo i progetti di cui sono proprietari o membri
        $query = "
            SELECT DISTINCT p.*, 
                   CASE WHEN p.owner_id = ? THEN 'owner' ELSE 'member' END as user_role
            FROM projects p
            LEFT JOIN project_members pm ON p.id = pm.project_id
            WHERE p.owner_id = ? OR pm.user_id = ?
            ORDER BY p.created_at DESC
        ";
        
        return $db->fetchAll($query, [$user['id'], $user['id'], $user['id']]);
    }
    
    /**
     * Ottieni i membri di un progetto
     */
    public static function getProjectMembers($projectId)
    {
        // Verifica accesso al progetto
        self::checkProjectAccess($projectId);
        
        $db = Database::getInstance();
        
        // Query corretta con le colonne reali del database
        $query = "
            SELECT u.id, u.username, u.email, u.role as user_role, 
                   pm.role as project_role, pm.assigned_at,
                   CASE WHEN p.owner_id = u.id THEN 1 ELSE 0 END as is_owner
            FROM users u
            LEFT JOIN project_members pm ON u.id = pm.user_id AND pm.project_id = ?
            JOIN projects p ON p.id = ?
            WHERE pm.user_id IS NOT NULL OR p.owner_id = u.id
            ORDER BY is_owner DESC, pm.assigned_at ASC
        ";
        
        return $db->fetchAll($query, [$projectId, $projectId]);
    }
    
    /**
     * Aggiungi un utente al progetto
     */
    public static function addUserToProject($projectId, $userId, $role = 'tester')
    {
        // Verifica permessi per gestire membri
        self::checkProjectMembershipAccess($projectId);
        
        $db = Database::getInstance();
        
        // Verifica che l'utente esista
        $user = $db->fetch("SELECT id FROM users WHERE id = ?", [$userId]);
        if (!$user) {
            throw new Exception("Utente non trovato");
        }
        
        // Verifica che l'utente non sia già il proprietario
        $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
        if ($project && $project['owner_id'] == $userId) {
            throw new Exception("L'utente è già il proprietario del progetto");
        }
        
        // Verifica che non sia già membro
        $existing = $db->fetch(
            "SELECT id FROM project_members WHERE project_id = ? AND user_id = ?", 
            [$projectId, $userId]
        );
        
        if ($existing) {
            throw new Exception("L'utente è già membro del progetto");
        }
        
        // Valida il ruolo
        $validRoles = ['manager', 'tester', 'viewer'];
        if (!in_array($role, $validRoles)) {
            $role = 'tester'; // Default sicuro
        }
        
        // Aggiungi il membro (usa assigned_at che è la colonna reale)
        $db->execute(
            "INSERT INTO project_members (project_id, user_id, role, assigned_at) VALUES (?, ?, ?, DATETIME('now'))",
            [$projectId, $userId, $role]
        );
        
        return true;
    }
    
    /**
     * Rimuovi un utente dal progetto
     */
    public static function removeUserFromProject($projectId, $userId)
    {
        // Verifica permessi per gestire membri
        self::checkProjectMembershipAccess($projectId);
        
        $db = Database::getInstance();
        
        // Non può rimuovere il proprietario
        $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
        if ($project['owner_id'] == $userId) {
            throw new Exception("Non puoi rimuovere il proprietario del progetto");
        }
        
        // Rimuovi il membro
        $result = $db->execute(
            "DELETE FROM project_members WHERE project_id = ? AND user_id = ?",
            [$projectId, $userId]
        );
        
        if ($result === 0) {
            throw new Exception("Utente non trovato nei membri del progetto");
        }
        
        return true;
    }
    
    /**
     * Aggiorna il ruolo di un membro nel progetto
     */
    public static function updateUserProjectRole($projectId, $userId, $newRole)
    {
        // Verifica permessi per gestire membri
        self::checkProjectMembershipAccess($projectId);
        
        $db = Database::getInstance();
        
        // Valida il ruolo
        $validRoles = ['manager', 'tester', 'viewer'];
        if (!in_array($newRole, $validRoles)) {
            throw new Exception("Ruolo non valido");
        }
        
        // Non può modificare il proprietario
        $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
        if ($project['owner_id'] == $userId) {
            throw new Exception("Non puoi modificare il ruolo del proprietario");
        }
        
        // Aggiorna il ruolo
        $result = $db->execute(
            "UPDATE project_members SET role = ? WHERE project_id = ? AND user_id = ?",
            [$newRole, $projectId, $userId]
        );
        
        if ($result === 0) {
            throw new Exception("Utente non trovato nei membri del progetto");
        }
        
        return true;
    }
    
    /**
     * Verifica se un utente ha un ruolo specifico in un progetto
     */
    public static function hasProjectRole($projectId, $userId, $role)
    {
        $db = Database::getInstance();
        
        // Verifica se è il proprietario
        if ($role === 'owner') {
            $project = $db->fetch("SELECT owner_id FROM projects WHERE id = ?", [$projectId]);
            return $project && $project['owner_id'] == $userId;
        }
        
        // Verifica il ruolo come membro
        $member = $db->fetch(
            "SELECT role FROM project_members WHERE project_id = ? AND user_id = ?",
            [$projectId, $userId]
        );
        
        return $member && $member['role'] === $role;
    }
    
    /**
     * Ottieni statistiche dei progetti per un utente
     */
    public static function getUserProjectStats($userId)
    {
        $db = Database::getInstance();
        
        $stats = [
            'owned' => 0,
            'member' => 0,
            'total' => 0,
            'by_role' => [
                'manager' => 0,
                'tester' => 0,
                'viewer' => 0
            ]
        ];
        
        // Progetti di proprietà
        $owned = $db->fetch(
            "SELECT COUNT(*) as count FROM projects WHERE owner_id = ?",
            [$userId]
        );
        $stats['owned'] = $owned['count'] ?? 0;
        
        // Progetti come membro
        $member = $db->fetch(
            "SELECT COUNT(*) as count FROM project_members WHERE user_id = ?",
            [$userId]
        );
        $stats['member'] = $member['count'] ?? 0;
        
        // Progetti per ruolo
        $roleStats = $db->fetchAll(
            "SELECT role, COUNT(*) as count FROM project_members WHERE user_id = ? GROUP BY role",
            [$userId]
        );
        
        foreach ($roleStats as $roleStat) {
            $stats['by_role'][$roleStat['role']] = $roleStat['count'];
        }
        
        $stats['total'] = $stats['owned'] + $stats['member'];
        
        return $stats;
    }
    
    /**
     * Ottieni tutti gli utenti disponibili per essere aggiunti a un progetto
     */
    public static function getAvailableUsersForProject($projectId)
    {
        $db = Database::getInstance();
        
        $query = "
            SELECT u.id, u.username, u.email, u.role 
            FROM users u 
            WHERE u.id NOT IN (
                SELECT pm.user_id FROM project_members pm WHERE pm.project_id = ?
                UNION 
                SELECT p.owner_id FROM projects p WHERE p.id = ?
            )
            ORDER BY u.username ASC
        ";
        
        return $db->fetchAll($query, [$projectId, $projectId]);
    }
}