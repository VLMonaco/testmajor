<?php

/**
 * AuditLog Model
 * Gestisce il logging delle azioni degli utenti per tracciabilità
 */
class AuditLog 
{
    private $db;
    
    public $id;
    public $user_id;
    public $action;
    public $target_type;
    public $target_id;
    public $description;
    public $ip_address;
    public $user_agent;
    public $created_at;
    
    // Dati delle relazioni
    public $user;

    public function __construct() 
    {
        $this->db = Database::getInstance();
    }

    /**
     * Crea un nuovo log di audit
     * @param array $data Dati del log
     * @return AuditLog|null
     */
    public static function create(array $data): ?AuditLog 
    {
        $auditLog = new self();
        
        // Validazione base
        if (empty($data['user_id']) || empty($data['action'])) {
            throw new Exception("User ID e action sono obbligatori per l'audit log");
        }
        
        $sql = "INSERT INTO audit_logs (user_id, action, target_type, target_id, description, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'))";
                
        $params = [
            $data['user_id'],
            $data['action'],
            $data['target_type'] ?? null,
            $data['target_id'] ?? null,
            $data['description'] ?? '',
            $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $data['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        try {
            $auditLog->db->execute($sql, $params);
            $logId = $auditLog->db->lastInsertId();
            return self::findById((int)$logId);
        } catch (Exception $e) {
            error_log("Error creating audit log: " . $e->getMessage());
            return null; // Non bloccare l'operazione principale se il log fallisce
        }
    }

    /**
     * Trova un log per ID
     * @param int $id
     * @return AuditLog|null
     */
    public static function findById(int $id): ?AuditLog 
    {
        $auditLog = new self();
        $logData = $auditLog->db->fetch(
            "SELECT al.*, u.username, u.first_name, u.last_name 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             WHERE al.id = ?", 
            [$id]
        );
        
        return $logData ? $auditLog->mapFromArray($logData) : null;
    }

    /**
     * Ottiene tutti i log con filtri
     * @param array $filters Filtri di ricerca
     * @param int $limit Limite risultati
     * @param int $offset Offset per paginazione
     * @return array
     */
    public static function getAll(array $filters = [], int $limit = 50, int $offset = 0): array 
    {
        $auditLog = new self();
        
        $whereClause = "WHERE 1=1";
        $params = [];
        
        // Filtro per utente
        if (!empty($filters['user_id'])) {
            $whereClause .= " AND al.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        // Filtro per azione
        if (!empty($filters['action'])) {
            $whereClause .= " AND al.action = ?";
            $params[] = $filters['action'];
        }
        
        // Filtro per tipo target
        if (!empty($filters['target_type'])) {
            $whereClause .= " AND al.target_type = ?";
            $params[] = $filters['target_type'];
        }
        
        // Filtro per ID target
        if (!empty($filters['target_id'])) {
            $whereClause .= " AND al.target_id = ?";
            $params[] = $filters['target_id'];
        }
        
        // Filtro per data
        if (!empty($filters['date_from'])) {
            $whereClause .= " AND DATE(al.created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereClause .= " AND DATE(al.created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        // Ricerca testuale nella descrizione
        if (!empty($filters['search'])) {
            $whereClause .= " AND al.description LIKE ?";
            $params[] = "%{$filters['search']}%";
        }
        
        $logsData = $auditLog->db->fetchAll(
            "SELECT al.*, u.username, u.first_name, u.last_name 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             $whereClause 
             ORDER BY al.created_at DESC 
             LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        
        $logs = [];
        foreach ($logsData as $logData) {
            $logObj = new self();
            $logs[] = $logObj->mapFromArray($logData);
        }
        
        return $logs;
    }

    /**
     * Conta i log con filtri
     * @param array $filters
     * @return int
     */
    public static function count(array $filters = []): int 
    {
        $auditLog = new self();
        
        $whereClause = "WHERE 1=1";
        $params = [];
        
        // Applica gli stessi filtri del metodo getAll
        if (!empty($filters['user_id'])) {
            $whereClause .= " AND user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['action'])) {
            $whereClause .= " AND action = ?";
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['target_type'])) {
            $whereClause .= " AND target_type = ?";
            $params[] = $filters['target_type'];
        }
        
        if (!empty($filters['target_id'])) {
            $whereClause .= " AND target_id = ?";
            $params[] = $filters['target_id'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereClause .= " AND DATE(created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereClause .= " AND DATE(created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        if (!empty($filters['search'])) {
            $whereClause .= " AND description LIKE ?";
            $params[] = "%{$filters['search']}%";
        }
        
        $result = $auditLog->db->fetch(
            "SELECT COUNT(*) as count FROM audit_logs $whereClause",
            $params
        );
        
        return (int)($result['count'] ?? 0);
    }

    /**
     * Ottiene i log per un utente specifico
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public static function getByUser(int $userId, int $limit = 20): array 
    {
        return self::getAll(['user_id' => $userId], $limit);
    }

    /**
     * Ottiene i log per un target specifico
     * @param string $targetType
     * @param int $targetId
     * @param int $limit
     * @return array
     */
    public static function getByTarget(string $targetType, int $targetId, int $limit = 20): array 
    {
        return self::getAll([
            'target_type' => $targetType,
            'target_id' => $targetId
        ], $limit);
    }

    /**
     * Metodi di convenienza per logging di azioni specifiche
     */
    
    /**
     * Log di autenticazione
     * @param int $userId
     * @param bool $success
     * @param string $method Metodo di autenticazione (login, logout, etc.)
     */
    public static function logAuth(int $userId, bool $success, string $method = 'login'): void 
    {
        self::create([
            'user_id' => $userId,
            'action' => 'auth_' . $method,
            'target_type' => 'user',
            'target_id' => $userId,
            'description' => $success ? 
                "Autenticazione riuscita ($method)" : 
                "Tentativo di autenticazione fallito ($method)"
        ]);
    }

    /**
     * Log di azioni sui progetti
     * @param int $userId
     * @param string $action (create, update, delete, view)
     * @param int $projectId
     * @param string $description
     */
    public static function logProject(int $userId, string $action, int $projectId, string $description = ''): void 
    {
        self::create([
            'user_id' => $userId,
            'action' => 'project_' . $action,
            'target_type' => 'project',
            'target_id' => $projectId,
            'description' => $description ?: "Azione $action su progetto"
        ]);
    }

    /**
     * Log di azioni sui test case
     * @param int $userId
     * @param string $action
     * @param int $testCaseId
     * @param string $description
     */
    public static function logTestCase(int $userId, string $action, int $testCaseId, string $description = ''): void 
    {
        self::create([
            'user_id' => $userId,
            'action' => 'testcase_' . $action,
            'target_type' => 'test_case',
            'target_id' => $testCaseId,
            'description' => $description ?: "Azione $action su test case"
        ]);
    }

    /**
     * Log di azioni sugli utenti
     * @param int $userId User che esegue l'azione
     * @param string $action
     * @param int $targetUserId User target dell'azione
     * @param string $description
     */
    public static function logUser(int $userId, string $action, int $targetUserId, string $description = ''): void 
    {
        self::create([
            'user_id' => $userId,
            'action' => 'user_' . $action,
            'target_type' => 'user',
            'target_id' => $targetUserId,
            'description' => $description ?: "Azione $action su utente"
        ]);
    }

    /**
     * Pulisce i log vecchi
     * @param int $days Numero di giorni da mantenere
     * @return int Numero di record eliminati
     */
    public static function cleanup(int $days = 90): int 
    {
        $auditLog = new self();
        
        try {
            $rowsAffected = $auditLog->db->execute(
                "DELETE FROM audit_logs WHERE created_at < DATETIME('now', '-' || ? || ' days')",
                [$days]
            );
            
            return $rowsAffected;
        } catch (Exception $e) {
            error_log("Error cleaning up audit logs: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Ottiene statistiche sui log
     * @param array $filters
     * @return array
     */
    public static function getStats(array $filters = []): array 
    {
        $auditLog = new self();
        
        $whereClause = "WHERE 1=1";
        $params = [];
        
        // Applica filtri base
        if (!empty($filters['date_from'])) {
            $whereClause .= " AND DATE(created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereClause .= " AND DATE(created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        // Statistiche per azione
        $actionStats = $auditLog->db->fetchAll(
            "SELECT action, COUNT(*) as count 
             FROM audit_logs $whereClause 
             GROUP BY action 
             ORDER BY count DESC",
            $params
        );
        
        // Statistiche per utente (top 10)
        $userStats = $auditLog->db->fetchAll(
            "SELECT al.user_id, u.username, COUNT(*) as count 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             $whereClause 
             GROUP BY al.user_id 
             ORDER BY count DESC 
             LIMIT 10",
            $params
        );
        
        // Statistiche per giorno (ultimi 30 giorni)
        $dailyStats = $auditLog->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM audit_logs 
             WHERE created_at >= DATETIME('now', '-30 days') 
             GROUP BY DATE(created_at) 
             ORDER BY date DESC",
            []
        );
        
        return [
            'actions' => $actionStats,
            'users' => $userStats,
            'daily' => $dailyStats,
            'total' => self::count($filters)
        ];
    }

    /**
     * Mappa i dati da array alle proprietà dell'oggetto
     * @param array $data
     * @return AuditLog
     */
    private function mapFromArray(array $data): AuditLog 
    {
        $this->id = $data['id'] ?? null;
        $this->user_id = $data['user_id'] ?? null;
        $this->action = $data['action'] ?? '';
        $this->target_type = $data['target_type'] ?? null;
        $this->target_id = $data['target_id'] ?? null;
        $this->description = $data['description'] ?? '';
        $this->ip_address = $data['ip_address'] ?? '';
        $this->user_agent = $data['user_agent'] ?? '';
        $this->created_at = $data['created_at'] ?? '';
        
        // Dati utente se presenti
        if (isset($data['username'])) {
            $this->user = [
                'username' => $data['username'],
                'first_name' => $data['first_name'] ?? '',
                'last_name' => $data['last_name'] ?? ''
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
            'user_id' => $this->user_id,
            'action' => $this->action,
            'target_type' => $this->target_type,
            'target_id' => $this->target_id,
            'description' => $this->description,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at,
            'user' => $this->user
        ];
    }

    /**
     * Ottiene una descrizione human-readable dell'azione
     * @return string
     */
    public function getActionDescription(): string 
    {
        $actionMap = [
            'auth_login' => 'Login effettuato',
            'auth_logout' => 'Logout effettuato',
            'auth_failed' => 'Tentativo di login fallito',
            'project_create' => 'Progetto creato',
            'project_update' => 'Progetto modificato',
            'project_delete' => 'Progetto eliminato',
            'project_view' => 'Progetto visualizzato',
            'testcase_create' => 'Test case creato',
            'testcase_update' => 'Test case modificato',
            'testcase_delete' => 'Test case eliminato',
            'testcase_move' => 'Test case spostato',
            'user_create' => 'Utente creato',
            'user_update' => 'Utente modificato',
            'user_delete' => 'Utente eliminato'
        ];
        
        return $actionMap[$this->action] ?? $this->action;
    }
}