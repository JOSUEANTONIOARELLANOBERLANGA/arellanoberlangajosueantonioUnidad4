<?php
/**
 * Configuración Unificada - Sistema de Gestión de Vacaciones
 * TODO EN UN SOLO ARCHIVO - SIN SUBCARPETAS
 */

// ============================================
// CONFIGURACIÓN DE SEGURIDAD
// ============================================

// Seguridad básica
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');
date_default_timezone_set('America/Mexico_City');
@ini_set('memory_limit', '128M');
@ini_set('max_execution_time', '60');

// Seguridad adicional
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);

// Output buffering
ob_start();

// ============================================
// DETECCIÓN DE BALANCEADOR DE CARGAS
// ============================================

// Obtener IP real del cliente detrás de balanceador de cargas
function getRealClientIP() {
    $ip = '';
    
    // Verificar headers de balanceadores de cargas comunes
    $headers = [
        'HTTP_CF_CONNECTING_IP',    // Cloudflare
        'HTTP_X_REAL_IP',            // Nginx proxy
        'HTTP_X_FORWARDED_FOR',      // Load balancers estándar
        'HTTP_CLIENT_IP',            // Proxy
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'                // IP directa
    ];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = $_SERVER[$header];
            // Si hay múltiples IPs (proxy chain), tomar la primera
            if (strpos($ip, ',') !== false) {
                $ips = explode(',', $ip);
                $ip = trim($ips[0]);
            }
            // Validar que sea una IP válida
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// Detectar si está detrás de un balanceador de cargas
function isBehindLoadBalancer() {
    return !empty($_SERVER['HTTP_X_FORWARDED_FOR']) || 
           !empty($_SERVER['HTTP_X_REAL_IP']) ||
           !empty($_SERVER['HTTP_CF_CONNECTING_IP']);
}

// Verificar conexión SSL/TLS
function isSecureConnection() {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
        return true;
    }
    return false;
}

// ============================================
// SESIONES EN BASE DE DATOS
// ============================================

class DatabaseSessionHandler implements SessionHandlerInterface {
    private $pdo;
    
    public function open($savePath, $sessionName): bool {
        $this->pdo = getDBConnection();
        return true;
    }
    
    public function close(): bool {
        return true;
    }
    
