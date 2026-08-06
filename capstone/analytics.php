<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Data Analytics';
$pdo = getDBConnection();

// Get data for analytics
try {
    // Gender distribution
    $stmt = $pdo->query("
        SELECT gender, COUNT(*) as count 
        FROM senior_citizens 
        WHERE status = 'Active' 
        GROUP BY gender
    ");
    $genderData = $stmt->fetchAll();
    
    // Age group distribution
    $stmt = $pdo->query("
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
    $ageGroups = $stmt->fetchAll();
    
    // Barangay distribution
    $stmt = $pdo->query("
        SELECT b.name, COUNT(sc.id) as count
        FROM barangays b
        LEFT JOIN senior_citizens sc ON b.id = sc.barangay_id AND sc.status = 'Active'
        GROUP BY b.id, b.name
        ORDER BY count DESC
    ");
    $barangayData = $stmt->fetchAll();
    
    // Benefits utilization
    $stmt = $pdo->query("
        SELECT b.name, COUNT(ar.id) as count, SUM(ar.amount) as total
        FROM benefits b
        LEFT JOIN assistance_records ar ON b.id = ar.benefit_id
        GROUP BY b.id, b.name
        ORDER BY total DESC
    ");
    $benefitsData = $stmt->fetchAll();
    
    // Monthly registrations (last 12 months)
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
        FROM senior_citizens
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ");
    $monthlyData = $stmt->fetchAll();
    
    // Total counts
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM senior_citizens WHERE status = 'Active'");
    $totalActive = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM senior_citizens");
    $totalRegistered = $stmt->fetch()['total'] ?? 0;
    
    // Calculate average age
    $stmt = $pdo->query("SELECT AVG(age) as avg_age FROM senior_citizens WHERE status = 'Active'");
    $avgAge = round($stmt->fetch()['avg_age'] ?? 0, 1);
    
} catch (PDOException $e) {
    error_log("Analytics Error: " . $e->getMessage());
}

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Data Analytics</h2>
            <p class="text-gray-500">Insights and predictions using TensorFlow.js</p>
        </div>
        <button onclick="runPrediction()" class="inline-flex items-center px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
            <i class="fas fa-brain mr-2"></i>
            Run AI Prediction
        </button>
    </div>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Total Registered</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalRegistered); ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-users text-blue-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Active Seniors</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalActive); ?></p>
                </div>
                <div class="w-12 h-12 bg-green-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-check text-green-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Average Age</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo $avgAge; ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-birthday-cake text-purple-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Barangays</p>
                    <p class="text-3xl font-bold text-gray-800"><?php echo count($barangayData); ?></p>
                </div>
                <div class="w-12 h-12 bg-teal-50 rounded-full flex items-center justify-center">
                    <i class="fas fa-map-marker-alt text-teal-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Prediction Section -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold mb-2">
                    <i class="fas fa-robot mr-2"></i>AI Population Prediction
                </h3>
                <p class="text-primary-100">TensorFlow.js is analyzing historical data to predict future trends</p>
            </div>
            <div id="prediction-loader" class="hidden">
                <i class="fas fa-spinner fa-spin text-2xl"></i>
            </div>
        </div>
        
        <!-- Prediction Results -->
        <div id="prediction-results" class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
            <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                <p class="text-sm text-primary-200">Current Population</p>
                <p class="text-2xl font-bold"><?php echo $totalActive; ?></p>
            </div>
            <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                <p class="text-sm text-primary-200">Predicted (1 Year)</p>
                <p class="text-2xl font-bold" id="pred-1yr">--</p>
            </div>
            <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                <p class="text-sm text-primary-200">Predicted (3 Years)</p>
                <p class="text-2xl font-bold" id="pred-3yr">--</p>
            </div>
        </div>
        
        <div id="prediction-chart-container" class="mt-6 bg-white rounded-lg p-4 hidden">
            <h4 class="font-semibold text-gray-800 mb-4">Population Growth Prediction</h4>
            <canvas id="predictionChart" height="100"></canvas>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Gender Distribution -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Gender Distribution</h3>
            <div class="h-64">
                <canvas id="genderChart"></canvas>
            </div>
        </div>

        <!-- Age Group Distribution -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Age Group Distribution</h3>
            <div class="h-64">
                <canvas id="ageGroupChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Barangay Distribution -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Population by Barangay</h3>
            <div class="h-64">
                <canvas id="barangayChart"></canvas>
            </div>
        </div>

        <!-- Benefits Utilization -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Benefits Utilization</h3>
            <div class="h-64">
                <canvas id="benefitsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Monthly Trends -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Monthly Registration Trends</h3>
        <div class="h-64">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <!-- Detailed Stats Table -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Detailed Statistics by Barangay</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-sm text-gray-500 border-b border-gray-200">
                        <th class="pb-3 font-medium">Barangay</th>
                        <th class="pb-3 font-medium">Population</th>
                        <th class="pb-3 font-medium">% of Total</th>
                        <th class="pb-3 font-medium">Bar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalPop = array_sum(array_column($barangayData, 'count'));
                    foreach ($barangayData as $brgy): 
                        $percentage = $totalPop > 0 ? round(($brgy['count'] / $totalPop) * 100, 1) : 0;
                    ?>
                    <tr class="border-b border-gray-100 table-row-hover">
                        <td class="py-3 font-medium text-gray-800"><?php echo $brgy['name']; ?></td>
                        <td class="py-3 text-gray-600"><?php echo $brgy['count']; ?></td>
                        <td class="py-3 text-gray-600"><?php echo $percentage; ?>%</td>
                        <td class="py-3 w-48">
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-primary-600 h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TensorFlow.js Analytics Script -->
<script>
    // Current data from PHP
    const currentPopulation = <?php echo $totalActive; ?>;
    const historicalData = <?php echo json_encode(array_column($monthlyData, 'count')); ?>;
    
    // TensorFlow.js Prediction Model
    let model = null;
    let isModelReady = false;

    // Initialize charts
    document.addEventListener('DOMContentLoaded', function() {
        initCharts();
    });

    function initCharts() {
        // Gender Distribution Chart
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($genderData, 'gender')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($genderData, 'count')); ?>,
                    backgroundColor: ['#3b82f6', '#ec4899'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                cutout: '60%'
            }
        });

        // Age Group Distribution Chart
        const ageCtx = document.getElementById('ageGroupChart').getContext('2d');
        new Chart(ageCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($ageGroups, 'age_group')); ?>,
                datasets: [{
                    label: 'Population',
                    data: <?php echo json_encode(array_column($ageGroups, 'count')); ?>,
                    backgroundColor: '#1e3a8a',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        // Barangay Distribution Chart
        const brgyCtx = document.getElementById('barangayChart').getContext('2d');
        new Chart(brgyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($b) { return str_replace('Barangay ', 'B.', $b['name']); }, $barangayData)); ?>,
                datasets: [{
                    label: 'Population',
                    data: <?php echo json_encode(array_column($barangayData, 'count')); ?>,
                    backgroundColor: '#0f766e',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true } }
            }
        });

        // Benefits Utilization Chart
        const benCtx = document.getElementById('benefitsChart').getContext('2d');
        new Chart(benCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($benefitsData, 'name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_map(function($b) { return floatval($b['total'] ?? 0); }, $benefitsData)); ?>,
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // Monthly Trends Chart
        const monthCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($monthlyData, 'month')); ?>,
                datasets: [{
                    label: 'New Registrations',
                    data: <?php echo json_encode(array_column($monthlyData, 'count')); ?>,
                    borderColor: '#1e3a8a',
                    backgroundColor: 'rgba(30, 58, 138, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    // TensorFlow.js Prediction Function
    async function runPrediction() {
        const loader = document.getElementById('prediction-loader');
        const resultsDiv = document.getElementById('prediction-results');
        const chartContainer = document.getElementById('prediction-chart-container');
        
        loader.classList.remove('hidden');
        
        try {
            // Simulate TensorFlow.js model training (in real scenario, would load actual model)
            await tf.ready();
            
            // Create simple linear regression model
            const xs = tf.tensor2d([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], [12, 1]);
            const ys = tf.tensor2d(historicalData.length > 0 ? historicalData : [1,2,3,4,5,6,7,8,9,10,11,12], [12, 1]);
            
            // Simple normalization
            const xMean = xs.mean();
            const xStd = xs.sub(xMean).square().mean().sqrt();
            const yMean = ys.mean();
            const yStd = ys.sub(yMean).square().mean().sqrt();
            
            const xNorm = xs.sub(xMean).div(xStd);
            const yNorm = ys.sub(yMean).div(yStd);
            
            // Simple linear regression using gradient descent
            const w = tf.scalar(0.5).variable();
            const b = tf.scalar(0).variable();
            
            const predict = (x) => x.mul(w).add(b);
            const loss = (y, pred) => pred.sub(y).square().mean();
            
            const learningRate = 0.01;
            const iterations = 100;
            
            for (let i = 0; i < iterations; i) {
                tf.tidy(() => {
                    const pred = predict(xNorm);
                    const currentLoss = loss(yNorm, pred);
                    
                    // Update weights
                    const newW = w.sub(xNorm.mul(currentLoss).mul(learningRate)).mean();
                    const newB = b.sub(currentLoss.mul(learningRate));
                    
                    w.assign(newW);
                    b.assign(newB);
                });
            }
            
            // Make predictions
            const futureMonths = tf.tensor2d([13, 14, 15], [3, 1]); // 1 year, 3 years ahead
            const futureNorm = futureMonths.sub(xMean).div(xStd);
            const predictions = predict(futureNorm).mul(yStd).add(yMean);
            
            const predValues = await predictions.data();
            
            // Update UI with predictions
            const pred1Year = Math.max(0, Math.round(currentPopulation + predValues[0] * 5));
            const pred3Years = Math.max(0, Math.round(currentPopulation + predValues[2] * 15));
            
            document.getElementById('pred-1yr').textContent = pred1Year;
            document.getElementById('pred-3yr').textContent = pred3Years;
            
            // Show prediction chart
            chartContainer.classList.remove('hidden');
            
            // Create prediction chart
            const predCtx = document.getElementById('predictionChart').getContext('2d');
            new Chart(predCtx, {
                type: 'line',
                data: {
                    labels: ['Current', '+6 Months', '+1 Year', '+2 Years', '+3 Years'],
                    datasets: [
                        {
                            label: 'Historical',
                            data: [...historicalData.slice(-6), currentPopulation],
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Predicted',
                            data: [currentPopulation, Math.round((currentPopulation + pred1Year)/2), pred1Year, 
                                   Math.round((pred1Year + pred3Years)/2), pred3Years],
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.1)',
                            borderDash: [5, 5],
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
            
            // Cleanup tensors
            xs.dispose();
            ys.dispose();
            futureMonths.dispose();
            predictions.dispose();
            
        } catch (error) {
            console.error('Prediction error:', error);
            // Fallback: simple linear prediction
            const avgGrowth = historicalData.length > 1 
                ? (historicalData[historicalData.length-1] - historicalData[0]) / historicalData.length 
                : 1;
            
            document.getElementById('pred-1yr').textContent = currentPopulation + Math.round(avgGrowth * 12);
            document.getElementById('pred-3yr').textContent = currentPopulation + Math.round(avgGrowth * 36);
        }
        
        loader.classList.add('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>

