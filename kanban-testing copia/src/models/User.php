<?php

/**
 * User Model
 * Gestisce le operazioni sugli utenti e l'autenticazione
 */
class User 
{
    private $db;
    
    public $id;
    public $username;
    public $email;
    public $first_name;
    public $last_name;
    public $role;
    public $is_active;
    public $created_at;
    public $updated_at;

    public function __construct() 
    {
        $this->db = Database::getInstance();
    }

    /**
     * Trova un utente per ID
     * @param int $id
     * @return User|null
     */
    public static function findById(int $id): ?User 
    {
        $user = new self();
        $userData = $user->db->fetch(
            "SELECT * FROM users WHERE id = ? AND is_active = 1", 
            [$id]
        );
        
        return $userData ? $user->mapFromArray($userData) : null;
    }

    /**
     * Trova un utente per username
     * @param string $username
     * @return User|null
     */
    public static function findByUsername(string $username): ?User 
    {
        $user = new self();
        $userData = $user->db->fetch(
            "SELECT * FROM users WHERE username = ? AND is_active = 1", 
            [$username]
        );
        
        return $userData ? $user->mapFromArray($userData) : null;
    }

    /**
     * Trova un utente per email
     * @param string $email
     * @return User|null
     */
    public static function findByEmail(string $email): ?User 
    {
        $user = new self();
        $userData = $user->db->fetch(
            "SELECT * FROM users WHERE email = ? AND is_active = 1", 
            [$email]
        );
        
        return $userData ? $user->mapFromArray($userData) : null;
    }

    /**
     * Ottiene tutti gli utenti attivi
     * @return array
     */
    public static function getAll(): array 
    {
        $user = new self();
        $usersData = $user->db->fetchAll(
            "SELECT * FROM users WHERE is_active = 1 ORDER BY username"
        );
        
        $users = [];
        foreach ($usersData as $userData) {
            $userObj = new self();
            $users[] = $userObj->mapFromArray($userData);
        }
        
        return $users;
    }

    /**
     * Autentica un utente con username/email e password
     * @param string $login Username o email
     * @param string $password Password in chiaro
     * @return User|null
     */
    public static function authenticate(string $login, string $password): ?User 
    {
        $user = new self();
        
        // Cerca per username o email
        $userData = $user->db->fetch(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1", 
            [$login, $login]
        );
        
        if ($userData && password_verify($password, $userData['password_hash'])) {
            // Log del login
            $user->logAuthAttempt($userData['id'], true);
            return $user->mapFromArray($userData);
        }
        
        // Log del tentativo fallito
        if ($userData) {
            $user->logAuthAttempt($userData['id'], false);
        }
        
        return null;
    }

    /**
     * Crea un nuovo utente
     * @param array $data Dati dell'utente
     * @return User|null
     */
    public static function create(array $data): ?User 
    {
        $user = new self();
        
        // Validazione base
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            throw new Exception("Username, email e password sono obbligatori");
        }
        
        // Controlla se username già esiste
        if (self::findByUsername($data['username'])) {
            throw new Exception("Username già esistente");
        }
        
        // Controlla se email già esiste
        if (self::findByEmail($data['email'])) {
            throw new Exception("Email già esistente");
        }
        
        // Hash della password
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Inserimento nel database
        $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, role, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
                
        $params = [
            $data['username'],
            $data['email'],
            $passwordHash,
            $data['first_name'] ?? '',
            $data['last_name'] ?? '',
            $data['role'] ?? 'tester',
            $data['is_active'] ?? 1
        ];
        
