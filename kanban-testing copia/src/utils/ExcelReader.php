<?php

/**
 * Simple Excel/XLSX Reader
 * Reads basic Excel files without external dependencies
 * Supports CSV and simple XLSX format
 */
class ExcelReader 
{
    private $file;
    private $extension;
    
    public function __construct(string $filePath) 
    {
        if (!file_exists($filePath)) {
            throw new Exception("File non trovato: $filePath");
        }
        
        $this->file = $filePath;
        $this->extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        if (!in_array($this->extension, ['csv', 'xlsx', 'xls'])) {
            throw new Exception("Formato file non supportato. Supportati: CSV, XLSX, XLS");
        }
    }
    
    /**
     * Legge il file e restituisce i dati come array
     * @return array
     */
    public function read(): array 
    {
        switch ($this->extension) {
            case 'csv':
                return $this->readCsv();
            case 'xlsx':
            case 'xls':
                return $this->readXlsx();
            default:
                throw new Exception("Formato non supportato");
        }
    }
    
    /**
     * Legge file CSV
     * @return array
     */
    private function readCsv(): array 
    {
        $data = [];
        $handle = fopen($this->file, 'r');
        
        if ($handle === false) {
            throw new Exception("Impossibile aprire il file CSV");
        }
        
        // Detect delimiter by reading first line
        $firstLine = fgets($handle);
        rewind($handle);
        
        $delimiter = ','; // default
        if ($firstLine) {
            $commaCount = substr_count($firstLine, ',');
            $semicolonCount = substr_count($firstLine, ';');
            
            if ($semicolonCount > $commaCount) {
                $delimiter = ';';
            }
        }
        
        $headers = null;
        $lineNumber = 0;
        
        // Debug: log which delimiter was detected
        error_log("CSV delimiter detected: '$delimiter'");
        
        while (($row = fgetcsv($handle, 1000, $delimiter, '"', "\\")) !== false) {
            $lineNumber++;
            
            if ($headers === null) {
                $headers = array_map('trim', $row);
                
                // Verifica che ci siano colonne nell'header
                if (empty($headers) || (count($headers) === 1 && empty($headers[0]))) {
                    fclose($handle);
                    throw new Exception("File CSV vuoto o header non valido");
                }
                continue;
            }
            
            // Salta righe vuote
            if (count($row) === 1 && empty($row[0])) {
                continue;
            }
            
            // Pulisce i dati della riga
            $row = array_map('trim', $row);
            
            // Verifica che il numero di colonne corrisponda
            if (count($headers) !== count($row)) {
                // Se ci sono meno colonne nei dati, riempi con stringhe vuote
                if (count($row) < count($headers)) {
                    $row = array_pad($row, count($headers), '');
                } else {
                    // Se ci sono più colonne nei dati, taglia le extra
                    $row = array_slice($row, 0, count($headers));
                }
            }
            
            try {
                $data[] = array_combine($headers, $row);
            } catch (Exception $e) {
                fclose($handle);
                throw new Exception("Errore riga $lineNumber: impossibile processare i dati. Verifica che tutte le righe abbiano lo stesso numero di colonne dell'header.");
            }
        }
        
        fclose($handle);
        
        if (empty($data)) {
            throw new Exception("File CSV non contiene dati validi");
        }
        
        return $data;
    }
    
    /**
     * Legge file XLSX (per ora redirect a CSV)
     * @return array
     */
    private function readXlsx(): array 
    {
        // Per ora supportiamo principalmente CSV per semplicità e affidabilità
        // XLSX richiede librerie più complesse come PhpSpreadsheet
        throw new Exception("
            Formato XLSX non completamente supportato. 
            
            Per importare i test case, salva il file Excel come CSV:
            1. Apri il file Excel
            2. File → Salva con nome
            3. Seleziona formato 'CSV (Comma delimited)'
            4. Riprova l'importazione
            
            Il CSV deve avere queste colonne:
            title,description,priority,assigned_to,column,tags,estimated_hours
        ");
    }
    
    /**
     * Fallback: suggerisce di salvare come CSV
     * @return array
     */
    private function fallbackToCsv(): array 
    {
        throw new Exception("
            Impossibile leggere il file Excel. 
            Per importare i test case, salva il file come CSV con le seguenti colonne:
            - title (obbligatorio)
            - description 
            - priority (high/medium/low)
            - assigned_to (username)
            - column (nome colonna kanban)
            - tags
            - estimated_hours
        ");
    }
    
    /**
     * Valida la struttura dei dati importati
     * @param array $data
     * @return array Dati validati
     */
    public static function validateImportData(array $data): array 
    {
        $validated = [];
        $requiredColumns = ['title'];
        $optionalColumns = ['description', 'priority', 'assigned_to', 'column', 'tags', 'estimated_hours'];
        
        foreach ($data as $index => $row) {
            $rowNum = $index + 2; // +2 perché inizia da 1 e il primo è header
            
            // Debug: log della riga per troubleshooting
            error_log("Processing row $rowNum: " . json_encode($row));
            
            // Verifica colonne obbligatorie
            foreach ($requiredColumns as $col) {
                if (!isset($row[$col]) || trim($row[$col]) === '') {
                    throw new Exception("Riga $rowNum: colonna '$col' obbligatoria mancante o vuota. Dati riga: " . json_encode($row));
                }
            }
            
            // Pulisce e valida i dati
            $cleanRow = [];
            $cleanRow['title'] = trim($row['title']);
            $cleanRow['description'] = trim($row['description'] ?? '');
            
            // Valida priorità
            $priority = strtolower(trim($row['priority'] ?? 'medium'));
            if (!in_array($priority, ['high', 'medium', 'low'])) {
                $priority = 'medium';
            }
            $cleanRow['priority'] = $priority;
            
            // Altri campi opzionali
            $cleanRow['assigned_to'] = trim($row['assigned_to'] ?? '');
            $cleanRow['column'] = trim($row['column'] ?? '');
            $cleanRow['tags'] = trim($row['tags'] ?? '');
            
            // Valida ore stimate
            $estimatedHours = trim($row['estimated_hours'] ?? '');
            if ($estimatedHours !== '' && !is_numeric($estimatedHours)) {
                throw new Exception("Riga $rowNum: 'estimated_hours' deve essere un numero");
            }
            $cleanRow['estimated_hours'] = $estimatedHours !== '' ? (float)$estimatedHours : null;
            
            $validated[] = $cleanRow;
        }
        
        return $validated;
    }
    
    /**
     * Ottiene template CSV per esempio
     * @return string
     */
    public static function getTemplate(): string 
    {
        return "title,description,priority,assigned_to,column,tags,estimated_hours\n" .
               "\"Test Login Functionality\",\"Verify user can login with valid credentials\",\"high\",\"admin\",\"To Do\",\"login;authentication\",\"2\"\n" .
               "\"Test Registration Form\",\"Check all validation rules work correctly\",\"medium\",\"\",\"To Do\",\"registration;validation\",\"3\"\n" .
               "\"Database Connection Test\",\"Ensure database connectivity is stable\",\"low\",\"\",\"In Progress\",\"database;infrastructure\",\"1\"";
    }
}