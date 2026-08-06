<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Benefits Management';
$pdo = getDBConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'add_benefit') {
                requireAdmin();
                // Add new benefit type
                $stmt = $pdo->prepare("INSERT INTO benefits (name, description, type) VALUES (?, ?, ?)");
                $stmt->execute([
                    sanitize($_POST['name']),
                    sanitize($_POST['description']),
                    sanitize($_POST['type'])
                ]);
                $_SESSION['success_message'] = 'Benefit type added successfully!';
            } elseif ($_POST['action'] === 'add_assistance') {
                // Record assistance
                $stmt = $pdo->prepare("INSERT INTO assistance_records (senior_citizen_id, benefit_id, amount, date_received, remarks, processed_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    intval($_POST['senior_citizen_id']),
                    intval($_POST['benefit_id']),
                    floatval($_POST['amount']),
                    sanitize($_POST['date_received']),
                    sanitize($_POST['remarks']),
                    $_SESSION['user_id']
                ]);
                $_SESSION['success_message'] = 'Assistance recorded successfully!';
            } elseif ($_POST['action'] === 'delete_benefit') {
                requireAdmin();
                $stmt = $pdo->prepare("DELETE FROM benefits WHERE id = ?");
                $stmt->execute([intval($_POST['benefit_id'])]);
                $_SESSION['success_message'] = 'Benefit type deleted successfully!';
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
        }
        redirect('benefits.php');
    }
}

