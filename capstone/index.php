<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Dashboard';
$pdo = getDBConnection();

// Get dashboard statistics
try {
    // Total senior citizens
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM senior_citizens");
    $totalSeniors = $stmt->fetch()['total'] ?? 0;
    
    // Male count
    $stmt = $pdo->query("SELECT COUNT(*) as male FROM senior_citizens WHERE gender = 'Male'");
    $maleCount = $stmt->fetch()['male'] ?? 0;
    
    // Female count
    $stmt = $pdo->query("SELECT COUNT(*) as female FROM senior_citizens WHERE gender = 'Female'");
    $femaleCount = $stmt->fetch()['female'] ?? 0;
    
    // Active seniors
    $stmt = $pdo->query("SELECT COUNT(*) as active FROM senior_citizens WHERE status = 'Active'");
    $activeCount = $stmt->fetch()['active'] ?? 0;
    
    // Deceased
    $stmt = $pdo->query("SELECT COUNT(*) as deceased FROM senior_citizens WHERE status = 'Deceased'");
    $deceasedCount = $stmt->fetch()['deceased'] ?? 0;
    
    // Age group distribution
    $stmt = $pdo->query("
        SELECT 
            CASE 
                WHEN age >= 60 AND age < 70 THEN '60-69'
                WHEN age >= 70 AND age < 80 THEN '70-79'
                WHEN age >= 80 AND age < 90 THEN '80-89'
                WHEN age >= 90 THEN '90+'
            END as age_group,
            COUNT(*) as count
        FROM senior_citizens
        WHERE status = 'Active'
        GROUP BY age_group
        ORDER BY age_group
    ");
    $ageGroups = $stmt->fetchAll();
    
    // Barangay distribution
    $stmt = $pdo->query("
        SELECT b.name, COUNT(sc.id) as count
        FROM barangays b
        LEFT JOIN senior_citizens sc ON b.id = sc.barangay_id AND sc.status = 'Active'
        GROUP BY b.id, b.name
        ORDER BY count DESC
        LIMIT 10
    ");
    $barangayDist = $stmt->fetchAll();
    
    // Total benefits given
    $stmt = $pdo->query("SELECT SUM(amount) as total FROM assistance_records");
    $totalBenefits = $stmt->fetch()['total'] ?? 0;
    
    // Recent registrations
    $stmt = $pdo->query("
        SELECT sc.*, b.name as barangay_name
        FROM senior_citizens sc
        LEFT JOIN barangays b ON sc.barangay_id = b.id
        ORDER BY sc.created_at DESC
        LIMIT 5
    ");
    $recentRegistrations = $stmt->fetchAll();
    
    // Monthly registrations for the year
    $stmt = $pdo->query("
        SELECT MONTH(created_at) as month, COUNT(*) as count
        FROM senior_citizens
        WHERE YEAR(created_at) = YEAR(CURDATE())
        GROUP BY MONTH(created_at)
        ORDER BY month
    ");
    $monthlyRegistrations = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
}

include 'includes/header.php';
?>

<!-- Dashboard Content -->
<div class="space-y-6 fade-in">
    <!-- Welcome Message -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 rounded-xl p-6 text-white">
        <h2 class="text-2xl font-bold mb-2">Welcome back, <?php echo explode(' ', $currentUser['full_name'])[0]; ?>!</h2>
        <p class="text-primary-100">Here's what's happening with the senior citizen records today.</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Total Seniors -->
        <div class="bg-white rounded-xl shadow-sm p-6 card-hover border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Total Registered</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalSeniors); ?></p>
                </div>
                <div class="w-14 h-14 bg-blue-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-users text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <span class="text-green-500 flex items-center">
                    <i class="fas fa-arrow-up mr-1"></i> Active
                </span>
                <span class="text-gray-400 ml-2"><?php echo $activeCount; ?> records</span>
            </div>
        </div>

        <!-- Male Count -->
        <div class="bg-white rounded-xl shadow-sm p-6 card-hover border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Male</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($maleCount); ?></p>
                </div>
                <div class="w-14 h-14 bg-blue-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-male text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <span class="text-gray-400"><?php echo $totalSeniors > 0 ? round(($maleCount / $totalSeniors) * 100, 1) : 0; ?>% of total</span>
            </div>
        </div>

        <!-- Female Count -->
        <div class="bg-white rounded-xl shadow-sm p-6 card-hover border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Female</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($femaleCount); ?></p>
                </div>
                <div class="w-14 h-14 bg-pink-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-female text-pink-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <span class="text-gray-400"><?php echo $totalSeniors > 0 ? round(($femaleCount / $totalSeniors) * 100, 1) : 0; ?>% of total</span>
            </div>
        </div>

        <!-- Total Benefits -->
        <div class="bg-white rounded-xl shadow-sm p-6 card-hover border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Total Benefits Given</p>
                    <p class="text-3xl font-bold text-gray-800">₱<?php echo number_format($totalBenefits, 0); ?></p>
                </div>
                <div class="w-14 h-14 bg-green-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-peso-sign text-green-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <span class="text-gray-400">As of <?php echo date('F Y'); ?></span>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Gender Distribution Chart -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Gender Distribution</h3>
            <div class="h-64">
                <canvas id="genderChart"></canvas>
            </div>
        </div>

        <!-- Age Group Distribution Chart -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Age Group Distribution</h3>
            <div class="h-64">
                <canvas id="ageGroupChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Second Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Barangay Distribution -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 lg:col-span-2">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Top Barangays by Senior Population</h3>
            <div class="h-64">
                <canvas id="barangayChart"></canvas>
            </div>
        </div>

        <!-- Status Overview -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Status Overview</h3>
            <div class="h-64">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Registrations Table -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Recent Registrations</h3>
            <a href="seniors.php" class="text-primary-600 hover:text-primary-800 text-sm font-medium">View All <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-sm text-gray-500 border-b border-gray-200">
                        <th class="pb-3 font-medium">OSCA ID</th>
                        <th class="pb-3 font-medium">Name</th>
                        <th class="pb-3 font-medium">Age</th>
                        <th class="pb-3 font-medium">Gender</th>
                        <th class="pb-3 font-medium">Barangay</th>
                        <th class="pb-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentRegistrations)): ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-500">No records found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentRegistrations as $senior): ?>
                        <tr class="border-b border-gray-100 table-row-hover">
                            <td class="py-3 text-sm font-medium text-primary-600"><?php echo $senior['osca_id']; ?></td>
                            <td class="py-3 text-sm"><?php echo $senior['first_name'] . ' ' . $senior['last_name']; ?></td>
                            <td class="py-3 text-sm"><?php echo $senior['age']; ?></td>
                            <td class="py-3 text-sm"><?php echo $senior['gender']; ?></td>
                            <td class="py-3 text-sm"><?php echo $senior['barangay_name'] ?? 'N/A'; ?></td>
                            <td class="py-3">
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                    <?php echo $senior['status'] == 'Active' ? 'bg-green-100 text-green-700' : 
                                        ($senior['status'] == 'Deceased' ? 'bg-gray-100 text-gray-700' : 'bg-red-100 text-red-700'); ?>">
                                    <?php echo $senior['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart Scripts -->
<script>
    // Gender Distribution Chart
    const genderCtx = document.getElementById('genderChart').getContext('2d');
    new Chart(genderCtx, {
        type: 'doughnut',
        data: {
            labels: ['Male', 'Female'],
            datasets: [{
                data: [<?php echo $maleCount; ?>, <?php echo $femaleCount; ?>],
                backgroundColor: ['#1347b0ff', '#ec4899'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            cutout: '65%'
        }
    });

    // Age Group Distribution Chart
    const ageGroupData = <?php echo json_encode(array_column($ageGroups, 'count')); ?>;
    const ageGroupLabels = <?php echo json_encode(array_column($ageGroups, 'age_group')); ?>;
    
    const ageGroupCtx = document.getElementById('ageGroupChart').getContext('2d');
    new Chart(ageGroupCtx, {
        type: 'bar',
        data: {
            labels: ageGroupLabels.length ? ageGroupLabels : ['60-69', '70-79', '80-89', '90+'],
            datasets: [{
                label: 'Number of Seniors',
                data: ageGroupData.length ? ageGroupData : [0, 0, 0, 0],
                backgroundColor: '#4a4c4fff',
                borderRadius: 6,
                barThickness: 40
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Barangay Distribution Chart
    const barangayLabels = <?php echo json_encode(array_column($barangayDist, 'name')); ?>;
    const barangayData = <?php echo json_encode(array_column($barangayDist, 'count')); ?>;
    
    const barangayCtx = document.getElementById('barangayChart').getContext('2d');
    new Chart(barangayCtx, {
        type: 'bar',
        data: {
            labels: barangayLabels.length ? barangayLabels : ['No Data'],
            datasets: [{
                label: 'Population',
                data: barangayData.length ? barangayData : [0],
                backgroundColor: '#0f766e',
                borderRadius: 6,
                barThickness: 30
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'pie',
        data: {
            labels: ['Active', 'Deceased', 'Inactive'],
            datasets: [{
                data: [<?php echo $activeCount; ?>, <?php echo $deceasedCount; ?>, <?php echo $totalSeniors - $activeCount - $deceasedCount; ?>],
                backgroundColor: ['#10b981', '#6b7280', '#ef4444'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 15
                    }
                }
            }
        }
    });
</script>

<?php include 'includes/footer.php'; ?>