        try {
            $user->db->execute($sql, $params);
            $userId = $user->db->lastInsertId();
            return self::findById((int)$userId);
        } catch (Exception $e) {
            error_log("Error creating user: " . $e->getMessage());
            throw new Exception("Errore nella creazione dell'utente");
        }
    }

    /**
     * Aggiorna l'utente corrente
     * @param array $data Dati da aggiornare
     * @return bool
     */
    public function update(array $data): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile aggiornare utente senza ID");
        }
        
        $fields = [];
        $params = [];
        
        // Campi aggiornabili
        $allowedFields = ['first_name', 'last_name', 'email', 'role', 'is_active'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return true; // Niente da aggiornare
        }
        
        // Aggiungi ID alla fine dei parametri
        $params[] = $this->id;
        
        $sql = "UPDATE users SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        
        try {
            $rowsAffected = $this->db->execute($sql, $params);
            if ($rowsAffected > 0) {
                // Ricarica i dati dell'utente
                $updatedUser = self::findById($this->id);
                if ($updatedUser) {
                    $this->mapFromArray((array)$updatedUser);
                }
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error updating user: " . $e->getMessage());
            throw new Exception("Errore nell'aggiornamento dell'utente");
        }
    }

    /**
     * Cambia la password dell'utente
     * @param string $newPassword Nuova password
     * @param string $currentPassword Password attuale (per verifica)
     * @return bool
     */
    public function changePassword(string $newPassword, ?string $currentPassword = null): bool 
    {
        if (!$this->id) {
            throw new Exception("Impossibile cambiare password senza ID utente");
        }
        
        // Verifica password attuale se fornita
        if ($currentPassword !== null) {
            $userData = $this->db->fetch("SELECT password_hash FROM users WHERE id = ?", [$this->id]);
            if (!$userData || !password_verify($currentPassword, $userData['password_hash'])) {
                throw new Exception("Password attuale non corretta");
            }
        }
        
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $rowsAffected = $this->db->execute(
            "UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
            [$passwordHash, $this->id]
        );
        
        return $rowsAffected > 0;
    }

    /**
     * Verifica se l'utente ha un determinato ruolo
     * @param string $role Ruolo da verificare
     * @return bool
     */
    public function hasRole(string $role): bool 
    {
        return $this->role === $role;
    }

    /**
     * Verifica se l'utente è admin
     * @return bool
     */
    public function isAdmin(): bool 
    {
        return $this->hasRole('admin');
    }

    /**
     * Verifica se l'utente è project manager
     * @return bool
     */
    public function isProjectManager(): bool 
    {
        return $this->hasRole('project_manager') || $this->isAdmin();
    }

    /**
     * Ottiene il nome completo dell'utente
     * @return string
     */
    public function getFullName(): string 
    {
        $name = trim($this->first_name . ' ' . $this->last_name);
        return !empty($name) ? $name : $this->username;
    }

    /**
     * Mappa i dati da array alle proprietà dell'oggetto
     * @param array $data
     * @return User
     */
    private function mapFromArray(array $data): User 
    {
        $this->id = $data['id'] ?? null;
        $this->username = $data['username'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->first_name = $data['first_name'] ?? '';
        $this->last_name = $data['last_name'] ?? '';
        $this->role = $data['role'] ?? 'tester';
        $this->is_active = $data['is_active'] ?? 1;
        $this->created_at = $data['created_at'] ?? '';
        $this->updated_at = $data['updated_at'] ?? '';
        
        return $this;
    }

    /**
     * Log dei tentativi di autenticazione
     * @param int $userId
     * @param bool $success
     */
    private function logAuthAttempt(int $userId, bool $success): void 
    {
        try {
            // Prima otteniamo l'username dall'ID
            $userData = $this->db->fetch("SELECT username FROM users WHERE id = ?", [$userId]);
            $username = $userData ? $userData['username'] : 'unknown';
            
            $this->db->execute(
                "INSERT INTO auth_logs (username, success, ip_address, attempted_at) VALUES (?, ?, ?, datetime('now'))",
                [
                    $username,
                    $success ? 1 : 0,
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]
            );
        } catch (Exception $e) {
            error_log("Error logging auth attempt: " . $e->getMessage());
        }
    }

    /**
     * Converte l'oggetto in array
     * @return array
     */
    public function toArray(): array 
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->getFullName(),
            'role' => $this->role,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}