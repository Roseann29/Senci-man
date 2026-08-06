<?php
require_once 'config.php';
require_once 'includes/auth.php';

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error_message = 'Please enter both username and password.';
    } else {
        try {
            $pdo = getDBConnection();
            $result = login($username, $password);
            if ($result['success']) {
                redirect($result['redirect']);
            } else {
                $error_message = $result['message'];
            }
        } catch (Exception $e) {
            $error_message = "Database Error: " . $e->getMessage();
            error_log("Login Debug: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_TITLE; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/img/fav-logo.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: url(background/Screenshot_20260311-233957.jpg);
            background-repeat: no-repeat; background-size:cover;
            backdrop-filter:blur(5px);
            min-height: 100vh;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .input-field:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
        }
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(30, 58, 138, 0.3);
        }
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <!-- Custom Logo -->
            <div class="inline-flex items-center justify-center w-24 h-24 bg-white rounded-full shadow-xl mb-4 overflow-hidden">
                <img src="assets/img/fav-logo.png" alt="Logo" class="w-20 h-20 object-contain">
            </div>
            <h1 class="text-3xl font-bold text-white mb-2"><?php echo SITE_NAME; ?></h1>
            <p class="text-blue-100">Office for Senior Citizens Affairs</p>
            <p class="text-blue-100 text-sm">Municipality of Candoni, Philippines</p>
        </div>

        <div class="login-card rounded-2xl shadow-2xl p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Sign In</h2>
            
            <?php if ($error_message): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                    <input type="text" id="username" name="username" 
                        class="input-field w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                        placeholder="Enter your username" required autocomplete="username">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <input type="password" id="password" name="password" 
                        class="input-field w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                        placeholder="Enter your password" required autocomplete="current-password">
                </div>
                <button type="submit" 
                    class="login-btn w-full bg-blue-900 hover:bg-blue-800 text-white font-semibold py-3 px-6 rounded-lg transition-all duration-300">
                    Sign In
                </button>
            </form>
     
    </div>

        <p class="text-center text-blue-200 text-sm mt-8">
            &copy; <?php echo date('Y'); ?> OSCA Candoni. All rights reserved.
        </p>
    </div>
</body>
</html>

