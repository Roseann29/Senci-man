<?php
/**
 * Database Configuration for SenCi-Man
 * Senior Citizen Management System
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'senci_man_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site configuration
define('SITE_NAME', 'SenCi-Man');
define('SITE_TITLE', 'Senior Citizen Management System');
define('SITE_URL', 'http://localhost/SenCi-Man');

// System paths
define('ROOT_PATH', __DIR__);
define('INCLUDE_PATH', ROOT_PATH . '/includes');

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('COOKIE_NAME', 'senci_man_session');

// Date and time
date_default_timezone_set('Asia/Manila');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Database Connection Function
 */
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        die("Database connection failed. Please contact the administrator.");
    }
}

/**
 * Sanitize Input Function
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate OSCA ID
 */
function generateOSCAId($pdo) {
    $year = date('Y');
    $prefix = "OSCA-" . $year . "-";
    
    try {
        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(osca_id, 10) AS UNSIGNED)) as max_num FROM senior_citizens WHERE osca_id LIKE '$prefix%'");
        $result = $stmt->fetch();
        $nextNum = ($result['max_num'] ?? 0) + 1;
        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    } catch (PDOException $e) {
        return $prefix . "0001";
    }
}

/**
 * Calculate Age from Date of Birth
 */
function calculateAge($dateOfBirth) {
    $birthDate = new DateTime($dateOfBirth);
    $today = new DateTime('today');
    $age = $birthDate->diff($today)->y;
    return $age;
}

/**
 * Format Date for Display
 */
function formatDate($date) {
    if (empty($date)) return '';
    return date('F j, Y', strtotime($date));
}

/**
 * Format Currency
 */
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check user role
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Get current user info
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? 'viewer'
    ];
}

/**
 * Log activity
 */
function logActivity($pdo, $userId, $action, $details = '') {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (PDOException $e) {
        error_log("Activity Log Error: " . $e->getMessage());
    }
}

/**
 * Get barangay name by ID
 */
function getBarangayName($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT name FROM barangays WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result['name'] ?? 'Unknown';
    } catch (PDOException $e) {
        return 'Unknown';
    }
}

/**
 * Get all barangays
 */
function getAllBarangays($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM barangays ORDER BY name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Get all benefits
 */
function getAllBenefits($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM benefits ORDER BY name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Approved Candoni barangays shown in forms/reports (fixed order).
 */
function getCandoniBarangayNames(): array {
    return [
        'Banga',
        'Haba',
        'Poblacion East',
        'Poblacion West',
        'Gatusloa',
        'Payuan',
        'Cabia-an',
        'Caningay',
        'Agboy',
    ];
}

/**
 * Candoni barangay seed data [name, code, map_lat, map_lng].
 */
function getCandoniBarangaySeeds(): array {
    return [
        ['Banga', 'BC-001', 9.81500000, 122.63000000],
        ['Haba', 'BC-002', 9.82580000, 122.60880000],
        ['Poblacion East', 'BC-003', 9.83120000, 122.64500000],
        ['Poblacion West', 'BC-004', 9.82850000, 122.63900000],
        ['Gatusloa', 'BC-005', 9.84000000, 122.62000000],
        ['Payuan', 'BC-006', 9.83500000, 122.65500000],
        ['Cabia-an', 'BC-007', 9.85050000, 122.62040000],
        ['Caningay', 'BC-008', 9.83970000, 122.67790000],
        ['Agboy', 'BC-009', 9.78760000, 122.69110000],
    ];
}

/**
 * Add latitude/longitude to senior_citizens if missing (existing installs).
 */
function ensureSeniorCitizensLocationColumns(PDO $pdo) {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo->exec("ALTER TABLE senior_citizens ADD COLUMN latitude DECIMAL(10,8) NULL DEFAULT NULL AFTER address");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) != 1060) {
            error_log('ensureSeniorCitizensLocationColumns (latitude): ' . $e->getMessage());
        }
    }
    try {
        $pdo->exec("ALTER TABLE senior_citizens ADD COLUMN longitude DECIMAL(11,8) NULL DEFAULT NULL AFTER latitude");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) != 1060) {
            error_log('ensureSeniorCitizensLocationColumns (longitude): ' . $e->getMessage());
        }
    }
}

/**
 * Map reference point per barangay (residential area in Candoni — not barangay hall geocoding).
 */
function ensureBarangayMapColumns(PDO $pdo) {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo->exec('ALTER TABLE barangays ADD COLUMN map_lat DECIMAL(10,8) NULL DEFAULT NULL AFTER code');
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) != 1060) {
            error_log('ensureBarangayMapColumns (map_lat): ' . $e->getMessage());
        }
    }
    try {
        $pdo->exec('ALTER TABLE barangays ADD COLUMN map_lng DECIMAL(11,8) NULL DEFAULT NULL AFTER map_lat');
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) != 1060) {
            error_log('ensureBarangayMapColumns (map_lng): ' . $e->getMessage());
        }
    }
}

/**
 * Fill barangay map pins from defaults when still NULL (by official barangay code).
 */
function seedBarangayMapPinsIfEmpty(PDO $pdo) {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $seeds = require __DIR__ . '/includes/barangay_map_seeds.php';
    if (!is_array($seeds)) {
        return;
    }
    try {
        $stmt = $pdo->prepare('UPDATE barangays SET map_lat = ?, map_lng = ? WHERE code = ? AND (map_lat IS NULL OR map_lng IS NULL)');
        foreach ($seeds as $code => $pair) {
            if (!is_array($pair) || count($pair) < 2) {
                continue;
            }
            $stmt->execute([(float) $pair[0], (float) $pair[1], $code]);
        }
    } catch (PDOException $e) {
        error_log('seedBarangayMapPinsIfEmpty: ' . $e->getMessage());
    }
}

