<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Reports';
$pdo = getDBConnection();

// Get filter parameters
$reportType = sanitize($_GET['report_type'] ?? 'summary');
$barangayFilter = sanitize($_GET['barangay'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? 'Active');
$dateFrom = sanitize($_GET['date_from'] ?? date('Y-01-01'));
$dateTo = sanitize($_GET['date_to'] ?? date('Y-12-31'));

$allowedBarangays = getCandoniBarangayNames();
$allowedBarangayOrder = array_flip($allowedBarangays);

// Get report data based on type
try {
    $barangays = getAllBarangays($pdo);
    $barangays = array_values(array_filter($barangays, static function ($b) use ($allowedBarangays) {
        return isset($b['name']) && in_array($b['name'], $allowedBarangays, true);
    }));
    usort($barangays, static function ($a, $b) use ($allowedBarangayOrder) {
        $aPos = $allowedBarangayOrder[$a['name']] ?? PHP_INT_MAX;
        $bPos = $allowedBarangayOrder[$b['name']] ?? PHP_INT_MAX;
        return $aPos <=> $bPos;
    });
    $allowedBarangayIds = array_map(static function ($b) {
        return (int) $b['id'];
    }, $barangays);
    $allowedBarangayIdByName = [];
    foreach ($barangays as $b) {
        $allowedBarangayIdByName[$b['name']] = (int) $b['id'];
    }

    // Ignore non-approved barangay values from query params.
    if ($barangayFilter !== '' && !in_array($barangayFilter, $allowedBarangays, true)) {
        $barangayFilter = '';
    }

    // Build beneficiary filters after validating allowed barangays.
    $whereClause = "WHERE 1=1";
    $params = [];
    if ($barangayFilter) {
        $selectedBarangayId = $allowedBarangayIdByName[$barangayFilter] ?? 0;
        if ($selectedBarangayId > 0) {
            $whereClause .= " AND sc.barangay_id = ?";
            $params[] = $selectedBarangayId;
        }
    }
    if ($statusFilter) {
        $whereClause .= " AND sc.status = ?";
        $params[] = $statusFilter;
    }
    if ($dateFrom) {
        $whereClause .= " AND sc.created_at >= ?";
        $params[] = $dateFrom;
    }
    if ($dateTo) {
        $whereClause .= " AND sc.created_at <= ?";
        $params[] = $dateTo . ' 23:59:59';
    }
    
    switch ($reportType) {
        case 'summary':
            // Summary statistics
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM senior_citizens WHERE status = 'Active'");
            $totalActive = $stmt->fetch()['total'] ?? 0;
            
            $stmt = $pdo->query("SELECT COUNT(*) as male FROM senior_citizens WHERE gender = 'Male' AND status = 'Active'");
            $totalMale = $stmt->fetch()['male'] ?? 0;
            
            $stmt = $pdo->query("SELECT COUNT(*) as female FROM senior_citizens WHERE gender = 'Female' AND status = 'Active'");
            $totalFemale = $stmt->fetch()['female'] ?? 0;
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM senior_citizens");
            $grandTotal = $stmt->fetch()['total'] ?? 0;
            break;
            
        case 'per_barangay':
            $namePlaceholders = implode(',', array_fill(0, count($allowedBarangays), '?'));
            $stmt = $pdo->prepare("
                SELECT b.name, 
                       COUNT(sc.id) as total,
                       SUM(CASE WHEN sc.gender = 'Male' THEN 1 ELSE 0 END) as male,
                       SUM(CASE WHEN sc.gender = 'Female' THEN 1 ELSE 0 END) as female
                FROM barangays b
                LEFT JOIN senior_citizens sc ON b.id = sc.barangay_id AND sc.status = 'Active'
                WHERE b.name IN ($namePlaceholders)
                GROUP BY b.id, b.name
                ORDER BY FIELD(b.name, $namePlaceholders)
            ");
            $stmt->execute(array_merge($allowedBarangays, $allowedBarangays));
            $reportData = $stmt->fetchAll();
            break;
            
        case 'per_age_group':
            $stmt = $pdo->prepare("
                SELECT 
                    CASE 
                        WHEN age >= 60 AND age < 65 THEN '60-64'
                        WHEN age >= 65 AND age < 70 THEN '65-69'
                        WHEN age >= 70 AND age < 75 THEN '70-74'
                        WHEN age >= 75 AND age < 80 THEN '75-79'
                        WHEN age >= 80 AND age < 85 THEN '80-84'
                        WHEN age >= 85 AND age < 90 THEN '85-89'
                        WHEN age >= 90 THEN '90+'
                    END as age_group,
                    COUNT(*) as count
                FROM senior_citizens
                WHERE status = 'Active'
                GROUP BY age_group
                ORDER BY age_group
            ");
            $stmt->execute();
            $reportData = $stmt->fetchAll();
            break;
            
        case 'per_gender':
            $stmt = $pdo->prepare("
                SELECT gender, 
                       COUNT(*) as count,
                       SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
                       SUM(CASE WHEN status = 'Deceased' THEN 1 ELSE 0 END) as deceased,
                       SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) as inactive
                FROM senior_citizens
                GROUP BY gender
            ");
            $stmt->execute();
            $reportData = $stmt->fetchAll();
            break;
            
        case 'beneficiaries':
            $beneficiaryWhereClause = $whereClause;
            $beneficiaryParams = $params;
            if (!empty($allowedBarangayIds)) {
                $idPlaceholders = implode(',', array_fill(0, count($allowedBarangayIds), '?'));
                $beneficiaryWhereClause .= " AND sc.barangay_id IN ($idPlaceholders)";
                $beneficiaryParams = array_merge($beneficiaryParams, $allowedBarangayIds);
            }
            $stmt = $pdo->prepare("
                SELECT sc.*, b.name as barangay_name
                FROM senior_citizens sc
                LEFT JOIN barangays b ON sc.barangay_id = b.id
                $beneficiaryWhereClause
                ORDER BY sc.last_name, sc.first_name
            ");
            $stmt->execute($beneficiaryParams);
            $reportData = $stmt->fetchAll();
            break;
            
        case 'benefits_summary':
            $stmt = $pdo->prepare("
                SELECT b.name, b.type,
                       COUNT(ar.id) as transactions,
                       SUM(ar.amount) as total_amount
                FROM benefits b
                LEFT JOIN assistance_records ar ON b.id = ar.benefit_id
                WHERE ar.date_received BETWEEN ? AND ?
                GROUP BY b.id, b.name, b.type
                ORDER BY total_amount DESC
            ");
            $stmt->execute([$dateFrom, $dateTo]);
            $reportData = $stmt->fetchAll();
            break;
            
        default:
            $reportData = [];
    }
    
} catch (PDOException $e) {
    $error_message = 'Error generating report: ' . $e->getMessage();
}

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Reports</h2>
            <p class="text-gray-500">Generate and export reports</p>
        </div>
    </div>

    <!-- Report Controls -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <form method="GET" action="" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Report Type -->
                <div>
                    <label for="report_type" class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
                    <select id="report_type" name="report_type" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                        onchange="this.form.submit()">
                        <option value="summary" <?php echo $reportType === 'summary' ? 'selected' : ''; ?>>Summary Report</option>
                        <option value="per_barangay" <?php echo $reportType === 'per_barangay' ? 'selected' : ''; ?>>By Barangay</option>
                        <option value="per_age_group" <?php echo $reportType === 'per_age_group' ? 'selected' : ''; ?>>By Age Group</option>
                        <option value="per_gender" <?php echo $reportType === 'per_gender' ? 'selected' : ''; ?>>By Gender</option>
                        <option value="beneficiaries" <?php echo $reportType === 'beneficiaries' ? 'selected' : ''; ?>>Beneficiary List</option>
                        <option value="benefits_summary" <?php echo $reportType === 'benefits_summary' ? 'selected' : ''; ?>>Benefits Summary</option>
                    </select>
                </div>
                
                <!-- Barangay Filter -->
                <div>
                    <label for="barangay" class="block text-sm font-medium text-gray-700 mb-2">Barangay</label>
                    <select id="barangay" name="barangay" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <option value="">All Barangay</option>
                        <?php foreach ($allowedBarangays as $brgyName): ?>
                            <option value="<?php echo htmlspecialchars($brgyName, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $barangayFilter === $brgyName ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brgyName, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Status Filter -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select id="status" name="status" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <option value="">All Status</option>
                        <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Deceased" <?php echo $statusFilter === 'Deceased' ? 'selected' : ''; ?>>Deceased</option>
                        <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <!-- Date From -->
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
                    <input type="date" id="date_from" name="date_from" 
                        value="<?php echo $dateFrom; ?>"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>
                
                <!-- Date To -->
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
                    <input type="date" id="date_to" name="date_to" 
                        value="<?php echo $dateTo; ?>"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>
            </div>
            
            <div class="flex items-center space-x-3">
                <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-filter mr-2"></i> Generate Report
                </button>
                
                <!-- Export Buttons -->
                <button type="button" onclick="exportToExcel()" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-file-excel mr-2"></i> Export Excel
                </button>
                
                <button type="button" onclick="window.print()" class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-print mr-2"></i> Print
                </button>
            </div>
        </form>
    </div>

    <!-- Report Display -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Report Header -->
        <div class="p-6 border-b border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">
                        <?php 
                        $titles = [
                            'summary' => 'Summary Report',
                            'per_barangay' => 'Senior Citizens by Barangay',
                            'per_age_group' => 'Senior Citizens by Age Group',
                            'per_gender' => 'Senior Citizens by Gender',
                            'beneficiaries' => 'List of Qualified Beneficiaries',
                            'benefits_summary' => 'Benefits Distribution Summary'
                        ];
                        echo $titles[$reportType] ?? 'Report';
                        ?>
                    </h3>
                    <p class="text-gray-500 text-sm">
                        Period: <?php echo formatDate($dateFrom); ?> - <?php echo formatDate($dateTo); ?>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">Generated: <?php echo date('F j, Y g:i A'); ?></p>
                    <p class="text-sm text-gray-500">OSCA Candoni</p>
                </div>
            </div>
        </div>
        
        <!-- Report Content -->
        <div class="p-6">
            <?php if ($reportType === 'summary'): ?>
                <!-- Summary Report -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="bg-primary-50 rounded-lg p-6 text-center">
                        <div class="text-4xl font-bold text-primary-600"><?php echo number_format($grandTotal); ?></div>
                        <div class="text-gray-600 mt-2">Total Registered</div>
                    </div>
                    <div class="bg-blue-50 rounded-lg p-6 text-center">
                        <div class="text-4xl font-bold text-blue-600"><?php echo number_format($totalActive); ?></div>
                        <div class="text-gray-600 mt-2">Active Seniors</div>
                    </div>
                    <div class="bg-green-50 rounded-lg p-6 text-center">
                        <div class="text-4xl font-bold text-green-600"><?php echo number_format($totalMale); ?></div>
                        <div class="text-gray-600 mt-2">Male</div>
                    </div>
                    <div class="bg-pink-50 rounded-lg p-6 text-center">
                        <div class="text-4xl font-bold text-pink-600"><?php echo number_format($totalFemale); ?></div>
                        <div class="text-gray-600 mt-2">Female</div>
                    </div>
                </div>
                
            <?php elseif ($reportType === 'per_barangay'): ?>
                <!-- By Barangay -->
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 text-left">
                            <th class="px-4 py-3 font-medium">Barangay</th>
                            <th class="px-4 py-3 font-medium text-right">Total</th>
                            <th class="px-4 py-3 font-medium text-right">Male</th>
                            <th class="px-4 py-3 font-medium text-right">Female</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grandTotal = 0; $grandMale = 0; $grandFemale = 0;
                        foreach ($reportData as $row): 
                            $grandTotal += $row['total'];
                            $grandMale += $row['male'];
                            $grandFemale += $row['female'];
                        ?>
                        <tr class="border-b border-gray-100">
                            <td class="px-4 py-3"><?php echo $row['name']; ?></td>
                            <td class="px-4 py-3 text-right font-medium"><?php echo $row['total']; ?></td>
                            <td class="px-4 py-3 text-right"><?php echo $row['male']; ?></td>
                            <td class="px-4 py-3 text-right"><?php echo $row['female']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-gray-100 font-bold">
                            <td class="px-4 py-3">TOTAL</td>
                            <td class="px-4 py-3 text-right"><?php echo $grandTotal; ?></td>
                            <td class="px-4 py-3 text-right"><?php echo $grandMale; ?></td>
                            <td class="px-4 py-3 text-right"><?php echo $grandFemale; ?></td>
                        </tr>
                    </tbody>
                </table>
                
            <?php elseif ($reportType === 'per_age_group'): ?>
                <!-- By Age Group -->
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 text-left">
                            <th class="px-4 py-3 font-medium">Age Group</th>
                            <th class="px-4 py-3 font-medium text-right">Count</th>
                            <th class="px-4 py-3 font-medium text-right">Percentage</th>
                            <th class="px-4 py-3 font-medium">Distribution</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total = array_sum(array_column($reportData, 'count'));
                        foreach ($reportData as $row): 
                            $percentage = $total > 0 ? round(($row['count'] / $total) * 100, 1) : 0;
                        ?>
                        <tr class="border-b border-gray-100">
                            <td class="px-4 py-3 font-medium"><?php echo $row['age_group']; ?> years</td>
                            <td class="px-4 py-3 text-right"><?php echo $row['count']; ?></td>
                            <td class="px-4 py-3 text-right"><?php echo $percentage; ?>%</td>
                            <td class="px-4 py-3 w-48">
                                <div class="w-full bg-gray-200 rounded-full h-3">
                                    <div class="bg-primary-600 h-3 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
            <?php elseif ($reportType === 'per_gender'): ?>
                <!-- By Gender -->
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 text-left">
                            <th class="px-4 py-3 font-medium">Gender</th>
                            <th class="px-4 py-3 font-medium text-right">Total</th>
                            <th class="px-4 py-3 font-medium text-right">Active</th>
                            <th class="px-4 py-3 font-medium text-right">Deceased</th>
                            <th class="px-4 py-3 font-medium text-right">Inactive</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $row): ?>
                        <tr class="border-b border-gray-100">
                            <td class="px-4 py-3 font-medium">
                                <i class="fas fa-<?php echo $row['gender'] === 'Male' ? 'mars text-blue-500' : 'venus text-pink-500'; ?> mr-2"></i>
                                <?php echo $row['gender']; ?>
                            </td>
                            <td class="px-4 py-3 text-right font-medium"><?php echo $row['count']; ?></td>
                            <td class="px-4 py-3 text-right text-green-600"><?php echo $row['active']; ?></td>
                            <td class="px-4 py-3 text-right text-gray-600"><?php echo $row['deceased']; ?></td>
                            <td class="px-4 py-3 text-right text-red-600"><?php echo $row['inactive']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
            <?php elseif ($reportType === 'beneficiaries'): ?>
                <!-- Beneficiary List -->
                <table class="w-full data-table">
                    <thead>
                        <tr class="bg-gray-50 text-left">
                            <th class="px-4 py-3 font-medium">OSCA ID</th>
                            <th class="px-4 py-3 font-medium">Name</th>
                            <th class="px-4 py-3 font-medium">Age</th>
                            <th class="px-4 py-3 font-medium">Gender</th>
                            <th class="px-4 py-3 font-medium">Barangay</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $row): ?>
                        <tr class="border-b border-gray-100">
                            <td class="px-4 py-3 font-medium text-primary-600"><?php echo $row['osca_id']; ?></td>
                            <td class="px-4 py-3"><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                            <td class="px-4 py-3"><?php echo $row['age']; ?></td>
                            <td class="px-4 py-3"><?php echo $row['gender']; ?></td>
                            <td class="px-4 py-3"><?php echo $row['barangay_name'] ?? 'N/A'; ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                    <?php echo $row['status'] == 'Active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'; ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
            <?php elseif ($reportType === 'benefits_summary'): ?>
                <!-- Benefits Summary -->
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 text-left">
                            <th class="px-4 py-3 font-medium">Benefit Name</th>
                            <th class="px-4 py-3 font-medium">Type</th>
                            <th class="px-4 py-3 font-medium text-right">Transactions</th>
                            <th class="px-4 py-3 font-medium text-right">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grandTransactions = 0;
                        $grandAmount = 0;
                        foreach ($reportData as $row): 
                            $grandTransactions += $row['transactions'];
                            $grandAmount += floatval($row['total_amount']);
                        ?>
                        <tr class="border-b border-gray-100">
                            <td class="px-4 py-3 font-medium"><?php echo $row['name']; ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700">
                                    <?php echo $row['type']; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right"><?php echo $row['transactions']; ?></td>
                            <td class="px-4 py-3 text-right font-medium text-green-600">₱<?php echo number_format($row['total_amount'] ?? 0, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-gray-100 font-bold">
                            <td class="px-4 py-3" colspan="2">TOTAL</td>
                            <td class="px-4 py-3 text-right"><?php echo $grandTransactions; ?></td>
                            <td class="px-4 py-3 text-right">₱<?php echo number_format($grandAmount, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Export to Excel Script -->
<script>
function exportToExcel() {
    // Get report data
    const reportType = document.getElementById('report_type').value;
    
    // Create a simple Excel file using a data URL
    let csvContent = "data:text/csv;charset=utf-8,";
    
    // Add headers based on report type
    switch(reportType) {
        case 'per_barangay':
            csvContent += "Barangay,Total,Male,Female\n";
            <?php if(isset($reportData)): ?>
            <?php foreach($reportData as $row): ?>
            csvContent += "<?php echo $row['name']; ?>,<?php echo $row['total']; ?>,<?php echo $row['male']; ?>,<?php echo $row['female']; ?>\n";
            <?php endforeach; ?>
            <?php endif; ?>
            break;
        case 'per_age_group':
            csvContent += "Age Group,Count,Percentage\n";
            <?php if(isset($reportData) && isset($total)): ?>
            <?php foreach($reportData as $row): ?>
            csvContent += "<?php echo $row['age_group']; ?>,<?php echo $row['count']; ?>,<?php echo $total > 0 ? round(($row['count']/$total)*100,1) : 0; ?>%\n";
            <?php endforeach; ?>
            <?php endif; ?>
            break;
        case 'beneficiaries':
            csvContent += "OSCA ID,Name,Age,Gender,Barangay,Status\n";
            <?php if(isset($reportData)): ?>
            <?php foreach($reportData as $row): ?>
            csvContent += "<?php echo $row['osca_id']; ?>,<?php echo $row['first_name'].' '.$row['last_name']; ?>,<?php echo $row['age']; ?>,<?php echo $row['gender']; ?>,<?php echo $row['barangay_name'] ?? 'N/A'; ?>,<?php echo $row['status']; ?>\n";
            <?php endforeach; ?>
            <?php endif; ?>
            break;
        default:
            csvContent += "Report,Value\n";
            csvContent += "Total Active,<?php echo $totalActive ?? 0; ?>\n";
            csvContent += "Male,<?php echo $totalMale ?? 0; ?>\n";
            csvContent += "Female,<?php echo $totalFemale ?? 0; ?>\n";
    }
    
    // Download the file
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "report_<?php echo $reportType; ?>_<?php echo date('Y-m-d'); ?>.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<!-- Print Styles -->
<style>
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
    .shadow-sm { box-shadow: none !important; }
    .border { border: 1px solid #ddd !important; }
}
</style>

<?php include 'includes/footer.php'; ?>

