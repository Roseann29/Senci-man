<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Settings';
$pdo = getDBConnection();

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'update_profile') {
                // Update profile
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                $stmt->execute([
                    sanitize($_POST['full_name']),
                    sanitize($_POST['email']),
                    $_SESSION['user_id']
                ]);
                $_SESSION['full_name'] = sanitize($_POST['full_name']);
                $_SESSION['email'] = sanitize($_POST['email']);
                $success_message = 'Profile updated successfully!';
            } elseif ($_POST['action'] === 'change_password') {
                $result = changePassword(
                    $_SESSION['user_id'],
                    $_POST['current_password'],
                    $_POST['new_password'],
                    $_POST['confirm_password']
                );
                if ($result['success']) {
                    $success_message = $result['message'];
                } else {
                    $error_message = $result['message'];
                }
            }
        } catch (PDOException $e) {
            $error_message = 'Error: ' . $e->getMessage();
        }
    }
}

// Get current user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch();
} catch (PDOException $e) {
    $error_message = 'Error loading user data: ' . $e->getMessage();
}

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Settings</h2>
        <p class="text-gray-500">Manage your account and system preferences</p>
    </div>

    <!-- Messages -->
    <?php if ($success_message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg flex items-center fade-in">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg flex items-center fade-in">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Profile Settings -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-user mr-2 text-primary-600"></i>Profile Information
            </h3>
            
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="update_profile">
                
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                    <input type="text" id="username" value="<?php echo $currentUser['username']; ?>" disabled
                        class="w-full px-4 py-3 border border-gray-200 bg-gray-50 rounded-lg text-gray-500">
                    <p class="text-xs text-gray-500 mt-1">Username cannot be changed</p>
                </div>
                
                <div>
                    <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                    <input type="text" id="full_name" name="full_name" 
                        value="<?php echo $currentUser['full_name']; ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                    <input type="email" id="email" name="email" 
                        value="<?php echo $currentUser['email']; ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>
                
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                    <input type="text" id="role" value="<?php echo ucfirst($currentUser['role']); ?>" disabled
                        class="w-full px-4 py-3 border border-gray-200 bg-gray-50 rounded-lg text-gray-500 capitalize">
                </div>
                
                <button type="submit" class="w-full px-4 py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-save mr-2"></i> Update Profile
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-lock mr-2 text-primary-600"></i>Change Password
            </h3>
            
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="change_password">
                
                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                    <input type="password" id="current_password" name="current_password" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                </div>
                
                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                    <input type="password" id="new_password" name="new_password" 
                        minlength="6"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                    <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                </div>
                
                <button type="submit" class="w-full px-4 py-3 bg-secondary-600 hover:bg-secondary-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-key mr-2"></i> Change Password
                </button>
            </form>
        </div>
    </div>

    <!-- System Information -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-info-circle mr-2 text-primary-600"></i>System Information
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm text-gray-500">System Name</p>
                <p class="font-semibold text-gray-800"><?php echo SITE_NAME; ?></p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm text-gray-500">Version</p>
                <p class="font-semibold text-gray-800">1.0.0</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm text-gray-500">PHP Version</p>
                <p class="font-semibold text-gray-800"><?php echo phpversion(); ?></p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm text-gray-500">Database</p>
                <p class="font-semibold text-gray-800">MySQL / MariaDB</p>
            </div>
        </div>
    </div>

    <!-- Account Statistics -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-chart-bar mr-2 text-primary-600"></i>Account Activity
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <p class="text-sm text-gray-500">Account Created</p>
                <p class="font-medium text-gray-800"><?php echo isset($currentUser['created_at']) ? formatDate($currentUser['created_at']) : 'N/A'; ?></p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Last Login</p>
                <p class="font-medium text-gray-800"><?php echo !empty($currentUser['last_login']) ? formatDate($currentUser['last_login']) : 'Never'; ?></p>
            </div>
        </div>
    </div>

    <!-- Logout Button -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Sign Out</h3>
                <p class="text-gray-500 text-sm">Sign out from your account on this device</p>
            </div>
            <a href="logout.php" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                <i class="fas fa-sign-out-alt mr-2"></i>
                Logout
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

