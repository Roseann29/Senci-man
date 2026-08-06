<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Senior Citizens';
$pdo = getDBConnection();
ensureSeniorCitizensLocationColumns($pdo);

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    requireAdmin();
    try {
        $stmt = $pdo->prepare("DELETE FROM senior_citizens WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $_SESSION['success_message'] = 'Senior citizen record deleted successfully.';
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Error deleting record: ' . $e->getMessage();
    }
    redirect('seniors.php');
}

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$barangayFilter = sanitize($_GET['barangay'] ?? '');
$genderFilter = sanitize($_GET['gender'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');

// Build query
$query = "
    SELECT sc.*, b.name as barangay_name 
    FROM senior_citizens sc 
    LEFT JOIN barangays b ON sc.barangay_id = b.id 
    WHERE 1=1
";
$params = [];

if ($search) {
    $query .= " AND (sc.first_name LIKE ? OR sc.last_name LIKE ? OR sc.osca_id LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($barangayFilter) {
    $query .= " AND sc.barangay_id = ?";
    $params[] = $barangayFilter;
}

if ($genderFilter) {
    $query .= " AND sc.gender = ?";
    $params[] = $genderFilter;
}

if ($statusFilter) {
    $query .= " AND sc.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY sc.last_name, sc.first_name";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $seniors = $stmt->fetchAll();
    
    // Get barangays for filter
    $barangays = getAllBarangays($pdo);
} catch (PDOException $e) {
    $seniors = [];
    $barangays = [];
    $_SESSION['error_message'] = 'Error loading records: ' . $e->getMessage();
}

// Build geocode query per senior (address + barangay + municipality)
$seniorMapLocations = [];
foreach ($seniors as $senior) {
    $addr = trim((string)($senior['address'] ?? ''));
    $brgy = trim((string)($senior['barangay_name'] ?? ''));
    $parts = array_filter([$addr, $brgy, 'Candoni', 'Negros Occidental', 'Philippines'], static function ($p) {
        return $p !== '';
    });
    $query = implode(', ', $parts);
    if ($query === '') {
        $query = 'Candoni, Negros Occidental, Philippines';
    }
    $fullName = trim(preg_replace('/\s+/', ' ', implode(' ', array_filter([
        $senior['first_name'] ?? '',
        $senior['middle_name'] ?? '',
        $senior['last_name'] ?? '',
        $senior['suffix'] ?? '',
    ]))));
    $geocodeQueries = [];
    if ($query !== '') {
        $geocodeQueries[] = $query;
    }
    if ($addr !== '') {
        $geocodeQueries[] = implode(', ', array_filter(
            [$addr, 'Candoni', 'Negros Occidental', 'Philippines'],
            static function ($p) {
                return $p !== '';
            }
        ));
    }
    if ($brgy !== '') {
        $geocodeQueries[] = $brgy . ', Candoni, Negros Occidental, Philippines';
        $geocodeQueries[] = $brgy . ', Candoni, Philippines';
    }
    $geocodeQueries[] = 'Candoni, Negros Occidental, Philippines';
    $geocodeQueries[] = 'Candoni, Negros Occidental, Western Visayas, Philippines';
    $geocodeQueries = array_values(array_unique($geocodeQueries));

    $lat = $senior['latitude'] ?? null;
    $lng = $senior['longitude'] ?? null;
    $hasExact = $lat !== null && $lat !== '' && $lng !== null && $lng !== ''
        && is_numeric($lat) && is_numeric($lng);

    $seniorMapLocations[(int) $senior['id']] = [
        'name' => $fullName,
        'query' => $query,
        'geocodeQueries' => $geocodeQueries,
        'streetForStructured' => $addr !== '' ? $addr : null,
        'lat' => $hasExact ? (float) $lat : null,
        'lng' => $hasExact ? (float) $lng : null,
    ];
}

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Senior Citizens</h2>
            <p class="text-gray-500">Manage and view all registered senior citizens</p>
        </div>
        <a href="register.php" class="inline-flex items-center px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Register New
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-100">
        <form method="GET" action="" class="flex flex-wrap gap-4">
            <!-- Search -->
            <div class="flex-1 min-w-[200px]">
                <div class="relative">
                    <input type="text" name="search" value="<?php echo $search; ?>" 
                        placeholder="Search by name or OSCA ID..."
                        class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <!-- Barangay Filter -->
            <select name="barangay" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="">All Barangays</option>
                <?php foreach ($barangays as $barangay): ?>
                    <option value="<?php echo $barangay['id']; ?>" <?php echo $barangayFilter == $barangay['id'] ? 'selected' : ''; ?>>
                        <?php echo $barangay['name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <!-- Gender Filter -->
            <select name="gender" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="">All Genders</option>
                <option value="Male" <?php echo $genderFilter === 'Male' ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo $genderFilter === 'Female' ? 'selected' : ''; ?>>Female</option>
            </select>
            
            <!-- Status Filter -->
            <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="">All Status</option>
                <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Deceased" <?php echo $statusFilter === 'Deceased' ? 'selected' : ''; ?>>Deceased</option>
                <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            
            <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-white rounded-lg transition-colors">
                <i class="fas fa-filter mr-2"></i> Filter
            </button>
            
            <?php if ($search || $barangayFilter || $genderFilter || $statusFilter): ?>
                <a href="seniors.php" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors">
                    <i class="fas fa-times mr-2"></i> Clear
                </a>
            <?php endif; ?>
        </form>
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

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full data-table">
                <thead>
                    <tr class="bg-gray-50 text-left text-sm text-gray-600 font-medium">
                        <th class="px-6 py-4">OSCA ID</th>
                        <th class="px-6 py-4">Full Name</th>
                        <th class="px-6 py-4">Age</th>
                        <th class="px-6 py-4">Gender</th>
                        <th class="px-6 py-4">Barangay</th>
                        <th class="px-6 py-4">Contact</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($seniors)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-users text-4xl mb-3 text-gray-300"></i>
                                <p>No senior citizens found</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($seniors as $senior): ?>
                        <tr class="table-row-hover">
                            <td class="px-6 py-4">
                                <span class="text-primary-600 font-medium"><?php echo $senior['osca_id']; ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-primary-100 flex items-center justify-center mr-3">
                                        <span class="text-primary-600 font-medium">
                                            <?php echo strtoupper(substr($senior['first_name'], 0, 1) . substr($senior['last_name'], 0, 1)); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800">
                                            <?php echo $senior['first_name'] . ' ' . $senior['middle_name'] . ' ' . $senior['last_name'] . ' ' . $senior['suffix']; ?>
                                        </p>
                                        <p class="text-sm text-gray-500"><?php echo formatDate($senior['date_of_birth']); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?php echo $senior['age']; ?></td>
                            <td class="px-6 py-4">
                                <span class="flex items-center">
                                    <i class="fas fa-<?php echo $senior['gender'] === 'Male' ? 'mars text-blue-500' : 'venus text-pink-500'; ?> mr-2"></i>
                                    <?php echo $senior['gender']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?php echo $senior['barangay_name'] ?? 'N/A'; ?></td>
                            <td class="px-6 py-4 text-gray-600"><?php echo $senior['contact_number'] ?? 'N/A'; ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                    <?php echo $senior['status'] == 'Active' ? 'bg-green-100 text-green-700' : 
                                        ($senior['status'] == 'Deceased' ? 'bg-gray-100 text-gray-700' : 'bg-red-100 text-red-700'); ?>">
                                    <?php echo $senior['status']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <button type="button"
                                        onclick="openSeniorMap(<?php echo (int) $senior['id']; ?>)"
                                        class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors"
                                        title="Map — residence location">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </button>
                                    <a href="profile.php?id=<?php echo $senior['id']; ?>" 
                                        class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" 
                                        title="View Profile">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="register.php?edit=<?php echo $senior['id']; ?>" 
                                        class="p-2 text-yellow-600 hover:bg-yellow-50 rounded-lg transition-colors" 
                                        title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if (hasRole('admin')): ?>
                                    <a href="seniors.php?action=delete&id=<?php echo $senior['id']; ?>" 
                                        class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" 
                                        title="Delete"
                                        onclick="return confirmDelete('Are you sure you want to delete this record? This action cannot be undone.');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="assets/js/nominatim-candoni.js"></script>

<div id="seniorMapModal" class="fixed inset-0 z-[60] hidden">
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeSeniorMapModal()"></div>
    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full max-w-3xl max-h-[90vh] flex flex-col">
        <div class="bg-white rounded-xl shadow-2xl m-4 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 shrink-0">
                <h3 id="seniorMapTitle" class="text-lg font-bold text-gray-800 pr-4">Location</h3>
                <button type="button" onclick="closeSeniorMapModal()" class="text-gray-500 hover:text-gray-700 p-2" aria-label="Close">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <p id="seniorMapQuery" class="px-4 py-2 text-sm text-gray-600 border-b border-gray-50 shrink-0"></p>
            <div id="seniorMapContainer" class="h-[min(420px,50vh)] w-full bg-gray-100 shrink-0"></div>
            <p id="seniorMapFootnote" class="px-4 py-2 text-xs text-gray-500 shrink-0">Map data © <a href="https://www.openstreetmap.org/copyright" class="text-primary-600 hover:underline" target="_blank" rel="noopener">OpenStreetMap</a> contributors.</p>
        </div>
    </div>
</div>

<script>
window.SENIOR_MAP_LOCATIONS = <?php echo json_encode($seniorMapLocations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

(function () {
    let seniorLeafletMap = null;
    let seniorLeafletMarker = null;

    const CANDONI_FALLBACK = { lat: 9.8261, lng: 122.6047, zoom: 12 };

    window.closeSeniorMapModal = function () {
        document.getElementById('seniorMapModal').classList.add('hidden');
        if (seniorLeafletMap) {
            seniorLeafletMap.remove();
            seniorLeafletMap = null;
            seniorLeafletMarker = null;
        }
    };

    window.openSeniorMap = async function (id) {
        const data = window.SENIOR_MAP_LOCATIONS[String(id)] || window.SENIOR_MAP_LOCATIONS[id];
        if (!data) return;

        const modal = document.getElementById('seniorMapModal');
        const container = document.getElementById('seniorMapContainer');
        const foot = document.getElementById('seniorMapFootnote');
        document.getElementById('seniorMapTitle').textContent = data.name + ' — Residence map';

        if (seniorLeafletMap) {
            seniorLeafletMap.remove();
            seniorLeafletMap = null;
            seniorLeafletMarker = null;
        }

        const hasStored = data.lat != null && data.lng != null &&
            !isNaN(Number(data.lat)) && !isNaN(Number(data.lng));

        if (hasStored) {
            document.getElementById('seniorMapQuery').textContent =
                'Exact location: ' + Number(data.lat).toFixed(6) + ', ' + Number(data.lng).toFixed(6) + ' (saved on registration)';
            foot.textContent = 'Map data © OpenStreetMap contributors. Pin shows coordinates saved in Register / Edit.';
        } else {
            document.getElementById('seniorMapQuery').textContent = 'Geocoding: ' + (data.query || 'Candoni area');
            foot.innerHTML = 'Map data © <a href="https://www.openstreetmap.org/copyright" class="text-primary-600 hover:underline" target="_blank" rel="noopener">OpenStreetMap</a> contributors. No saved coordinates — estimating from address (Nominatim). Set exact pin under Register / Edit.';
        }

        if (!hasStored) {
            container.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500 text-sm"><i class="fas fa-spinner fa-spin mr-2"></i> Finding location…</div>';
        }
        modal.classList.remove('hidden');

        const q = (data.query && data.query.trim()) ? data.query.trim() : 'Candoni, Negros Occidental, Philippines';
        let lat = CANDONI_FALLBACK.lat;
        let lng = CANDONI_FALLBACK.lng;
        let zoom = CANDONI_FALLBACK.zoom;
        let exact = false;

        if (hasStored) {
            lat = Number(data.lat);
            lng = Number(data.lng);
            zoom = 17;
            exact = true;
        } else {
            const queries = (data.geocodeQueries && data.geocodeQueries.length)
                ? data.geocodeQueries
                : [q];
            const street = data.streetForStructured || null;
            try {
                if (typeof window.candoniNominatimGeocode === 'function') {
                    const hit = await window.candoniNominatimGeocode(queries, street);
                    if (hit) {
                        lat = hit.lat;
                        lng = hit.lon;
                        zoom = 16;
                        exact = true;
                        document.getElementById('seniorMapQuery').textContent =
                            'Geocoded: ' + hit.queryUsed + (hit.structured ? ' (structured search)' : '');
                    }
                } else {
                    var fallbackParams = new URLSearchParams({
                        format: 'json',
                        q: q,
                        limit: '5',
                        countrycodes: 'ph',
                        viewbox: '122.38,9.68,122.88,9.98',
                        bounded: '0',
                    });
                    const res = await fetch('https://nominatim.openstreetmap.org/search?' + fallbackParams.toString(), { headers: { 'Accept-Language': 'en' } });
                    const json = await res.json();
                    if (json && json.length && json[0].lat && json[0].lon) {
                        lat = parseFloat(json[0].lat);
                        lng = parseFloat(json[0].lon);
                        zoom = 16;
                        exact = true;
                    }
                }
            } catch (e) {
                console.warn('Geocoding failed', e);
            }
        }

        container.innerHTML = '';
        await new Promise(function (r) { setTimeout(r, 80); });

        seniorLeafletMap = L.map(container, { scrollWheelZoom: true }).setView([lat, lng], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(seniorLeafletMap);

        seniorLeafletMarker = L.marker([lat, lng]).addTo(seniorLeafletMap);
        var popupText = '<strong>' + (data.name || 'Senior') + '</strong><br>';
        if (hasStored) {
            popupText += 'Exact coordinates from registration.';
        } else {
            popupText += exact ? 'Estimated from address on file.' : 'Could not match address; showing Candoni area.';
        }
        seniorLeafletMarker.bindPopup(popupText).openPopup();

        seniorLeafletMap.invalidateSize();
    };
})();
</script>

<?php include 'includes/footer.php'; ?>

