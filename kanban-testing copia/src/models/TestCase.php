<?php

/**
 * TestCase Model
 * Gestisce le operazioni sui test cases
 */
class TestCase 
{
    private $db;
    
    public $id;
    public $project_id;
    public $title;
    public $description;
    public $assigned_to;
    public $column_id;
    public $position;
    public $priority;
    public $test_status;
    public $tags;
    public $attachments;
    public $estimated_hours;
    public $actual_hours;
    public $created_by;
    public $created_at;
    public $updated_at;
    
    // Dati delle relazioni
    public $assignee;
    public $column;
    public $project;

    public function __construct() 
    {
        $this->db = Database::getInstance();
    }

    /**
     * Trova un test case per ID
     * @param int $id
     * @return TestCase|null
     */
    public static function findById(int $id): ?TestCase 
    {
        $testCase = new self();
        $testCaseData = $testCase->db->fetch(
            "SELECT tc.*, u.username as assignee_username, u.first_name as assignee_first_name, u.last_name as assignee_last_name,
                    kc.name as column_name, kc.color as column_color, kc.position as column_position,
                    p.name as project_name
             FROM test_cases tc 
             LEFT JOIN users u ON tc.assigned_to = u.id 
             LEFT JOIN kanban_columns kc ON tc.column_id = kc.id
             LEFT JOIN projects p ON tc.project_id = p.id
             WHERE tc.id = ?", 
            [$id]
        );
        
        return $testCaseData ? $testCase->mapFromArray($testCaseData) : null;
    }

    /**
     * Ottiene tutti i test cases di un progetto
     * @param int $projectId
     * @param array $filters
     * @return array
     */
    public static function getByProject(int $projectId, array $filters = []): array 
    {
        $testCase = new self();
        $sql = "SELECT tc.*, u.username as assignee_username, u.first_name as assignee_first_name, u.last_name as assignee_last_name,
                       kc.name as column_name, kc.color as column_color, kc.position as column_position
                FROM test_cases tc 
                LEFT JOIN users u ON tc.assigned_to = u.id 
                LEFT JOIN kanban_columns kc ON tc.column_id = kc.id
                WHERE tc.project_id = ?";
        
        $params = [$projectId];
        
        // Applica filtri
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
        
        if (!empty($filters['column_id'])) {
            $sql .= " AND tc.column_id = ?";
            $params[] = $filters['column_id'];
        }
        
        $sql .= " ORDER BY kc.position ASC, tc.position ASC, tc.created_at ASC";
        
        $testCasesData = $testCase->db->fetchAll($sql, $params);
        
        $testCases = [];
        foreach ($testCasesData as $testCaseData) {
            $testCaseObj = new self();
            $testCases[] = $testCaseObj->mapFromArray($testCaseData);
        }
        
        return $testCases;
    }

    /**
     * Ottiene test cases raggruppati per colonna
     * @param int $projectId
     * @param array $filters
     * @return array
     */
    public static function getByProjectGroupedByColumn(int $projectId, array $filters = []): array 
    {
        $testCase = new self();
        
        // Prima ottieni le colonne del progetto
        $columns = $testCase->db->fetchAll(
            "SELECT * FROM kanban_columns WHERE project_id = ? ORDER BY position ASC",
            [$projectId]
        );
        
        $result = [];
        
        foreach ($columns as $column) {
            $columnFilters = array_merge($filters, ['column_id' => $column['id']]);
            $testCases = self::getByProject($projectId, $columnFilters);
            
            $result[] = [
                'column' => $column,
                'test_cases' => $testCases
            ];
        }
        
        return $result;
    }

    /**
     * Crea un nuovo test case
     * @param array $data
     * @return TestCase|null
     */
    public static function create(array $data): ?TestCase 
    {
        $testCase = new self();
        
        // Enhanced validation
        $required = ['title', 'project_id', 'created_by'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Campo obbligatorio mancante: $field");
            }
        }
        
        // Se non specificata, trova la prima colonna del progetto
        if (empty($data['column_id'])) {
            $firstColumn = $testCase->db->fetch(
                "SELECT id FROM kanban_columns WHERE project_id = ? ORDER BY position ASC LIMIT 1",
                [$data['project_id']]
            );
            
            if (!$firstColumn) {
                throw new Exception("Nessuna colonna kanban trovata per il progetto {$data['project_id']}");
            }
            
            $data['column_id'] = $firstColumn['id'];
        }
        
