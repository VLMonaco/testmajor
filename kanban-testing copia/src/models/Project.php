<?php

/**
 * Project Model
 * Gestisce le operazioni sui progetti
 */
class Project 
{
    private $db;
    
    public $id;
    public $name;
    public $description;
    public $owner_id;
    public $status;
    public $start_date;
    public $end_date;
    public $created_at;
    public $updated_at;
    
    // Dati delle relazioni
    public $owner;
    public $members = [];

    public function __construct() 
    {
        $this->db = Database::getInstance();
    }

    /**
     * Trova un progetto per ID
     * @param int $id
     * @return Project|null
     */
    public static function findById(int $id): ?Project 
    {
        $project = new self();
        $projectData = $project->db->fetch(
            "SELECT * FROM projects WHERE id = ?", 
            [$id]
        );
        
        return $projectData ? $project->mapFromArray($projectData) : null;
    }

    /**
     * Ottiene tutti i progetti
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public static function getAll(int $limit = 50, int $offset = 0): array 
    {
        $project = new self();
        $projectsData = $project->db->fetchAll(
            "SELECT p.*, u.username as owner_username, u.first_name as owner_first_name, u.last_name as owner_last_name 
             FROM projects p 
             LEFT JOIN users u ON p.owner_id = u.id 
             ORDER BY p.created_at DESC 
             LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
        
        $projects = [];
        foreach ($projectsData as $projectData) {
            $projectObj = new self();
            $projects[] = $projectObj->mapFromArray($projectData);
        }
        
        return $projects;
    }

    /**
     * Ottiene i progetti di cui l'utente è owner o membro
     * @param int $userId
     * @return array
     */
    public static function getByUser(int $userId): array 
    {
        $project = new self();
        $projectsData = $project->db->fetchAll(
            "SELECT DISTINCT p.*, u.username as owner_username, u.first_name as owner_first_name, u.last_name as owner_last_name 
             FROM projects p 
             LEFT JOIN users u ON p.owner_id = u.id 
             LEFT JOIN project_members pm ON p.id = pm.project_id 
             WHERE p.owner_id = ? OR pm.user_id = ? 
             ORDER BY p.created_at DESC",
            [$userId, $userId]
        );
        
        $projects = [];
        foreach ($projectsData as $projectData) {
            $projectObj = new self();
            $projects[] = $projectObj->mapFromArray($projectData);
        }
        
        return $projects;
    }

    /**
     * Crea un nuovo progetto
     * @param array $data
     * @return Project|null
     */
    public static function create(array $data): ?Project 
    {
        $project = new self();
        
        // Validazione
        if (empty($data['name']) || empty($data['owner_id'])) {
            throw new Exception("Nome progetto e owner sono obbligatori");
        }
        
        $sql = "INSERT INTO projects (name, description, owner_id, status, start_date, end_date) 
                VALUES (?, ?, ?, ?, ?, ?)";
                
        $params = [
            $data['name'],
            $data['description'] ?? '',
            $data['owner_id'],
            $data['status'] ?? 'planning',
            $data['start_date'] ?? null,
            $data['end_date'] ?? null
        ];
        
        try {
            $project->db->execute($sql, $params);
            $projectId = $project->db->lastInsertId();
            
            // Crea le colonne Kanban di default
            $project->createDefaultKanbanColumns((int)$projectId);
            
            return self::findById((int)$projectId);
        } catch (Exception $e) {
            error_log("Error creating project: " . $e->getMessage());
            throw new Exception("Errore nella creazione del progetto");
        }
    }

