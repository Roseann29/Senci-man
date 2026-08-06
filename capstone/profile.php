<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pdo = getDBConnection();

// Get senior ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    $_SESSION['error_message'] = 'Invalid senior citizen ID.';
    redirect('seniors.php');
}

// Get senior details
try {
    $stmt = $pdo->prepare("
        SELECT sc.*, b.name as barangay_name 
        FROM senior_citizens sc 
        LEFT JOIN barangays b ON sc.barangay_id = b.id 
        WHERE sc.id = ?
    ");
    $stmt->execute([$id]);
    $senior = $stmt->fetch();
    
    if (!$senior) {
        $_SESSION['error_message'] = 'Senior citizen not found.';
        redirect('seniors.php');
    }
    
    // Get benefits received
    $stmt = $pdo->prepare("
        SELECT ar.*, b.name as benefit_name, b.type as benefit_type, u.full_name as processed_by_name
        FROM assistance_records ar
        LEFT JOIN benefits b ON ar.benefit_id = b.id
        LEFT JOIN users u ON ar.processed_by = u.id
        WHERE ar.senior_citizen_id = ?
        ORDER BY ar.date_received DESC
    ");
    $stmt->execute([$id]);
    $benefits = $stmt->fetchAll();
    
    // Calculate total benefits received
    $totalBenefits = 0;
    foreach ($benefits as $benefit) {
        $totalBenefits += floatval($benefit['amount']);
    }
    
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'Error loading record: ' . $e->getMessage();
    redirect('seniors.php');
}

$pageTitle = 'Senior Citizen Profile';

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Senior Citizen Profile</h2>
            <p class="text-gray-500">View and manage senior citizen information</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="seniors.php" class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to List
            </a>
            <a href="register.php?edit=<?php echo $senior['id']; ?>" class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-colors">
                <i class="fas fa-edit mr-2"></i>
                Edit
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                <i class="fas fa-print mr-2"></i>
                Print
            </button>
        </div>
    </div>

    <!-- Profile Card -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile Photo & Basic Info -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="text-center">
                <div class="w-32 h-32 mx-auto mb-4 rounded-full bg-primary-100 flex items-center justify-center">
                    <span class="text-4xl font-bold text-primary-600">
                        <?php echo strtoupper(substr($senior['first_name'], 0, 1) . substr($senior['last_name'], 0, 1)); ?>
                    </span>
                </div>
                <h3 class="text-xl font-bold text-gray-800">
                    <?php echo $senior['first_name'] . ' ' . $senior['middle_name'] . ' ' . $senior['last_name'] . ' ' . $senior['suffix']; ?>
                </h3>
                <p class="text-primary-600 font-medium"><?php echo $senior['osca_id']; ?></p>
                <span class="inline-block mt-2 px-3 py-1 text-sm font-medium rounded-full 
                    <?php echo $senior['status'] == 'Active' ? 'bg-green-100 text-green-700' : 
                        ($senior['status'] == 'Deceased' ? 'bg-gray-100 text-gray-700' : 'bg-red-100 text-red-700'); ?>">
                    <?php echo $senior['status']; ?>
                </span>
            </div>
            
            <div class="mt-6 space-y-4">
                <div class="flex items-center justify-between py-3 border-b border-gray-100">
                    <span class="text-gray-500"><i class="fas fa-birthday-cake mr-2"></i>Age</span>
                    <span class="font-medium text-gray-800"><?php echo $senior['age']; ?> years old</span>
                </div>
                <div class="flex items-center justify-between py-3 border-b border-gray-100">
                    <span class="text-gray-500"><i class="fas fa-venus-mars mr-2"></i>Gender</span>
                    <span class="font-medium text-gray-800">
                        <i class="fas fa-<?php echo $senior['gender'] === 'Male' ? 'mars text-blue-500' : 'venus text-pink-500'; ?> mr-1"></i>
                        <?php echo $senior['gender']; ?>
                    </span>
                </div>
                <div class="flex items-center justify-between py-3 border-b border-gray-100">
                    <span class="text-gray-500"><i class="fas fa-heart mr-2"></i>Civil Status</span>
                    <span class="font-medium text-gray-800"><?php echo $senior['civil_status'] ?? 'N/A'; ?></span>
                </div>
                <div class="flex items-center justify-between py-3">
                    <span class="text-gray-500"><i class="fas fa-calendar mr-2"></i>Date Registered</span>
                    <span class="font-medium text-gray-800"><?php echo formatDate($senior['created_at']); ?></span>
                </div>
            </div>
        </div>

        <!-- Personal Information -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Contact & Address -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-home mr-2 text-primary-600"></i>Address & Contact
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Address</p>
                        <p class="font-medium text-gray-800"><?php echo $senior['address'] ?? 'N/A'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Barangay</p>
                        <p class="font-medium text-gray-800"><?php echo $senior['barangay_name'] ?? 'N/A'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Contact Number</p>
                        <p class="font-medium text-gray-800"><?php echo $senior['contact_number'] ?? 'N/A'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Date of Birth</p>
                        <p class="font-medium text-gray-800"><?php echo formatDate($senior['date_of_birth']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Benefits Received -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-hand-holding-heart mr-2 text-primary-600"></i>Benefits & Assistance
                    </h3>
                    <span class="text-sm text-gray-500">
                        Total: <span class="font-bold text-green-600">₱<?php echo number_format($totalBenefits, 2); ?></span>
                    </span>
                </div>
                
                <?php if (empty($benefits)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-gift text-4xl mb-3 text-gray-300"></i>
                        <p>No benefits recorded yet</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left text-sm text-gray-500 border-b border-gray-200">
                                    <th class="pb-3 font-medium">Benefit Type</th>
                                    <th class="pb-3 font-medium">Benefit Name</th>
                                    <th class="pb-3 font-medium">Amount</th>
                                    <th class="pb-3 font-medium">Date Received</th>
                                    <th class="pb-3 font-medium">Processed By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($benefits as $benefit): ?>
                                <tr class="border-b border-gray-100 table-row-hover">
                                    <td class="py-3">
                                        <span class="px-2 py-1 text-xs font-medium rounded-full 
                                            <?php 
                                            $typeColors = [
                                                'Social Pension' => 'bg-blue-100 text-blue-700',
                                                'Medical' => 'bg-green-100 text-green-700',
                                                'Burial' => 'bg-gray-100 text-gray-700',
                                                'Other' => 'bg-purple-100 text-purple-700'
                                            ];
                                            echo $typeColors[$benefit['benefit_type']] ?? 'bg-gray-100 text-gray-700';
                                            ?>">
                                            <?php echo $benefit['benefit_type']; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-gray-800"><?php echo $benefit['benefit_name']; ?></td>
                                    <td class="py-3 font-medium text-green-600">₱<?php echo number_format($benefit['amount'], 2); ?></td>
                                    <td class="py-3 text-gray-600"><?php echo formatDate($benefit['date_received']); ?></td>
                                    <td class="py-3 text-gray-600"><?php echo $benefit['processed_by_name'] ?? 'N/A'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Remarks/Notes -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-sticky-note mr-2 text-primary-600"></i>Additional Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Last Updated</p>
                        <p class="font-medium text-gray-800"><?php echo formatDate($senior['updated_at']); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text.text-gray-500 mb-1">Record ID</p>
                        <p class="font-medium text-gray-800">#<?php echo $senior['id']; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Print Styles -->
<style>
@media print {
    .no-print {
        display: none !important;
    }
    body {
        background: white !important;
    }
    .shadow-sm, .shadow-lg {
        box-shadow: none !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>

