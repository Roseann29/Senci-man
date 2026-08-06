<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$pageTitle = 'Register Senior Citizen';
$pdo = getDBConnection();
ensureSeniorCitizensLocationColumns($pdo);
ensureBarangayMapColumns($pdo);
seedBarangayMapPinsIfEmpty($pdo);

// Get edit ID if present
$editId = isset($_GET['edit']) ? intval($_GET['edit']) : null;
$senior = null;

if ($editId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM senior_citizens WHERE id = ?");
        $stmt->execute([$editId]);
        $senior = $stmt->fetch();
        if (!$senior) {
            $_SESSION['error_message'] = 'Senior citizen not found.';
            redirect('seniors.php');
        }
        $pageTitle = 'Edit Senior Citizen';
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Error loading record: ' . $e->getMessage();
        redirect('seniors.php');
    }
}

// Only allow the updated Candoni barangay list.
$allowedBarangays = getCandoniBarangayNames();
$allowedBarangayOrder = array_flip($allowedBarangays);
$allowedBarangaySeeds = getCandoniBarangaySeeds();
$allowedBarangayMapByName = [];
foreach ($allowedBarangaySeeds as $seed) {
    $allowedBarangayMapByName[$seed[0]] = [
        'code' => $seed[1],
        'lat' => $seed[2],
        'lng' => $seed[3],
    ];
}

// Ensure the approved Candoni barangays exist in DB so dropdown is never empty.
try {
    $insertBarangayStmt = $pdo->prepare(
        "INSERT INTO barangays (name, code, map_lat, map_lng) VALUES (?, ?, ?, ?)"
    );
    $updateBarangayStmt = $pdo->prepare(
        "UPDATE barangays SET code = ?, map_lat = ?, map_lng = ? WHERE name = ?"
    );
    foreach ($allowedBarangaySeeds as $seed) {
        $checkStmt = $pdo->prepare("SELECT id FROM barangays WHERE name = ? LIMIT 1");
        $checkStmt->execute([$seed[0]]);
        if (!$checkStmt->fetchColumn()) {
            $insertBarangayStmt->execute([$seed[0], $seed[1], $seed[2], $seed[3]]);
        } else {
            $updateBarangayStmt->execute([$seed[1], $seed[2], $seed[3], $seed[0]]);
        }
    }
} catch (PDOException $e) {
    // Non-fatal for form display; keep page usable.
    error_log('register.php barangay seed: ' . $e->getMessage());
}

// Get barangays
$barangays = getAllBarangays($pdo);
$barangays = array_values(array_filter($barangays, static function ($b) use ($allowedBarangays) {
    return isset($b['name']) && in_array($b['name'], $allowedBarangays, true);
}));
usort($barangays, static function ($a, $b) use ($allowedBarangayOrder) {
    $aPos = $allowedBarangayOrder[$a['name']] ?? PHP_INT_MAX;
    $bPos = $allowedBarangayOrder[$b['name']] ?? PHP_INT_MAX;
    return $aPos <=> $bPos;
});

