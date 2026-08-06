<?php
/**
 * Setup Script - Run this once to create the database and admin user
 */

echo "<h1>SenCi-Man Setup</h1>";

$host = 'localhost';
$username = 'root';  // XAMPP default username
$password = '';      // XAMPP default has no password
$dbname = 'senci_man_db';

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    echo "<p>✓ Database created successfully</p>";
    
    // Use the database
    $pdo->exec("USE $dbname");
    
    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE,
            role ENUM('admin', 'viewer') DEFAULT 'viewer',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL,
            status ENUM('active', 'inactive') DEFAULT 'active'
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS barangays (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(10) UNIQUE,
            map_lat DECIMAL(10,8) NULL DEFAULT NULL,
            map_lng DECIMAL(11,8) NULL DEFAULT NULL
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS senior_citizens (
            id INT PRIMARY KEY AUTO_INCREMENT,
            osca_id VARCHAR(20) UNIQUE NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            middle_name VARCHAR(50),
            last_name VARCHAR(50) NOT NULL,
            suffix VARCHAR(20),
            date_of_birth DATE NOT NULL,
            age INT NOT NULL,
            gender ENUM('Male', 'Female') NOT NULL,
            civil_status VARCHAR(20),
            address VARCHAR(255),
            latitude DECIMAL(10,8) NULL DEFAULT NULL,
            longitude DECIMAL(11,8) NULL DEFAULT NULL,
            barangay_id INT,
            contact_number VARCHAR(20),
            photo VARCHAR(255),
            status ENUM('Active', 'Deceased', 'Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE SET NULL
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS benefits (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            type ENUM('Social Pension', 'Medical', 'Burial', 'Other') DEFAULT 'Other',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS assistance_records (
            id INT PRIMARY KEY AUTO_INCREMENT,
            senior_citizen_id INT NOT NULL,
            benefit_id INT NOT NULL,
            amount DECIMAL(10,2),
            date_received DATE,
            remarks TEXT,
            processed_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (senior_citizen_id) REFERENCES senior_citizens(id) ON DELETE CASCADE,
            FOREIGN KEY (benefit_id) REFERENCES benefits(id) ON DELETE CASCADE,
            FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    
    echo "<p>✓ Tables created successfully</p>";
    
    // Insert default barangays
    $barangays = [
        ['Banga', 'BC-001'],
        ['Haba', 'BC-002'],
        ['Poblacion East', 'BC-003'],
        ['Poblacion West', 'BC-004'],
        ['Gatusloa', 'BC-005'],
        ['Payuan', 'BC-006'],
        ['Cabia-an', 'BC-007'],
        ['Caningay', 'BC-008'],
        ['Agboy', 'BC-009']
    ];
    
    $seedPins = require __DIR__ . '/includes/barangay_map_seeds.php';
    foreach ($barangays as $b) {
        $code = $b[1];
        $lat = $seedPins[$code][0] ?? null;
        $lng = $seedPins[$code][1] ?? null;
        $stmt = $pdo->prepare('INSERT IGNORE INTO barangays (name, code, map_lat, map_lng) VALUES (?, ?, ?, ?)');
        $stmt->execute([$b[0], $code, $lat, $lng]);
    }
    $stmt = $pdo->prepare('UPDATE barangays SET map_lat = ?, map_lng = ? WHERE code = ?');
    foreach ($seedPins as $code => $pair) {
        $stmt->execute([(float) $pair[0], (float) $pair[1], $code]);
    }
    echo "<p>✓ Barangays added</p>";
    
    // Insert default benefits
    $benefits = [
        ['Social Pension', 'Monthly pension for indigent senior citizens', 'Social Pension'],
        ['Medical Assistance', 'Financial assistance for medical needs', 'Medical'],
        ['Burial Assistance', 'Financial assistance for burial expenses', 'Burial'],
        ['ICCP Program', 'Individual Cash Credit Program for livelihood', 'Other'],
        ['PhilHealth Coverage', 'Free PhilHealth membership for senior citizens', 'Other']
    ];
    
    foreach ($benefits as $b) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO benefits (name, description, type) VALUES (?, ?, ?)");
        $stmt->execute($b);
    }
    echo "<p>✓ Benefits added</p>";
    
    // Create admin user with simple password hash
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $viewerPassword = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Insert or update admin
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute(['admin', $adminPassword, 'OSCA Administrator', 'osca@candoni.gov.ph', 'admin', 'active']);
    
    // Insert or update viewer
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute(['viewer', $viewerPassword, 'OSCA Staff', 'staff@candoni.gov.ph', 'viewer', 'active']);
    
    echo "<p>✓ Users created</p>";
    
    // Insert sample senior citizens
    $seniors = [
        ['OSCA-2024-0001', 'Juan', 'Dela Cruz', 'Santos', 'Sr.', '1955-03-15', 69, 'Male', 'Married', 'Purok Mangga', 1, '09123456789', 'Active'],
        ['OSCA-2024-0002', 'Maria', 'Garcia', 'Cruz', '', '1960-07-22', 64, 'Female', 'Widowed', 'Purok Kabataan', 2, '09123456790', 'Active'],
        ['OSCA-2024-0003', 'Pedro', 'Mendoza', 'Bautista', '', '1958-11-10', 66, 'Male', 'Married', 'Purok Bulaklak', 3, '09123456791', 'Active'],
        ['OSCA-2024-0004', 'Ana', 'Reyes', 'Torres', '', '1952-01-05', 72, 'Female', 'Single', 'Purok Star', 4, '09123456792', 'Active'],
        ['OSCA-2024-0005', 'Roberto', 'Aquino', 'Lim', 'Jr.', '1962-09-18', 62, 'Male', 'Married', 'Purok Bagong Lipunan', 5, '09123456793', 'Active'],
    ];
    
    foreach ($seniors as $s) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO senior_citizens (osca_id, first_name, middle_name, last_name, suffix, date_of_birth, age, gender, civil_status, address, barangay_id, contact_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute($s);
    }
    echo "<p>✓ Sample senior citizens added</p>";
    
    echo "<h2 style='color: green;'>Setup Complete!</h2>";
    echo "<p>You can now login with:</p>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin / admin123</li>";
    echo "<li><strong>Viewer:</strong> viewer / admin123</li>";
    echo "</ul>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
<style>
    body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
    h1 { color: #1e3a8a; }
    p { margin: 10px 0; }
    a { color: #3b82f6; }
</style>