        // Verifica che la colonna esista
        if ($data['column_id']) {
            $columnExists = $testCase->db->fetch(
                "SELECT id FROM kanban_columns WHERE id = ? AND project_id = ?",
                [$data['column_id'], $data['project_id']]
            );
            
            if (!$columnExists) {
                throw new Exception("Colonna non valida per il progetto specificato");
            }
        }
        
        // Calcola la posizione (ultima nella colonna)
        if (!isset($data['position'])) {
            $lastPosition = $testCase->db->fetch(
                "SELECT MAX(position) as max_pos FROM test_cases WHERE column_id = ?",
                [$data['column_id']]
            );
            $data['position'] = ($lastPosition['max_pos'] ?? 0) + 1;
        }
        
        $sql = "INSERT INTO test_cases (project_id, title, description, assigned_to, column_id, position, priority, test_status, tags, estimated_hours, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
        $params = [
            $data['project_id'],
            $data['title'],
            $data['description'] ?? '',
            $data['assigned_to'] ?? null,
            $data['column_id'],
            $data['position'],
            $data['priority'] ?? 'medium',
            $data['test_status'] ?? 'not_started',
            $data['tags'] ?? '',
            $data['estimated_hours'] ?? null,
            $data['created_by']
        ];
        
        try {
            $rowsAffected = $testCase->db->execute($sql, $params);
            
            if ($rowsAffected === 0) {
                throw new Exception("Nessuna riga inserita nel database");
            }
            
            $testCaseId = $testCase->db->lastInsertId();
            
            if (!$testCaseId || $testCaseId === 0) {
                throw new Exception("ID test case non valido dopo l'inserimento");
            }
            
            $newTestCase = self::findById((int)$testCaseId);
            
            if (!$newTestCase) {
                throw new Exception("Test case creato ma non recuperabile (ID: $testCaseId)");
            }
            
            return $newTestCase;
            
        } catch (Exception $e) {
            error_log("Error creating test case: " . $e->getMessage());
            error_log("SQL: " . $sql);
            error_log("Params: " . json_encode($params));
            throw new Exception("Errore nella creazione del test case: " . $e->getMessage());
        }
    }

    /**
     * Aggiorna il test case corrente
     * @param array $data
     * @return bool
     */
    public function update(array $data): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile aggiornare test case senza ID");
        }
        
        $fields = [];
        $params = [];
        
        $allowedFields = ['title', 'description', 'assigned_to', 'priority', 'test_status', 'tags', 'estimated_hours', 'actual_hours'];
        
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
        $sql = "UPDATE test_cases SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        
        try {
            $rowsAffected = $this->db->execute($sql, $params);
            if ($rowsAffected > 0) {
                // Ricarica i dati
                $updatedTestCase = self::findById($this->id);
                if ($updatedTestCase) {
                    $this->mapFromArray((array)$updatedTestCase);
                }
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error updating test case: " . $e->getMessage());
            throw new Exception("Errore nell'aggiornamento del test case");
        }
    }

    /**
     * Sposta il test case in una nuova colonna/posizione
     * @param int $newColumnId
     * @param int $newPosition
     * @return bool
     */
    public function move(int $newColumnId, int $newPosition): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile spostare test case senza ID");
        }
        
        try {
            $this->db->beginTransaction();
            
            $oldColumnId = $this->column_id;
            $oldPosition = $this->position;
            
            // Se cambia colonna, riordina la colonna di origine
            if ($oldColumnId != $newColumnId) {
                $this->db->execute(
                    "UPDATE test_cases SET position = position - 1 WHERE column_id = ? AND position > ?",
                    [$oldColumnId, $oldPosition]
                );
            }
            
            // Sposta gli elementi nella nuova posizione
            if ($oldColumnId == $newColumnId && $newPosition > $oldPosition) {
                // Spostamento in basso nella stessa colonna
                $this->db->execute(
                    "UPDATE test_cases SET position = position - 1 WHERE column_id = ? AND position > ? AND position <= ?",
                    [$newColumnId, $oldPosition, $newPosition]
                );
            } elseif ($oldColumnId == $newColumnId && $newPosition < $oldPosition) {
                // Spostamento in alto nella stessa colonna
                $this->db->execute(
                    "UPDATE test_cases SET position = position + 1 WHERE column_id = ? AND position >= ? AND position < ?",
                    [$newColumnId, $newPosition, $oldPosition]
                );
            } else {
                // Spostamento in nuova colonna
                $this->db->execute(
                    "UPDATE test_cases SET position = position + 1 WHERE column_id = ? AND position >= ?",
                    [$newColumnId, $newPosition]
                );
            }
            
            // Aggiorna il test case corrente
            $this->db->execute(
                "UPDATE test_cases SET column_id = ?, position = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$newColumnId, $newPosition, $this->id]
            );
            
            $this->db->commit();
            
            // Ricarica i dati
            $updatedTestCase = self::findById($this->id);
            if ($updatedTestCase) {
                $this->mapFromArray((array)$updatedTestCase);
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error moving test case: " . $e->getMessage());
            throw new Exception("Errore nello spostamento del test case");
        }
    }

    /**
     * Elimina il test case
     * @return bool
     */
    public function delete(): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile eliminare test case senza ID");
        }
        
        try {
            $this->db->beginTransaction();
            
            // Elimina i commenti
            $this->db->execute("DELETE FROM test_case_comments WHERE test_case_id = ?", [$this->id]);
            
            // Riordina la colonna
            $this->db->execute(
                "UPDATE test_cases SET position = position - 1 WHERE column_id = ? AND position > ?",
                [$this->column_id, $this->position]
            );
            
            // Elimina il test case
            $this->db->execute("DELETE FROM test_cases WHERE id = ?", [$this->id]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error deleting test case: " . $e->getMessage());
            throw new Exception("Errore nell'eliminazione del test case");
        }
    }

    /**
     * Ottiene le statistiche per priorità
     * @param int $projectId
     * @return array
     */
    public static function getStatsByPriority(int $projectId): array 
    {
        $testCase = new self();
        return $testCase->db->fetchAll(
            "SELECT priority, COUNT(*) as count 
             FROM test_cases 
             WHERE project_id = ? 
             GROUP BY priority 
             ORDER BY CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END",
            [$projectId]
        );
    }

    /**
     * Ottiene le statistiche per status
     * @param int $projectId
     * @return array
     */
    public static function getStatsByStatus(int $projectId): array 
    {
        $testCase = new self();
        return $testCase->db->fetchAll(
            "SELECT test_status, COUNT(*) as count 
             FROM test_cases 
             WHERE project_id = ? 
             GROUP BY test_status 
             ORDER BY CASE test_status WHEN 'not_started' THEN 1 WHEN 'passed' THEN 2 WHEN 'failed' THEN 3 WHEN 'blocked' THEN 4 ELSE 5 END",
            [$projectId]
        );
    }

    /**
     * Mappa i dati da array alle proprietà dell'oggetto
     * @param array $data
     * @return TestCase
     */
    public function mapFromArray(array $data): TestCase 
    {
        $this->id = $data['id'] ?? null;
        $this->project_id = $data['project_id'] ?? null;
        $this->title = $data['title'] ?? '';
        $this->description = $data['description'] ?? '';
        $this->assigned_to = $data['assigned_to'] ?? null;
        $this->column_id = $data['column_id'] ?? null;
        $this->position = $data['position'] ?? 0;
        $this->priority = $data['priority'] ?? 'medium';
        $this->test_status = $data['test_status'] ?? 'not_started';
        $this->tags = $data['tags'] ?? '';
        $this->attachments = $data['attachments'] ?? '';
        $this->estimated_hours = $data['estimated_hours'] ?? null;
        $this->actual_hours = $data['actual_hours'] ?? null;
        $this->created_by = $data['created_by'] ?? null;
        $this->created_at = $data['created_at'] ?? '';
        $this->updated_at = $data['updated_at'] ?? '';
        
        // Dati relazioni
        if (isset($data['assignee_username'])) {
            $this->assignee = [
                'username' => $data['assignee_username'],
                'first_name' => $data['assignee_first_name'] ?? '',
                'last_name' => $data['assignee_last_name'] ?? ''
            ];
        }
        
        if (isset($data['column_name'])) {
            $this->column = [
                'name' => $data['column_name'],
                'color' => $data['column_color'] ?? '',
                'position' => $data['column_position'] ?? 0
            ];
        }
        
        if (isset($data['project_name'])) {
            $this->project = [
                'name' => $data['project_name']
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
            'project_id' => $this->project_id,
            'title' => $this->title,
            'description' => $this->description,
            'assigned_to' => $this->assigned_to,
            'column_id' => $this->column_id,
            'position' => $this->position,
            'priority' => $this->priority,
            'test_status' => $this->test_status,
            'tags' => $this->tags,
            'attachments' => $this->attachments,
            'estimated_hours' => $this->estimated_hours,
            'actual_hours' => $this->actual_hours,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'assignee' => $this->assignee,
            'column' => $this->column,
            'project' => $this->project
        ];
    }

    /**
     * Ottieni gli step di questo test case
     * @return array
     */
    public function getSteps(): array 
    {
        if (!$this->id) {
            return [];
        }
        
        require_once __DIR__ . '/TestStep.php';
        return TestStep::getByTestCaseId($this->id);
    }

    /**
     * Aggiungi step a questo test case
     * @param array $stepsData Array di step data
     * @return bool
     */
    public function setSteps(array $stepsData): bool 
    {
        if (!$this->id) {
            return false;
        }

        require_once __DIR__ . '/TestStep.php';
        
        try {
            // Elimina tutti gli step esistenti
            TestStep::deleteByTestCaseId($this->id);
            
            // Crea i nuovi step
            foreach ($stepsData as $stepData) {
                $step = new TestStep();
                $step->test_case_id = $this->id;
                $step->step_number = $stepData['step_number'] ?? 1;
                $step->description = $stepData['description'] ?? '';
                $step->expected_result = $stepData['expected_result'] ?? '';
                $step->actual_result = $stepData['actual_result'] ?? '';
                $step->step_status = $stepData['step_status'] ?? 'not_executed';
                $step->notes = $stepData['notes'] ?? '';
                
                if (!$step->save()) {
                    return false;
                }
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log("Error setting test steps: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Ottieni statistiche degli step
     * @return array
     */
    public function getStepsStats(): array 
    {
        if (!$this->id) {
            return ['total' => 0, 'not_executed' => 0, 'passed' => 0, 'failed' => 0, 'blocked' => 0, 'skipped' => 0];
        }
        
        require_once __DIR__ . '/TestStep.php';
        return TestStep::getStepsStats($this->id);
    }

    /**
     * Calcola il progresso percentuale basato sugli step
     * @return int
     */
    public function getStepsProgress(): int 
    {
        $stats = $this->getStepsStats();
        
        if ($stats['total'] == 0) {
            return 0;
        }
        
        $completed = $stats['passed'] + $stats['failed'] + $stats['skipped'];
        return round(($completed / $stats['total']) * 100);
    }

    /**
     * Determina lo status del test case basato sui suoi step
     * @return string
     */
    public function calculateStatusFromSteps(): string 
    {
        $stats = $this->getStepsStats();
        
        if ($stats['total'] == 0) {
            return $this->test_status;
        }
        
        // Se ci sono step bloccati, il test è bloccato
        if ($stats['blocked'] > 0) {
            return 'blocked';
        }
        
        // Se ci sono step falliti, il test è fallito
        if ($stats['failed'] > 0) {
            return 'failed';
        }
        
        // Se tutti gli step sono passati, il test è passato
        if ($stats['passed'] == $stats['total']) {
            return 'passed';
        }
        
        // Se alcuni step sono stati eseguiti ma non tutti
        $executed = $stats['passed'] + $stats['failed'] + $stats['skipped'];
        if ($executed > 0 && $executed < $stats['total']) {
            return 'in_progress';
        }
        
        // Nessuno step eseguito
        return 'not_started';
    }

    /**
     * Aggiorna lo status del test case basato sui suoi step
     * @return bool
     */
    public function updateStatusFromSteps(): bool 
    {
        $newStatus = $this->calculateStatusFromSteps();
        
        if ($newStatus !== $this->test_status) {
            $this->test_status = $newStatus;
            return $this->save();
        }
        
        return true;
    }

    /**
     * Converte l'oggetto in array con inclusi gli step
     * @param bool $includeSteps
     * @return array
     */
    public function toArrayWithSteps(bool $includeSteps = true): array 
    {
        $data = $this->toArray();
        
        if ($includeSteps) {
            $data['steps'] = [];
            foreach ($this->getSteps() as $step) {
                $data['steps'][] = $step->toArray();
            }
            $data['steps_stats'] = $this->getStepsStats();
            $data['steps_progress'] = $this->getStepsProgress();
        }
        
        return $data;
    }
}