$currentBarangayName = '';
if ($senior && !empty($senior['barangay_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT name FROM barangays WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $senior['barangay_id']]);
        $currentBarangayName = (string) ($stmt->fetchColumn() ?: '');
    } catch (PDOException $e) {
        $currentBarangayName = '';
    }
}

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Get form data
        $firstName = sanitize($_POST['first_name'] ?? '');
        $middleName = sanitize($_POST['middle_name'] ?? '');
        $lastName = sanitize($_POST['last_name'] ?? '');
        $suffix = sanitize($_POST['suffix'] ?? '');
        $dateOfBirth = sanitize($_POST['date_of_birth'] ?? '');
        $age = intval($_POST['age'] ?? 0);
        $gender = sanitize($_POST['gender'] ?? '');
        $civilStatus = sanitize($_POST['civil_status'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $barangayName = sanitize($_POST['barangay_id'] ?? '');
        $barangayId = 0;
        $contactNumber = sanitize($_POST['contact_number'] ?? '');
        $status = sanitize($_POST['status'] ?? 'Active');

        $latRaw = trim($_POST['latitude'] ?? '');
        $lngRaw = trim($_POST['longitude'] ?? '');
        $latitude = null;
        $longitude = null;
        
        // Validation
        $errors = [];

        if ($latRaw !== '' || $lngRaw !== '') {
            if ($latRaw === '' || $lngRaw === '' || !is_numeric($latRaw) || !is_numeric($lngRaw)) {
                $errors[] = 'Map location: set both latitude and longitude, or clear both.';
            } else {
                $latitude = round((float) $latRaw, 8);
                $longitude = round((float) $lngRaw, 8);
                if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                    $errors[] = 'Map coordinates are out of valid range.';
                }
            }
        }
        
        if (empty($firstName)) $errors[] = 'First name is required.';
        if (empty($lastName)) $errors[] = 'Last name is required.';
        if (empty($dateOfBirth)) $errors[] = 'Date of birth is required.';
        if (empty($gender)) $errors[] = 'Gender is required.';
        if ($age < 60) $errors[] = 'Senior citizen must be at least 60 years old.';
        if ($barangayName === '') {
            $errors[] = 'Barangay is required.';
        } else if (!in_array($barangayName, $allowedBarangays, true)) {
            $errors[] = 'Selected barangay is not in the approved Candoni list.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM barangays WHERE name = ? LIMIT 1");
            $stmt->execute([$barangayName]);
            $barangayId = (int) ($stmt->fetchColumn() ?: 0);
            if ($barangayId <= 0) {
                $errors[] = 'Selected barangay was not found in database.';
            }
        }
        
        // Check for duplicate (only for new records)
        if (!$editId) {
            $stmt = $pdo->prepare("SELECT id FROM senior_citizens WHERE first_name = ? AND last_name = ? AND date_of_birth = ?");
            $stmt->execute([$firstName, $lastName, $dateOfBirth]);
            if ($stmt->fetch()) {
                $errors[] = 'A senior citizen with similar name and date of birth already exists.';
            }
        }
        
        if (!empty($errors)) {
            throw new Exception(implode('<br>', $errors));
        }
        
        if ($editId) {
            // Update existing record
            $stmt = $pdo->prepare("
                UPDATE senior_citizens SET 
                    first_name = ?, middle_name = ?, last_name = ?, suffix = ?,
                    date_of_birth = ?, age = ?, gender = ?, civil_status = ?,
                    address = ?, latitude = ?, longitude = ?, barangay_id = ?, contact_number = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $firstName, $middleName, $lastName, $suffix,
                $dateOfBirth, $age, $gender, $civilStatus,
                $address, $latitude, $longitude, $barangayId, $contactNumber, $status, $editId
            ]);
            $_SESSION['success_message'] = 'Senior citizen updated successfully!';
        } else {
            // Generate new OSCA ID
            $oscaId = generateOSCAId($pdo);
            
            // Insert new record
            $stmt = $pdo->prepare("
                INSERT INTO senior_citizens (
                    osca_id, first_name, middle_name, last_name, suffix,
                    date_of_birth, age, gender, civil_status, address,
                    latitude, longitude, barangay_id, contact_number, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $oscaId, $firstName, $middleName, $lastName, $suffix,
                $dateOfBirth, $age, $gender, $civilStatus, $address,
                $latitude, $longitude, $barangayId, $contactNumber, $status
            ]);
            $_SESSION['success_message'] = 'Senior citizen registered successfully!';
        }
        
        $pdo->commit();
        redirect('seniors.php');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

include 'includes/header.php';
?>

<!-- Page Content -->
<div class="space-y-6 fade-in">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><?php echo $editId ? 'Edit' : 'Register'; ?> Senior Citizen</h2>
            <p class="text-gray-500"><?php echo $editId ? 'Update senior citizen information' : 'Add a new senior citizen to the system'; ?></p>
        </div>
        <a href="seniors.php" class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to List
        </a>
    </div>

    <!-- Error Message -->
    <?php if ($error_message): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg flex items-center fade-in">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <!-- Registration Form -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form method="POST" action="" class="space-y-8">
            
            <!-- Personal Information -->
            <div>
                <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">
                    <i class="fas fa-user mr-2 text-primary-600"></i>Personal Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- First Name -->
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                            First Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="first_name" name="first_name" 
                            value="<?php echo $senior['first_name'] ?? ''; ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            required>
                    </div>
                    
                    <!-- Middle Name -->
                    <div>
                        <label for="middle_name" class="block text-sm font-medium text-gray-700 mb-2">
                            Middle Name
                        </label>
                        <input type="text" id="middle_name" name="middle_name" 
                            value="<?php echo $senior['middle_name'] ?? ''; ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                    
                    <!-- Last Name -->
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                            Last Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="last_name" name="last_name" 
                            value="<?php echo $senior['last_name'] ?? ''; ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            required>
                    </div>
                    
                    <!-- Suffix -->
                    <div>
                        <label for="suffix" class="block text-sm font-medium text-gray-700 mb-2">
                            Suffix (Sr., Jr., etc.)
                        </label>
                        <input type="text" id="suffix" name="suffix" 
                            value="<?php echo $senior['suffix'] ?? ''; ?>"
                            placeholder="e.g., Sr., Jr., III"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                    
                    <!-- Date of Birth -->
                    <div>
                        <label for="date_of_birth" class="block text-sm font-medium text-gray-700 mb-2">
                            Date of Birth <span class="text-red-500">*</span>
                        </label>
                        <input type="date" id="date_of_birth" name="date_of_birth" 
                            value="<?php echo $senior['date_of_birth'] ?? ''; ?>"
                            max="<?php echo date('Y-m-d', strtotime('-60 years')); ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            required>
                    </div>
                    
                    <!-- Age (Auto-calculated) -->
                    <div>
                        <label for="age" class="block text-sm font-medium text-gray-700 mb-2">
                            Age <span class="text-red-500">*</span>
                        </label>
                        <input type="number" id="age" name="age" 
                            value="<?php echo $senior['age'] ?? ''; ?>"
                            min="60" max="120"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            readonly>
                        <p class="text-xs text-gray-500 mt-1">Auto-calculated from date of birth</p>
                    </div>
                    
                    <!-- Gender -->
                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">
                            Gender <span class="text-red-500">*</span>
                        </label>
                        <select id="gender" name="gender" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo ($senior['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($senior['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>
                    
                    <!-- Civil Status -->
                    <div>
                        <label for="civil_status" class="block text-sm font-medium text-gray-700 mb-2">
                            Civil Status
                        </label>
                        <select id="civil_status" name="civil_status" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Status</option>
                            <option value="Single" <?php echo ($senior['civil_status'] ?? '') === 'Single' ? 'selected' : ''; ?>>Single</option>
                            <option value="Married" <?php echo ($senior['civil_status'] ?? '') === 'Married' ? 'selected' : ''; ?>>Married</option>
                            <option value="Widowed" <?php echo ($senior['civil_status'] ?? '') === 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                            <option value="Divorced" <?php echo ($senior['civil_status'] ?? '') === 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                            <option value="Separated" <?php echo ($senior['civil_status'] ?? '') === 'Separated' ? 'selected' : ''; ?>>Separated</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Address Information -->
            <div>
                <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">
                    <i class="fas fa-home mr-2 text-primary-600"></i>Address Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Street Address -->
                    <div>
                        <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                            House No. / Street / Purok
                        </label>
                        <input type="text" id="address" name="address" 
                            value="<?php echo $senior['address'] ?? ''; ?>"
                            placeholder="e.g., Purok Mangga, Block 5"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                    
                    <!-- Barangay -->
                    <div>
                        <label for="barangay_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Barangay <span class="text-red-500">*</span>
                        </label>
                        <select id="barangay_id" name="barangay_id" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            required>
                            <option value="">Select Barangay</option>
                            <?php foreach ($allowedBarangays as $barangayName): ?>
                                <?php
                                $meta = $allowedBarangayMapByName[$barangayName] ?? null;
                                $blat = $meta['lat'] ?? null;
                                $blng = $meta['lng'] ?? null;
                                $hasPin = $blat !== null && $blat !== '' && $blng !== null && $blng !== '' && is_numeric($blat) && is_numeric($blng);
                                ?>
                                <option value="<?php echo htmlspecialchars($barangayName, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php if ($hasPin): ?>data-map-lat="<?php echo htmlspecialchars((string) $blat, ENT_QUOTES, 'UTF-8'); ?>" data-map-lng="<?php echo htmlspecialchars((string) $blng, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>
                                    <?php echo $currentBarangayName === $barangayName ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($barangayName); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="md:col-span-2 space-y-3">
                        <label class="block text-sm font-medium text-gray-700">
                            <i class="fas fa-map-pin mr-1 text-emerald-600"></i>Exact residence coordinates
                        </label>
                        <p class="text-xs text-gray-500">Choosing <strong>barangay</strong> places the pin in that barangay’s <strong>residential area inside Candoni</strong> (not the barangay hall). Add purok/street and tab out, or use <strong>Place from address</strong>, to refine. Drag the marker to the exact house.</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="btnGeocodeRegisterAddress"
                                class="px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg border border-gray-200 transition-colors">
                                <i class="fas fa-search-location mr-1"></i> Place from address
                            </button>
                            <button type="button" id="btnClearRegisterCoords"
                                class="px-3 py-2 text-sm bg-white hover:bg-gray-50 text-gray-700 rounded-lg border border-gray-300 transition-colors">
                                <i class="fas fa-eraser mr-1"></i> Clear pin
                            </button>
                        </div>
                        <div id="registerLocationMap" class="h-80 w-full rounded-lg border border-gray-200"></div>
                        <p id="reg_coord_summary" class="text-xs text-gray-600">No pin set — seniors list will estimate from address only.</p>
                        <input type="hidden" name="latitude" id="reg_lat"
                            value="<?php echo isset($senior['latitude']) && $senior['latitude'] !== null && $senior['latitude'] !== '' ? htmlspecialchars((string) $senior['latitude']) : ''; ?>">
                        <input type="hidden" name="longitude" id="reg_lng"
                            value="<?php echo isset($senior['longitude']) && $senior['longitude'] !== null && $senior['longitude'] !== '' ? htmlspecialchars((string) $senior['longitude']) : ''; ?>">
                    </div>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div>
                <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">
                    <i class="fas fa-phone mr-2 text-primary-600"></i>Contact Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Contact Number -->
                    <div>
                        <label for="contact_number" class="block text-sm font-medium text-gray-700 mb-2">
                            Contact Number
                        </label>
                        <input type="text" id="contact_number" name="contact_number" 
                            value="<?php echo $senior['contact_number'] ?? ''; ?>"
                            placeholder="e.g., 09123456789"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                    
                    <!-- Status -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <select id="status" name="status" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500"
                            required>
                            <option value="Active" <?php echo ($senior['status'] ?? 'Active') === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Deceased" <?php echo ($senior['status'] ?? '') === 'Deceased' ? 'selected' : ''; ?>>Deceased</option>
                            <option value="Inactive" <?php echo ($senior['status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- OSCA ID (for edit mode) -->
            <?php if ($editId && isset($senior['osca_id'])): ?>
            <div class="bg-primary-50 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fas fa-id-card text-primary-600 text-xl mr-3"></i>
                    <div>
                        <p class="text-sm text-gray-600">OSCA ID Number</p>
                        <p class="text-xl font-bold text-primary-800"><?php echo $senior['osca_id']; ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Form Actions -->
            <div class="flex items-center justify-end space-x-4 pt-4 border-t">
                <a href="seniors.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-save mr-2"></i>
                    <?php echo $editId ? 'Update' : 'Register'; ?> Senior Citizen
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$regMapLat = null;
$regMapLng = null;
if ($senior && isset($senior['latitude'], $senior['longitude'])
    && $senior['latitude'] !== null && $senior['latitude'] !== ''
    && $senior['longitude'] !== null && $senior['longitude'] !== ''
    && is_numeric($senior['latitude']) && is_numeric($senior['longitude'])) {
    $regMapLat = (float) $senior['latitude'];
    $regMapLng = (float) $senior['longitude'];
}
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="assets/js/nominatim-candoni.js"></script>
<script>
window._REG_MAP = {
    candoni: [9.8261, 122.6047],
    initial: <?php echo json_encode($regMapLat !== null ? [$regMapLat, $regMapLng] : null, JSON_NUMERIC_CHECK); ?>
};
(function () {
    var mapEl = document.getElementById('registerLocationMap');
    if (!mapEl || typeof L === 'undefined') return;

    var candoni = window._REG_MAP.candoni;
    var init = window._REG_MAP.initial;
    var map = L.map('registerLocationMap').setView(init || candoni, init ? 17 : 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var marker = null;
    var latIn = document.getElementById('reg_lat');
    var lngIn = document.getElementById('reg_lng');
    var summary = document.getElementById('reg_coord_summary');

    function updateSummary() {
        if (latIn.value && lngIn.value) {
            summary.textContent = 'Pin: ' + parseFloat(latIn.value).toFixed(6) + ', ' + parseFloat(lngIn.value).toFixed(6) + ' — saved with this record.';
        } else {
            summary.textContent = 'No pin set — seniors list will estimate from address only.';
        }
    }

    function setPin(latlng) {
        if (marker) {
            map.removeLayer(marker);
        }
        marker = L.marker(latlng, { draggable: true }).addTo(map);
        latIn.value = latlng.lat.toFixed(8);
        lngIn.value = latlng.lng.toFixed(8);
        updateSummary();
        marker.on('dragend', function () {
            var p = marker.getLatLng();
            latIn.value = p.lat.toFixed(8);
            lngIn.value = p.lng.toFixed(8);
            updateSummary();
        });
    }

    map.on('click', function (e) {
        setPin(e.latlng);
    });

    if (init) {
        setPin(L.latLng(init[0], init[1]));
    }

    var btnGeo = document.getElementById('btnGeocodeRegisterAddress');
    var geocodeSeq = 0;
    var userChangedBarangay = false;

    /** Use OSM-registered barangay area pin (DB), not Nominatim hall/POI. */
    function placePinFromBarangaySelect(selectEl) {
        if (!selectEl || !selectEl.value) {
            return false;
        }
        var opt = selectEl.options[selectEl.selectedIndex];
        if (!opt) return false;
        var ml = opt.getAttribute('data-map-lat');
        var mg = opt.getAttribute('data-map-lng');
        if (ml === null || ml === '' || mg === null || mg === '') {
            return false;
        }
        var lat = parseFloat(ml);
        var lon = parseFloat(mg);
        if (isNaN(lat) || isNaN(lon)) return false;
        var ll = L.latLng(lat, lon);
        map.setView(ll, 16);
        setPin(ll);
        return true;
    }

    function getAddressBarangay() {
        var addrEl = document.getElementById('address');
        var sel = document.getElementById('barangay_id');
        return {
            addr: addrEl ? addrEl.value.trim() : '',
            brgy: (sel && sel.options[sel.selectedIndex]) ? sel.options[sel.selectedIndex].text.trim() : '',
            barangayId: sel ? String(sel.value || '') : ''
        };
    }

    /**
     * @param {boolean} showAlerts - false for automatic barangay/address updates
     * @param {boolean} requireBarangay - if true, skip when no barangay selected (auto mode)
     */
    async function applyGeocodeToMap(showAlerts, requireBarangay) {
        var g = getAddressBarangay();
        if (requireBarangay && !g.barangayId) {
            return;
        }

        if (typeof window.candoniBuildGeocodeQueries !== 'function' ||
            typeof window.candoniNominatimGeocode !== 'function') {
            if (showAlerts) {
                alert('Geocoder script failed to load. Refresh the page or place the pin manually.');
            }
            return;
        }

        geocodeSeq += 1;
        var mySeq = geocodeSeq;
        if (btnGeo && showAlerts) btnGeo.disabled = true;

        var prevSummary = summary.textContent;
        if (!showAlerts && g.barangayId) {
            summary.textContent = 'Looking up address online…';
        }

        try {
            var queries = window.candoniBuildGeocodeQueries(g.addr, g.brgy);
            var hit = await window.candoniNominatimGeocode(queries, g.addr || null);
            if (mySeq !== geocodeSeq) return;
            if (hit) {
                var ll = L.latLng(hit.lat, hit.lon);
                map.setView(ll, 17);
                setPin(ll);
            } else if (showAlerts) {
                alert('Could not match that address online. Try a simpler street/purok, pick barangay, or click the map to set the pin.');
            } else {
                if (!latIn.value) {
                    summary.textContent = 'Could not auto-place pin for this location. Click the map or use “Place from address”.';
                } else {
                    summary.textContent = prevSummary;
                    updateSummary();
                }
            }
        } catch (err) {
            console.warn(err);
            if (mySeq !== geocodeSeq) return;
            if (showAlerts) {
                alert('Could not look up the address. Click the map to place a pin.');
            } else if (!latIn.value) {
                summary.textContent = 'Could not auto-locate. Click the map or use “Place from address”.';
            } else {
                updateSummary();
            }
        } finally {
            if (btnGeo && showAlerts) btnGeo.disabled = false;
        }
    }

    var barangaySel = document.getElementById('barangay_id');
    if (barangaySel) {
        barangaySel.addEventListener('change', function () {
            userChangedBarangay = true;
            if (!this.value) {
                return;
            }
            if (placePinFromBarangaySelect(this)) {
                return;
            }
            applyGeocodeToMap(false, true);
        });
    }

    var addressEl = document.getElementById('address');
    if (addressEl) {
        addressEl.addEventListener('blur', function () {
            if (!this.value.trim()) return;
            var sel = document.getElementById('barangay_id');
            if (sel && sel.value) {
                applyGeocodeToMap(false, true);
            }
        });
    }

    var btnClear = document.getElementById('btnClearRegisterCoords');
    if (btnClear) {
        btnClear.addEventListener('click', function () {
            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }
            latIn.value = '';
            lngIn.value = '';
            updateSummary();
            map.setView(candoni, 13);
        });
    }

    if (btnGeo) {
        btnGeo.addEventListener('click', function () {
            applyGeocodeToMap(true, false);
        });
    }

    setTimeout(function () { map.invalidateSize(); }, 350);

    // Form repost: barangay may be selected without firing `change` — auto-pin once if still no coordinates
    setTimeout(function () {
        if (userChangedBarangay) return;
        var sel = document.getElementById('barangay_id');
        if (sel && sel.value && !latIn.value) {
            if (!placePinFromBarangaySelect(sel)) {
                applyGeocodeToMap(false, true);
            }
        }
    }, 600);
})();
</script>

<script>
    // Auto-calculate age when date of birth changes
    document.getElementById('date_of_birth').addEventListener('change', function() {
        const dob = new Date(this.value);
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const monthDiff = today.getMonth() - dob.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        
        if (age >= 60) {
            document.getElementById('age').value = age;
        } else {
            alert('Senior citizen must be at least 60 years old. Please select an earlier date.');
            this.value = '';
            document.getElementById('age').value = '';
        }
    });
</script>

<?php include 'includes/footer.php'; ?>

