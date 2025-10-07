<?php

/**
 * InputValidator - Centralized input validation and sanitization
 */
class InputValidator
{
    /**
     * Validate and sanitize test case data
     */
    public static function validateTestCase(array $data): array
    {
        $errors = [];
        $sanitized = [];

        // Title validation
        if (empty($data['title'])) {
            $errors[] = 'Titolo è obbligatorio';
        } else {
            $sanitized['title'] = self::sanitizeText($data['title'], 255);
        }

        // Description validation
        if (empty($data['description'])) {
            $errors[] = 'Descrizione è obbligatoria';
        } else {
            $sanitized['description'] = self::sanitizeText($data['description'], 2000);
        }

        // Priority validation
        $validPriorities = ['low', 'medium', 'high', 'critical'];
        if (!empty($data['priority']) && !in_array($data['priority'], $validPriorities)) {
            $errors[] = 'Priorità non valida';
        } else {
            $sanitized['priority'] = $data['priority'] ?? 'medium';
        }

        // Project ID validation
        if (empty($data['project_id']) || !is_numeric($data['project_id'])) {
            $errors[] = 'ID progetto non valido';
        } else {
            $sanitized['project_id'] = (int)$data['project_id'];
        }

        // Steps validation
        if (!empty($data['steps'])) {
            $sanitized['steps'] = self::sanitizeText($data['steps'], 2000);
        }

        // Expected results validation
        if (!empty($data['expected_results'])) {
            $sanitized['expected_results'] = self::sanitizeText($data['expected_results'], 2000);
        }

        return ['errors' => $errors, 'data' => $sanitized];
    }

    /**
     * Validate and sanitize project data
     */
    public static function validateProject(array $data): array
    {
        $errors = [];
        $sanitized = [];

        // Name validation
        if (empty($data['name'])) {
            $errors[] = 'Nome progetto è obbligatorio';
        } else {
            $sanitized['name'] = self::sanitizeText($data['name'], 100);
        }

        // Description validation
        if (!empty($data['description'])) {
            $sanitized['description'] = self::sanitizeText($data['description'], 1000);
        }

        // Status validation
        $validStatuses = ['active', 'inactive', 'completed'];
        if (!empty($data['status']) && !in_array($data['status'], $validStatuses)) {
            $errors[] = 'Status non valido';
        } else {
            $sanitized['status'] = $data['status'] ?? 'active';
        }

        return ['errors' => $errors, 'data' => $sanitized];
    }

    /**
     * Validate and sanitize user data
     */
    public static function validateUser(array $data, bool $isUpdate = false): array
    {
        $errors = [];
        $sanitized = [];

        // Username validation
        if (empty($data['username'])) {
            $errors[] = 'Username è obbligatorio';
        } elseif (strlen($data['username']) < 3) {
            $errors[] = 'Username deve essere di almeno 3 caratteri';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors[] = 'Username può contenere solo lettere, numeri e underscore';
        } else {
            $sanitized['username'] = self::sanitizeText($data['username'], 50);
        }

        // Email validation
        if (empty($data['email'])) {
            $errors[] = 'Email è obbligatoria';
        } elseif (!SecurityMiddleware::validateEmail($data['email'])) {
            $errors[] = 'Formato email non valido';
        } else {
            $sanitized['email'] = self::sanitizeText($data['email'], 255);
        }

        // Password validation (only for new users or if password is being changed)
        if (!$isUpdate || !empty($data['password'])) {
            if (empty($data['password'])) {
                $errors[] = 'Password è obbligatoria';
            } else {
                $passwordErrors = SecurityMiddleware::validatePassword($data['password']);
                $errors = array_merge($errors, $passwordErrors);
                if (empty($passwordErrors)) {
                    $sanitized['password'] = $data['password']; // Don't sanitize password
                }
            }

            // Password confirmation
            if (($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
                $errors[] = 'Le password non coincidono';
            }
        }

        // Names validation
        if (!empty($data['first_name'])) {
            $sanitized['first_name'] = self::sanitizeText($data['first_name'], 100);
        }

        if (!empty($data['last_name'])) {
            $sanitized['last_name'] = self::sanitizeText($data['last_name'], 100);
        }

        // Role validation
        $validRoles = ['admin', 'project_manager', 'tester', 'viewer'];
        if (!empty($data['role']) && !in_array($data['role'], $validRoles)) {
            $errors[] = 'Ruolo non valido';
        } else {
            $sanitized['role'] = $data['role'] ?? 'tester';
        }

        return ['errors' => $errors, 'data' => $sanitized];
    }

    /**
     * Sanitize text input with length limit
     */
    private static function sanitizeText(string $text, int $maxLength = null): string
    {
        $sanitized = trim(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));

        if ($maxLength && strlen($sanitized) > $maxLength) {
            $sanitized = substr($sanitized, 0, $maxLength);
        }

        return $sanitized;
    }

    /**
     * Validate file upload
     */
    public static function validateFileUpload(array $file, array $allowedTypes = [], int $maxSize = 2097152): array
    {
        $errors = [];

        // Check if file was uploaded without errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errors[] = 'File troppo grande';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $errors[] = 'Upload incompleto';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $errors[] = 'Nessun file selezionato';
                    break;
                default:
                    $errors[] = 'Errore durante l\'upload';
                    break;
            }
            return ['errors' => $errors];
        }

        // Check file size
        if ($file['size'] > $maxSize) {
            $errors[] = 'File troppo grande (max ' . round($maxSize / 1024 / 1024, 1) . 'MB)';
        }

        // Check file type
        if (!empty($allowedTypes)) {
            $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = 'Tipo di file non consentito. Tipi permessi: ' . implode(', ', $allowedTypes);
            }
        }

        // Check MIME type for additional security
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = [
            'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel'
        ];

        if (!empty($allowedTypes)) {
            $validMimes = array_intersect_key($allowedMimes, array_flip($allowedTypes));
            if (!in_array($mimeType, $validMimes)) {
                $errors[] = 'Tipo MIME del file non valido';
            }
        }

        return ['errors' => $errors, 'mime_type' => $mimeType];
    }

    /**
     * Validate pagination parameters
     */
    public static function validatePagination(array $params): array
    {
        $page = max(1, (int)($params['page'] ?? 1));
        $limit = min(100, max(10, (int)($params['limit'] ?? 20)));

        return ['page' => $page, 'limit' => $limit];
    }

    /**
     * Validate search parameters
     */
    public static function validateSearch(string $query): string
    {
        // Remove potentially dangerous characters
        $query = preg_replace('/[^\w\s-]/', '', trim($query));
        return substr($query, 0, 100); // Limit length
    }
}