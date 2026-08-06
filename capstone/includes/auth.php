<?php
/**
 * Authentication Functions for SenCi-Man
 */

session_start();

// Check if already logged in
if (isLoggedIn()) {
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Login User
 */
function login($username, $password) {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$user['id']]);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            $_SESSION['login_time'] = time();
            
            return [
                'success' => true,
                'message' => 'Login successful!',
                'redirect' => 'index.php'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Invalid username or password.'
            ];
        }
    } catch (PDOException $e) {
        error_log("Login Error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred. Please try again.'
        ];
    }
}

/**
 * Logout User
 */
function logout() {
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy the session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    
    return [
        'success' => true,
        'message' => 'Logged out successfully!'
    ];
}

/**
 * Change Password
 */
function changePassword($userId, $currentPassword, $newPassword, $confirmPassword) {
    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'message' => 'New passwords do not match.'];
    }
    
    if (strlen($newPassword) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
    }
    
    $pdo = getDBConnection();
    
    try {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }
        
        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updateStmt->execute([$hashedPassword, $userId]);
        
        return ['success' => true, 'message' => 'Password changed successfully!'];
    } catch (PDOException $e) {
        error_log("Change Password Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
}

/**
 * Check Access Level
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!hasRole('admin')) {
        $_SESSION['error_message'] = 'You do not have permission to access this page.';
        redirect('index.php');
    }
}

/**
 * Get All Users
 */
function getAllUsers($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, username, full_name, email, role, status, created_at, last_login FROM users ORDER BY full_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Users Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Add New User
 */
function addUser($pdo, $username, $password, $fullName, $email, $role) {
    try {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $fullName, $email, $role]);
        
        return ['success' => true, 'message' => 'User added successfully!'];
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return ['success' => false, 'message' => 'Username or email already exists.'];
        }
        error_log("Add User Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
}

/**
 * Update User
 */
function updateUser($pdo, $userId, $fullName, $email, $role, $status) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, status = ? WHERE id = ?");
        $stmt->execute([$fullName, $email, $role, $status, $userId]);
        
        return ['success' => true, 'message' => 'User updated successfully!'];
    } catch (PDOException $e) {
        error_log("Update User Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
}

/**
 * Delete User
 */
function deleteUser($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        return ['success' => true, 'message' => 'User deleted successfully!'];
    } catch (PDOException $e) {
        error_log("Delete User Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
}