    public function read($id): string|false {
        try {
            $stmt = $this->pdo->prepare("SELECT data FROM sessions WHERE id = ? AND expires > ?");
            $stmt->execute([$id, time()]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['data'] : '';
        } catch (PDOException $e) {
            return '';
        }
    }
    
    public function write($id, $data): bool {
        try {
            $expires = time() + 3600;
            $stmt = $this->pdo->prepare("
                INSERT INTO sessions (id, data, expires, last_activity) 
                VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE data = ?, expires = ?, last_activity = ?
            ");
            return $stmt->execute([$id, $data, $expires, time(), $data, $expires, time()]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function destroy($id): bool {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function gc($maxlifetime): int|false {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE expires < ?");
            $stmt->execute([time()]);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            return 0;
        }
    }
}

// ============================================
// CONSTANTES
// ============================================

define('SITE_NAME', 'Sistema de Gestión de Vacaciones');

// URL automática
if (!defined('SITE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                ($_SERVER['SERVER_PORT'] ?? 80) == 443 ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('SITE_URL', $protocol . $host);
}

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_email@gmail.com');
define('SMTP_PASS', 'tu_password');
define('FROM_EMAIL', 'tu_email@gmail.com');
define('FROM_NAME', 'Sistema de Vacaciones');

define('ROLE_ADMIN', 'admin');
define('ROLE_EMPLOYEE', 'employee');
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');

// ============================================
// CONEXIÓN A BASE DE DATOS
// ============================================

function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $host = 'sql101.infinityfree.com';
            $dbname = 'if0_40475970_if0_40475970_vacaciones';
            $user = 'if0_40475970';
            $pass = 'JJ6Dy7JKjy2wK';
            $port = '3306';
            
            $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                PDO::ATTR_PERSISTENT => false
            ];
            
            $pdo = new PDO($dsn, $user, $pass, $options);
            
        } catch (PDOException $e) {
            error_log("Error de conexión: " . $e->getMessage());
            die("Error al conectar con la base de datos.");
        }
    }
    
    return $pdo;
}

// Iniciar sesiones con handler de BD
$handler = new DatabaseSessionHandler();
session_set_save_handler($handler, true);
session_start();

// ============================================
// FUNCIONES DE VACACIONES
// ============================================

function calculateVacationDaysByLaw($years) {
    if ($years < 1) return 12;
    if ($years == 1) return 12;
    if ($years == 2) return 14;
    if ($years == 3) return 16;
    if ($years == 4) return 18;
    if ($years >= 5) {
        $baseDays = 20;
        $additionalYears = $years - 5;
        $additionalDays = floor($additionalYears / 5) * 2;
        return $baseDays + $additionalDays;
    }
    return 12;
}

function calculateSeniority($hire_date) {
    $hire = new DateTime($hire_date);
    $now = new DateTime();
    return $hire->diff($now)->y;
}

function daysToMinutes($days) {
    return $days * 8 * 60;
}

function minutesToDays($minutes) {
    return round($minutes / (8 * 60), 2);
}

function hoursToMinutes($hours) {
    return $hours * 60;
}

function minutesToHours($minutes) {
    return round($minutes / 60, 2);
}

function formatBalance($days, $hours = 0, $minutes = 0) {
    $result = [];
    if ($days > 0) $result[] = "$days día" . ($days > 1 ? 's' : '');
    if ($hours > 0) $result[] = "$hours hora" . ($hours > 1 ? 's' : '');
    if ($minutes > 0) $result[] = "$minutes minuto" . ($minutes > 1 ? 's' : '');
    return !empty($result) ? implode(', ', $result) : '0';
}

function convertDaysToTime($days) {
    $totalMinutes = $days * 8 * 60;
    $hours = floor($totalMinutes / 60);
    $minutes = $totalMinutes % 60;
    return [
        'days' => $days,
        'hours' => $hours,
        'minutes' => $minutes,
        'total_minutes' => $totalMinutes
    ];
}

function convertMinutesToDaysHours($minutes) {
    $days = floor($minutes / (8 * 60));
    $remainingMinutes = $minutes % (8 * 60);
    $hours = floor($remainingMinutes / 60);
    $mins = $remainingMinutes % 60;
    return [
        'days' => $days,
        'hours' => $hours,
        'minutes' => $mins
    ];
}

// ============================================
// FUNCIONES DE AUTENTICACIÓN
// ============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: employee_dashboard.php');
        exit;
    }
}

// ============================================
// FUNCIONES DE SEGURIDAD
// ============================================

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function verifyPassword($password, $hash) {
    // Verificar con password_verify primero
    if (password_verify($password, $hash)) {
        return true;
    }
    
    // Fallback para contraseñas antiguas (si existen)
    // Esto permite migración gradual de contraseñas
    if (md5($password) === $hash || sha1($password) === $hash) {
        return true;
    }
    
    return false;
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function logActivity($user_id, $action, $details = '') {
    try {
        $pdo = getDBConnection();
        $ip = getRealClientIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        // Agregar información de balanceador si existe
        if (isBehindLoadBalancer()) {
            $details .= ' [Via Load Balancer]';
        }
        
        // Agregar información de SSL
        if (isSecureConnection()) {
            $details .= ' [SSL/TLS]';
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$user_id, $action, $details, $ip, $user_agent]);
    } catch (PDOException $e) {
        error_log("Error al registrar actividad: " . $e->getMessage());
        return false;
    }
}

function sendEmailNotification($to, $subject, $message) {
    $headers = "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . FROM_EMAIL . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    return @mail($to, $subject, $message, $headers);
}
