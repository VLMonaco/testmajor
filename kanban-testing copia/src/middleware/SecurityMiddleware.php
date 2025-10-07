<?php

/**
 * SecurityMiddleware - Handles security headers, CSRF protection, and input sanitization
 */
class SecurityMiddleware
{
    private static $csrfTokens = [];

    /**
     * Apply security headers to all responses
     */
    public static function applySecurityHeaders(): void
    {
        // Prevent XSS attacks
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');

        // HTTPS security (only if using HTTPS)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        // Content Security Policy - More permissive for development
        $csp = "default-src 'self'; " .
               "script-src 'self' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net 'unsafe-inline' 'unsafe-eval'; " .
               "style-src 'self' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com 'unsafe-inline'; " .
               "font-src 'self' https://cdnjs.cloudflare.com; " .
               "img-src 'self' data: https:; " .
               "connect-src 'self'; " .
               "object-src 'none';";

        header("Content-Security-Policy: $csp");

        // Referrer policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken(): string
    {
        // Ensure session is started
        self::configureSession();

        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_tokens'][$token] = time();

        // Clean old tokens (older than 1 hour)
        if (isset($_SESSION['csrf_tokens'])) {
            foreach ($_SESSION['csrf_tokens'] as $t => $timestamp) {
                if (time() - $timestamp > 3600) {
                    unset($_SESSION['csrf_tokens'][$t]);
                }
            }
        }

        return $token;
    }

    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken(string $token): bool
    {
        // Ensure session is started
        self::configureSession();

        if (!isset($_SESSION['csrf_tokens'][$token])) {
            return false;
        }

        // Check if token is not older than 1 hour
        if (time() - $_SESSION['csrf_tokens'][$token] > 3600) {
            unset($_SESSION['csrf_tokens'][$token]);
            return false;
        }

        // Remove token after use (one-time use)
        unset($_SESSION['csrf_tokens'][$token]);
        return true;
    }

    /**
     * Verify CSRF token for POST requests
     */
    public static function checkCSRF(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

            if (empty($token) || !self::validateCSRFToken($token)) {
                http_response_code(403);
                die(json_encode(['error' => 'CSRF token validation failed']));
            }
        }
    }

    /**
     * Sanitize input data
     */
    public static function sanitizeInput(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeInput($value);
            } else {
                $sanitized[$key] = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            }
        }

        return $sanitized;
    }

    /**
     * Validate email format
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate password strength
     */
    public static function validatePassword(string $password): array
    {
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = 'Password deve essere di almeno 8 caratteri';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password deve contenere almeno una lettera maiuscola';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password deve contenere almeno una lettera minuscola';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password deve contenere almeno un numero';
        }

        return $errors;
    }

    /**
     * Rate limiting for authentication attempts
     */
    public static function checkRateLimit(string $identifier, int $maxAttempts = 5, int $timeWindow = 300): bool
    {
        // Ensure session is started
        self::configureSession();

        $key = "rate_limit_$identifier";
        $now = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        // Remove old attempts outside time window
        $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        });

        // Check if max attempts reached
        if (count($_SESSION[$key]) >= $maxAttempts) {
            return false;
        }

        // Record this attempt
        $_SESSION[$key][] = $now;
        return true;
    }

    /**
     * Secure session configuration
     */
    public static function configureSession(): void
    {
        // Only configure if session is not yet active
        if (session_status() === PHP_SESSION_NONE) {
            // Configure session security before starting
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
            ini_set('session.cookie_samesite', 'Strict');

            // Start the session
            session_start();
        }

        // Regenerate session ID periodically (only if session is active)
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['last_regeneration'])) {
                $_SESSION['last_regeneration'] = time();
            } elseif (time() - $_SESSION['last_regeneration'] > 300) {
                session_regenerate_id(true);
                $_SESSION['last_regeneration'] = time();
            }
        }
    }

    /**
     * Log security events
     */
    public static function logSecurityEvent(string $event, string $details = '', string $severity = 'INFO'): void
    {
        $logEntry = sprintf(
            "[%s] [%s] %s - %s - IP: %s - User: %s\n",
            date('Y-m-d H:i:s'),
            $severity,
            $event,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SESSION['username'] ?? 'anonymous'
        );

        $logFile = dirname(__DIR__, 2) . '/logs/security.log';
        $logDir = dirname($logFile);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        error_log($logEntry, 3, $logFile);
    }
}