    /**
     * Aggiorna il progetto corrente
     * @param array $data
     * @return bool
     */
    public function update(array $data): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile aggiornare progetto senza ID");
        }
        
        $fields = [];
        $params = [];
        
        $allowedFields = ['name', 'description', 'status', 'start_date', 'end_date'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return true;
        }
        
        $params[] = $this->id;
        $sql = "UPDATE projects SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        
        try {
            $rowsAffected = $this->db->execute($sql, $params);
            if ($rowsAffected > 0) {
                // Ricarica i dati
                $updatedProject = self::findById($this->id);
                if ($updatedProject) {
                    $this->mapFromArray((array)$updatedProject);
                }
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error updating project: " . $e->getMessage());
            throw new Exception("Errore nell'aggiornamento del progetto");
        }
    }

    /**
     * Elimina il progetto
     * @return bool
     */
    public function delete(): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile eliminare progetto senza ID");
        }
        
        try {
            $this->db->beginTransaction();
            
            // Elimina i membri del progetto
            $this->db->execute("DELETE FROM project_members WHERE project_id = ?", [$this->id]);
            
            // Elimina i test cases
            $this->db->execute("DELETE FROM test_cases WHERE project_id = ?", [$this->id]);
            
            // Elimina le colonne kanban
            $this->db->execute("DELETE FROM kanban_columns WHERE project_id = ?", [$this->id]);
            
            // Elimina il progetto
            $this->db->execute("DELETE FROM projects WHERE id = ?", [$this->id]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error deleting project: " . $e->getMessage());
            throw new Exception("Errore nell'eliminazione del progetto");
        }
    }

    /**
     * Aggiunge un membro al progetto
     * @param int $userId
     * @param string $role
     * @return bool
     */
    public function addMember(int $userId, string $role = 'tester'): bool 
    {
        if (!$this->id) {
            throw new Exception("Progetto non valido");
        }
        
        // Verifica che l'utente non sia già membro
        $existing = $this->db->fetch(
            "SELECT id FROM project_members WHERE project_id = ? AND user_id = ?",
            [$this->id, $userId]
        );
        
        if ($existing) {
            throw new Exception("L'utente è già membro del progetto");
        }
        
        try {
            $this->db->execute(
                "INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, ?)",
                [$this->id, $userId, $role]
            );
            return true;
        } catch (Exception $e) {
            error_log("Error adding project member: " . $e->getMessage());
            throw new Exception("Errore nell'aggiunta del membro");
        }
    }

    /**
     * Rimuove un membro dal progetto
     * @param int $userId
     * @return bool
     */
    public function removeMember(int $userId): bool 
    {
        if (!$this->id) {
            throw new Exception("Progetto non valido");
        }
        
        try {
            $rowsAffected = $this->db->execute(
                "DELETE FROM project_members WHERE project_id = ? AND user_id = ?",
                [$this->id, $userId]
            );
            return $rowsAffected > 0;
        } catch (Exception $e) {
            error_log("Error removing project member: " . $e->getMessage());
            throw new Exception("Errore nella rimozione del membro");
        }
    }

    /**
     * Ottiene i membri del progetto
     * @return array
     */
    public function getMembers(): array 
    {
        if (!$this->id) {
            return [];
        }
        
        $membersData = $this->db->fetchAll(
            "SELECT u.*, pm.role as project_role, pm.assigned_at as joined_at 
             FROM users u 
             JOIN project_members pm ON u.id = pm.user_id 
             WHERE pm.project_id = ? 
             ORDER BY pm.assigned_at ASC",
            [$this->id]
        );
        
        return $membersData;
    }

    /**
     * Verifica se un utente è membro del progetto
     * @param int $userId
     * @return bool
     */
    public function isMember(int $userId): bool 
    {
        if (!$this->id) {
            return false;
        }
        
        $result = $this->db->fetch(
            "SELECT id FROM project_members WHERE project_id = ? AND user_id = ? 
             UNION 
             SELECT id FROM projects WHERE id = ? AND owner_id = ?",
            [$this->id, $userId, $this->id, $userId]
        );
        
        return $result !== false;
    }

    /**
     * Ottiene le statistiche del progetto
     * @return array
     */
    public function getStats(): array 
    {
        if (!$this->id) {
            return [];
        }
        
        $stats = $this->db->fetch(
            "SELECT 
                COUNT(*) as total_test_cases,
                SUM(CASE WHEN test_status = 'passed' THEN 1 ELSE 0 END) as passed,
                SUM(CASE WHEN test_status = 'failed' THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN test_status = 'blocked' THEN 1 ELSE 0 END) as blocked,
                SUM(CASE WHEN test_status = 'not_started' THEN 1 ELSE 0 END) as not_started
             FROM test_cases 
             WHERE project_id = ?",
            [$this->id]
        );
        
        return $stats ?: [];
    }

    /**
     * Crea le colonne Kanban di default per un nuovo progetto
     * @param int $projectId
     */
    private function createDefaultKanbanColumns(int $projectId): void 
    {
        $defaultColumns = [
            ['name' => 'To Do', 'position' => 1, 'color' => '#6b7280'],
            ['name' => 'In Progress', 'position' => 2, 'color' => '#3b82f6'],
            ['name' => 'Testing', 'position' => 3, 'color' => '#f59e0b'],
            ['name' => 'Done', 'position' => 4, 'color' => '#10b981']
        ];
        
        foreach ($defaultColumns as $column) {
            $this->db->execute(
                "INSERT INTO kanban_columns (project_id, name, position, color) VALUES (?, ?, ?, ?)",
                [$projectId, $column['name'], $column['position'], $column['color']]
            );
        }
    }

    /**
     * Mappa i dati da array alle proprietà dell'oggetto
     * @param array $data
     * @return Project
     */
    private function mapFromArray(array $data): Project 
    {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? '';
        $this->description = $data['description'] ?? '';
        $this->owner_id = $data['owner_id'] ?? null;
        $this->status = $data['status'] ?? 'planning';
        $this->start_date = $data['start_date'] ?? null;
        $this->end_date = $data['end_date'] ?? null;
        $this->created_at = $data['created_at'] ?? '';
        $this->updated_at = $data['updated_at'] ?? '';
        
        // Dati owner se presenti
        if (isset($data['owner_username'])) {
            $this->owner = [
                'username' => $data['owner_username'],
                'first_name' => $data['owner_first_name'] ?? '',
                'last_name' => $data['owner_last_name'] ?? ''
            ];
        }
        
        return $this;
    }

    /**
     * Converte l'oggetto in array
     * @return array
     */
    public function toArray(): array 
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'owner_id' => $this->owner_id,
            'status' => $this->status,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'owner' => $this->owner,
            'members' => $this->members
        ];
    }
}