// Get benefits list
try {
    $benefits = getAllBenefits($pdo);
    
    // Get all senior citizens for assistance form
    $stmt = $pdo->query("SELECT id, osca_id, first_name, last_name FROM senior_citizens WHERE status = 'Active' ORDER BY last_name, first_name");
    $seniors = $stmt->fetchAll();
    
    // Get recent assistance records
    $stmt = $pdo->query("
        SELECT ar.*, sc.osca_id, CONCAT(sc.first_name, ' ', sc.last_name) as senior_name, b.name as benefit_name
        FROM assistance_records ar
        JOIN senior_citizens sc ON ar.senior_citizen_id = sc.id
        JOIN benefits b ON ar.benefit_id = b.id
        ORDER BY ar.created_at DESC
        LIMIT 20
    ");
    $assistanceRecords = $stmt->fetchAll();
    
    // Get total assistance per benefit
    $stmt = $pdo->query("
        SELECT b.name, SUM(ar.amount) as total, COUNT(ar.id) as count
        FROM benefits b
        LEFT JOIN assistance_records ar ON b.id = ar.benefit_id
        GROUP BY b.id, b.name
        ORDER BY total DESC
    ");
    $benefitStats = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $benefits = [];
    $seniors = [];
    $assistanceRecords = [];
    $benefitStats = [];
}

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Benefits Management</h2>
            <p class="text-gray-500">Manage benefits and track assistance given to senior citizens</p>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg flex items-center fade-in">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg flex items-center fade-in">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($benefitStats as $stat): ?>
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 card-hover">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1"><?php echo $stat['name']; ?></p>
                    <p class="text-2xl font-bold text-gray-800">₱<?php echo number_format($stat['total'] ?? 0, 0); ?></p>
                    <p class="text-xs text-gray-400"><?php echo $stat['count']; ?> transactions</p>
                </div>
                <div class="w-12 h-12 bg-primary-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-hand-holding-heart text-primary-600"></i>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Record Assistance Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-plus-circle mr-2 text-primary-600"></i>Record Assistance
            </h3>
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="add_assistance">
                
                <!-- Senior Citizen -->
                <div>
                    <label for="senior_citizen_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Senior Citizen <span class="text-red-500">*</span>
                    </label>
                    <select id="senior_citizen_id" name="senior_citizen_id" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                        <option value="">Select Senior Citizen</option>
                        <?php foreach ($seniors as $senior): ?>
                            <option value="<?php echo $senior['id']; ?>">
                                <?php echo $senior['osca_id'] . ' - ' . $senior['first_name'] . ' ' . $senior['last_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Benefit Type -->
                <div>
                    <label for="benefit_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Benefit Type <span class="text-red-500">*</span>
                    </label>
                    <select id="benefit_id" name="benefit_id" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                        <option value="">Select Benefit</option>
                        <?php foreach ($benefits as $benefit): ?>
                            <option value="<?php echo $benefit['id']; ?>">
                                <?php echo $benefit['name'] . ' (' . $benefit['type'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Amount -->
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                        Amount (₱) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                </div>
                
                <!-- Date Received -->
                <div>
                    <label for="date_received" class="block text-sm font-medium text-gray-700 mb-2">
                        Date Received <span class="text-red-500">*</span>
                    </label>
                    <input type="date" id="date_received" name="date_received" 
                        value="<?php echo date('Y-m-d'); ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                </div>
                
                <!-- Remarks -->
                <div>
                    <label for="remarks" class="block text-sm font-medium text-gray-700 mb-2">
                        Remarks
                    </label>
                    <textarea id="remarks" name="remarks" rows="2"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="Optional notes..."></textarea>
                </div>
                
                <button type="submit" class="w-full px-4 py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-save mr-2"></i> Record Assistance
                </button>
            </form>
        </div>

        <?php if (hasRole('admin')): ?>
        <!-- Add Benefit Type Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-plus-square mr-2 text-primary-600"></i>Add Benefit Type
            </h3>
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="add_benefit">
                
                <!-- Benefit Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        Benefit Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="e.g., Monthly Pension"
                        required>
                </div>
                
                <!-- Benefit Type -->
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <select id="type" name="type" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        required>
                        <option value="Social Pension">Social Pension</option>
                        <option value="Medical">Medical</option>
                        <option value="Burial">Burial</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>
                    <textarea id="description" name="description" rows="3"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="Brief description of the benefit..."></textarea>
                </div>
                
                <button type="submit" class="w-full px-4 py-3 bg-secondary-600 hover:bg-secondary-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-plus mr-2"></i> Add Benefit Type
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div> 


    <!-- Benefit Types List -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-list mr-2 text-primary-600"></i>Available Benefit Types
        </h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-sm text-gray-500 border-b border-gray-200">
                        <th class="pb-3 font-medium">Benefit Name</th>
                        <th class="pb-3 font-medium">Category</th>
                        <th class="pb-3 font-medium">Description</th>
                        <?php if (hasRole('admin')): ?>
                        <th class="pb-3 font-medium">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($benefits)): ?>
                        <tr>
                            <td colspan="4" class="py-8 text-center text-gray-500">No benefit types found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($benefits as $benefit): ?>
                        <tr class="border-b border-gray-100 table-row-hover">
                            <td class="py-3 font-medium text-gray-800"><?php echo $benefit['name']; ?></td>
                            <td class="py-3">
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                    <?php 
                                    $typeColors = [
                                        'Social Pension' => 'bg-blue-100 text-blue-700',
                                        'Medical' => 'bg-green-100 text-green-700',
                                        'Burial' => 'bg-gray-100 text-gray-700',
                                        'Other' => 'bg-purple-100 text-purple-700'
                                    ];
                                    echo $typeColors[$benefit['type']] ?? 'bg-gray-100 text-gray-700';
                                    ?>">
                                    <?php echo $benefit['type']; ?>
                                </span>
                            </td>
                            <td class="py-3 text-gray-600"><?php echo $benefit['description'] ?? 'N/A'; ?></td>
                            <?php if (hasRole('admin')): ?>
                            <td class="py-3">
                                <form method="POST" action="" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this benefit type?');">
                                    <input type="hidden" name="action" value="delete_benefit">
                                    <input type="hidden" name="benefit_id" value="<?php echo $benefit['id']; ?>">
                                    <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Assistance Records -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-history mr-2 text-primary-600"></i>Recent Assistance Records
        </h3>
        <div class="overflow-x-auto">
            <table class="w-full data-table">
                <thead>
                    <tr class="text-left text-sm text-gray-500 border-b border-gray-200">
                        <th class="pb-3 font-medium">Date</th>
                        <th class="pb-3 font-medium">Senior Citizen</th>
                        <th class="pb-3 font-medium">Benefit</th>
                        <th class="pb-3 font-medium">Amount</th>
                        <th class="pb-3 font-medium">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assistanceRecords)): ?>
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-500">No assistance records found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($assistanceRecords as $record): ?>
                        <tr class="border-b border-gray-100 table-row-hover">
                            <td class="py-3 text-gray-600"><?php echo formatDate($record['date_received']); ?></td>
                            <td class="py-3">
                                <span class="text-primary-600 font-medium"><?php echo $record['osca_id']; ?></span>
                                <p class="text-sm text-gray-600"><?php echo $record['senior_name']; ?></p>
                            </td>
                            <td class="py-3 text-gray-800"><?php echo $record['benefit_name']; ?></td>
                            <td class="py-3 font-medium text-green-600">₱<?php echo number_format($record['amount'], 2); ?></td>
                            <td class="py-3 text-gray-600"><?php echo $record['remarks'] ?? 'N/A'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

