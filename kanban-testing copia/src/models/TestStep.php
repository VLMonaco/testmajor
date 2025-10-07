<?php

/**
 * TestStep Model
 * Gestisce le operazioni sui singoli step dei test cases
 */
class TestStep 
{
    private $db;
    
    public $id;
    public $test_case_id;
    public $step_number;
    public $description;
    public $expected_result;
    public $actual_result;
    public $step_status;
    public $notes;
    public $created_at;
    public $updated_at;

    public function __construct() 
    {
        $this->db = Database::getInstance();
    }

    /**
     * Trova uno step per ID
     */
    public static function findById(int $id): ?TestStep 
    {
        $step = new self();
        $stepData = $step->db->fetch(
            "SELECT * FROM test_steps WHERE id = ?", 
            [$id]
        );
        
        if (!$stepData) {
            return null;
        }
        
        return $step->hydrate($stepData);
    }

    /**
     * Ottieni tutti gli step di un test case
     */
    public static function getByTestCaseId(int $testCaseId): array 
    {
        $step = new self();
        $stepsData = $step->db->fetchAll(
            "SELECT * FROM test_steps WHERE test_case_id = ? ORDER BY step_number ASC", 
            [$testCaseId]
        );
        
        $steps = [];
        foreach ($stepsData as $stepData) {
            $stepInstance = new self();
            $steps[] = $stepInstance->hydrate($stepData);
        }
        
        return $steps;
    }

    /**
     * Salva lo step (crea nuovo o aggiorna esistente)
     */
    public function save(): bool 
    {
        try {
            if ($this->id) {
                // Aggiorna step esistente
                return $this->db->execute(
                    "UPDATE test_steps 
                     SET description = ?, expected_result = ?, actual_result = ?, 
                         step_status = ?, notes = ?, updated_at = DATETIME('now')
                     WHERE id = ?",
                    [
                        $this->description,
                        $this->expected_result,
                        $this->actual_result,
                        $this->step_status,
                        $this->notes,
                        $this->id
                    ]
                ) > 0;
            } else {
                // Crea nuovo step
                $result = $this->db->execute(
                    "INSERT INTO test_steps (test_case_id, step_number, description, expected_result, 
                                           actual_result, step_status, notes, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, DATETIME('now'), DATETIME('now'))",
                    [
                        $this->test_case_id,
                        $this->step_number,
                        $this->description,
                        $this->expected_result,
                        $this->actual_result,
                        $this->step_status ?: 'not_executed',
                        $this->notes
                    ]
                );
                
                if ($result > 0) {
                    $this->id = $this->db->lastInsertId();
                    return true;
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Error saving test step: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Elimina lo step
     */
    public function delete(): bool 
    {
        if (!$this->id) {
            return false;
        }
        
        try {
            return $this->db->execute(
                "DELETE FROM test_steps WHERE id = ?", 
                [$this->id]
            ) > 0;
        } catch (Exception $e) {
            error_log("Error deleting test step: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Elimina tutti gli step di un test case
     */
    public static function deleteByTestCaseId(int $testCaseId): bool 
    {
        $step = new self();
        try {
            return $step->db->execute(
                "DELETE FROM test_steps WHERE test_case_id = ?", 
                [$testCaseId]
            ) >= 0;
        } catch (Exception $e) {
            error_log("Error deleting test steps: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Riordina gli step di un test case
     */
    public static function reorderSteps(int $testCaseId, array $stepIds): bool 
    {
        $step = new self();
        
        try {
            $step->db->execute("BEGIN TRANSACTION");
            
            foreach ($stepIds as $index => $stepId) {
                $newStepNumber = $index + 1;
                $step->db->execute(
                    "UPDATE test_steps SET step_number = ?, updated_at = DATETIME('now') 
                     WHERE id = ? AND test_case_id = ?",
                    [$newStepNumber, $stepId, $testCaseId]
                );
            }
            
            $step->db->execute("COMMIT");
            return true;
            
        } catch (Exception $e) {
            $step->db->execute("ROLLBACK");
            error_log("Error reordering test steps: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Ottieni statistiche degli step per un test case
     */
    public static function getStepsStats(int $testCaseId): array 
    {
        $step = new self();
        $stats = $step->db->fetchAll(
            "SELECT step_status, COUNT(*) as count 
             FROM test_steps 
             WHERE test_case_id = ? 
             GROUP BY step_status",
            [$testCaseId]
        );
        
        $result = [
            'total' => 0,
            'not_executed' => 0,
            'passed' => 0,
            'failed' => 0,
            'blocked' => 0,
            'skipped' => 0
        ];
        
        foreach ($stats as $stat) {
            $result[$stat['step_status']] = (int)$stat['count'];
            $result['total'] += (int)$stat['count'];
        }
        
        return $result;
    }

    /**
     * Idrata l'oggetto con i dati del database
     */
    private function hydrate(array $data): TestStep 
    {
        $this->id = $data['id'];
        $this->test_case_id = $data['test_case_id'];
        $this->step_number = $data['step_number'];
        $this->description = $data['description'];
        $this->expected_result = $data['expected_result'];
        $this->actual_result = $data['actual_result'];
        $this->step_status = $data['step_status'];
        $this->notes = $data['notes'];
        $this->created_at = $data['created_at'];
        $this->updated_at = $data['updated_at'];
        
        return $this;
    }

    /**
     * Converte lo step in array
     */
    public function toArray(): array 
    {
        return [
            'id' => $this->id,
            'test_case_id' => $this->test_case_id,
            'step_number' => $this->step_number,
            'description' => $this->description,
            'expected_result' => $this->expected_result,
            'actual_result' => $this->actual_result,
            'step_status' => $this->step_status,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    /**
     * Valida i dati dello step
     */
    public function validate(): array 
    {
        $errors = [];
        
        if (empty(trim($this->description))) {
            $errors[] = 'La descrizione dello step è obbligatoria';
        }
        
        if (!is_numeric($this->step_number) || $this->step_number < 1) {
            $errors[] = 'Il numero dello step deve essere un numero positivo';
        }
        
        if (!is_numeric($this->test_case_id) || $this->test_case_id < 1) {
            $errors[] = 'ID del test case non valido';
        }
        
        $validStatuses = ['not_executed', 'passed', 'failed', 'blocked', 'skipped'];
        if ($this->step_status && !in_array($this->step_status, $validStatuses)) {
            $errors[] = 'Status dello step non valido';
        }
        
        return $errors;
    }
}
?>