<?php
// Check authentication and single session
require_once 'auth_check.php';
// Set page title and current page for navigation highlighting
$pageTitle = "RFID and Vehicle Pass Management";
$currentPage = "rfid_management";
$cssFiles = ["rfid_management.css", "rfid_add_styles.css", "issue_rfid_modal.css"];
$jsFiles = ["rfid_management.js", "admin-auth.js"];

// Include database connection
require_once 'dbConnection.php';

// Create database instance
$db = new Database();
$conn = $db->getConnection();

// 1. Get pending applications awaiting physical verification
// Include both 'pending' (awaiting review) and 'approved' (awaiting physical verification) statuses.
// If `code_expiry` exists apply expiry filter for 'approved' rows; otherwise include approved rows (migration fallback).
$hasCodeExpiry = false;
$checkCol = $conn->query("SHOW COLUMNS FROM `applications` LIKE 'code_expiry'");
if ($checkCol && $checkCol->num_rows > 0) {
    $hasCodeExpiry = true;
}

// Check if vehicleowner has registration_code column (some DBs may not have applied the migration)
$hasOwnerRegCode = false;
$checkOwnerCol = $conn->query("SHOW COLUMNS FROM `vehicleowner` LIKE 'registration_code'");
if ($checkOwnerCol && $checkOwnerCol->num_rows > 0) {
    $hasOwnerRegCode = true;
}
$ownerSelect = $hasOwnerRegCode ? 'vo.registration_code AS owner_registration_code,' : 'NULL AS owner_registration_code,';

if ($hasCodeExpiry) {
    // Show approved applications awaiting physical verification and compute code_status safely.
    if ($hasOwnerRegCode) {
        $pendingQuery = "SELECT a.*, v.stickerID, v.carpassid, vo.registration_code AS owner_registration_code,
            CASE
                WHEN vo.registration_code IS NULL OR vo.registration_code = '' THEN 'no_code'
                WHEN a.code_expiry IS NOT NULL AND a.code_expiry < NOW() THEN 'expired'
                ELSE 'valid'
            END AS code_status
            FROM applications a
            LEFT JOIN vehicle v ON v.plateNum = a.plateNum
            LEFT JOIN vehicleowner vo ON a.OwnerID = vo.OwnerID
            WHERE a.registrationStatus = 'approved'
              AND (
                    a.OwnerID IS NULL OR a.OwnerID = ''
                    OR v.stickerID IS NULL OR v.stickerID = ''
                    OR v.carpassid IS NULL OR v.carpassid = ''
              )
            ORDER BY a.applicationDate DESC";
    } else {
        $pendingQuery = "SELECT a.*, v.stickerID, v.carpassid, NULL AS owner_registration_code,
            CASE
                WHEN a.code_expiry IS NOT NULL AND a.code_expiry < NOW() THEN 'expired'
                ELSE 'no_code'
            END AS code_status
            FROM applications a
            LEFT JOIN vehicle v ON v.plateNum = a.plateNum
            WHERE a.registrationStatus = 'approved'
              AND (
                    a.OwnerID IS NULL OR a.OwnerID = ''
                    OR v.stickerID IS NULL OR v.stickerID = ''
                    OR v.carpassid IS NULL OR v.carpassid = ''
              )
            ORDER BY a.applicationDate DESC";
    }
} else {
    // Migration not applied: fall back to showing approved rows without expiry enforcement
    if ($hasOwnerRegCode) {
        $pendingQuery = "SELECT a.*, v.stickerID, v.carpassid, vo.registration_code AS owner_registration_code,
            CASE WHEN vo.registration_code IS NULL OR vo.registration_code = '' THEN 'no_code' ELSE 'no_expiry' END AS code_status
            FROM applications a
            LEFT JOIN vehicle v ON v.plateNum = a.plateNum
            LEFT JOIN vehicleowner vo ON a.OwnerID = vo.OwnerID
            WHERE a.registrationStatus = 'approved'
              AND (
                    a.OwnerID IS NULL OR a.OwnerID = ''
                    OR v.stickerID IS NULL OR v.stickerID = ''
                    OR v.carpassid IS NULL OR v.carpassid = ''
              )
            ORDER BY a.applicationDate DESC";
    } else {
        $pendingQuery = "SELECT a.*, v.stickerID, v.carpassid, NULL AS owner_registration_code,
            'no_expiry' AS code_status
            FROM applications a
            LEFT JOIN vehicle v ON v.plateNum = a.plateNum
            WHERE a.registrationStatus = 'approved'
              AND (
                    a.OwnerID IS NULL OR a.OwnerID = ''
                    OR v.stickerID IS NULL OR v.stickerID = ''
                    OR v.carpassid IS NULL OR v.carpassid = ''
              )
            ORDER BY a.applicationDate DESC";
    }
    $migrationWarning = 'Database migration not applied: `code_expiry` column missing. Run sql/add_registration_code_columns.sql to enable registration code expiry checks.';
} 

$pendingResult = $conn->query($pendingQuery);

// Error Handling to prevent the 'bool' error
if (!$pendingResult) {
    die("Query Failed: " . $conn->error);
}

// 2. Get registered vehicles
$registeredQuery = "SELECT v.*, vo.fName, vo.lName, vo.email, r.status as rfidStatus, r.issuedBy 
                   FROM vehicle v 
                   JOIN vehicleowner vo ON v.OwnerID = vo.OwnerID 
                   LEFT JOIN rfidtag r ON v.stickerID = r.stickerID
                   WHERE v.stickerID IS NOT NULL AND v.stickerID != ''
                   ORDER BY v.plateNum";
$registeredResult = $conn->query($registeredQuery);

// Include header
include_once '../includes/header.php';
?>

<main class="main">
  <?php if (!empty($migrationWarning)): ?>
    <div class="alert alert-warning" style="margin: 1rem 0;">
      <?php echo htmlspecialchars($migrationWarning); ?>
    </div>
  <?php endif; ?>
  <div class="stats">
    <div class="card-flex">
      <div>
        <h3>Pending RFID</h3>
        <p>Awaiting Physical Verification</p>
        <br />
        <strong class="card-num"><?php echo $pendingResult->num_rows; ?></strong>
      </div>
    </div>
    <div class="card-flex">
      <div>
        <h3>Total Approved</h3>
        <p>Fully Registered Vehicles</p>
        <br />
        <strong class="card-num"><?php echo $registeredResult->num_rows; ?></strong>
      </div>
    </div>
    <?php if ($_SESSION['role'] === 'SSEDMMO Admin'): ?>
      <div class="card-flex">
        <div>
          <h3>Add RFID Tag</h3>
          <p>Register New RFID</p>
          <br />
          <button class="btn-add-rfid">Add RFID</button>
        </div>
      </div>

    <?php endif; ?>
  </div>

  <div class="grid">
    <div class="card">
      <div class="card-header">
        <div class="card-title-section">
          <h4 class="card-title">Pending Physical Verification</h4>
          <p>
            Approved applications awaiting document verification and RFID tag issuance
          </p>
        </div>
        <div class="search-area">
          <div class="search-box">
            <input type="text" id="searchPending" placeholder="Search by name or plate..." />
            <button class="search-btn" type="submit" title="Search">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="lucide lucide-search-icon lucide-search">
                <path d="m21 21-4.34-4.34" />
                <circle cx="11" cy="11" r="8" />
              </svg>
            </button>
          </div>
        </div>
      </div>
      <table class="rfid-table" id="pendingTable">
        <thead>
          <tr>
            <th>Owner</th>
            <th>Plate Number(s)</th>
            <th>Vehicle Type(s)</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($pendingResult && $pendingResult->num_rows > 0):
            // Group pending vehicles by owner
            $pendingOwners = [];
            while ($row = $pendingResult->fetch_assoc()) {
              $ownerKey = $row['OwnerID'];
              if (!isset($pendingOwners[$ownerKey])) {
                $pendingOwners[$ownerKey] = [
                  'name' => $row['fName'] . ' ' . $row['lName'],
                  'applicationDate' => $row['applicationDate'],
                  'vehicles' => []
                ];
              }
              $pendingOwners[$ownerKey]['vehicles'][] = [
                'plateNum' => $row['plateNum'],
                'vehicleType' => $row['vehicleType'],
                'stickerID' => $row['stickerID'],
                'carpassid' => $row['carpassid'],
                'applicationID' => $row['applicationID']
              ];
            }
            foreach ($pendingOwners as $ownerKey => $owner):
          ?>
            <tr>
              <td>
                <div class="owner-info">
                  <span class="owner-name"><strong><?php echo htmlspecialchars($owner['name']); ?></strong></span>
                  <span class="owner-email" style="display:block; font-size: 0.8rem; color: #6c757d;">
                    Submitted: <?php echo date('M d, Y', strtotime($owner['applicationDate'])); ?>
                  </span>
                  <?php 
                  // Example: Show registration code if available
                  if (!empty($owner['vehicles'][0]['registration_code'])): ?>
                    <span class="owner-regcode"><?php echo htmlspecialchars($owner['vehicles'][0]['registration_code']); ?></span>
                  <?php endif; ?>
                  <?php 
                  // Show employment status for faculty/non-teaching only
                  $role = $row['role'] ?? '';
                  $employmentType = $row['employment_type'] ?? '';
                  if ($role === 'faculty' || $role === 'non-teaching') {
                    if (!empty($employmentType) && strtolower($employmentType) !== 'n/a') {
                      $status = str_replace('_', ' ', strtolower($employmentType));
                      $status = ucwords($status);
                      // Normalize to Job Hire, Permanent, Part Time
                      if (strpos($status, 'Job') !== false) {
                        $status = 'Job Hire';
                      } elseif (strpos($status, 'Permanent') !== false) {
                        $status = 'Permanent';
                      } elseif (strpos($status, 'Part Time') !== false || strpos($status, 'Part') !== false) {
                        $status = 'Part Time';
                      }
                      echo '<span class="owner-employment">Employment Status: ' . htmlspecialchars($status) . '</span>';
                    }
                    // Do NOT show student fields for faculty/non-teaching
                  } elseif ($role === 'student') {
                    if (!empty($row['course']) && strtolower($row['course']) !== 'n/a') echo '<span class="owner-course">Course: ' . htmlspecialchars($row['course']) . '</span>';
                    if (!empty($row['year']) && strtolower($row['year']) !== 'n/a') echo '<span class="owner-year">Year: ' . htmlspecialchars($row['year']) . '</span>';
                    if (!empty($row['section']) && strtolower($row['section']) !== 'n/a') echo '<span class="owner-section">Section: ' . htmlspecialchars($row['section']) . '</span>';
                    if (!empty($row['academicYear']) && strtolower($row['academicYear']) !== 'n/a') echo '<span class="owner-acadyear">Academic Year: ' . htmlspecialchars($row['academicYear']) . '</span>';
                  }
                  ?>
                </div>
              </td>
              <td>
                <?php foreach ($owner['vehicles'] as $v): ?>
                  <div class="plate-number owner-detail-box owner-name" style="display:block; margin-bottom:6px;"><strong><?php echo htmlspecialchars($v['plateNum']); ?></strong></div>
                <?php endforeach; ?>
              </td>
              <td>
                <?php foreach ($owner['vehicles'] as $v): ?>
                  <div class="vehicle-type" style="display:block; margin-bottom:6px;"><?php echo htmlspecialchars($v['vehicleType']); ?></div>
                <?php endforeach; ?>
              </td>
              <td>
                <div class="action-buttons">
                  <?php foreach ($owner['vehicles'] as $v): ?>
                    <?php
                      $hasAssets = isset($v['stickerID']) && !empty($v['stickerID']) && isset($v['carpassid']) && !empty($v['carpassid']);
                      if ($hasAssets): ?>
                        <button class="btn-issue" disabled title="Already Issued">Already Issued (<?php echo htmlspecialchars($v['plateNum']); ?>)</button><br>
                      <?php else: ?>
                        <button class="btn-issue" data-appid="<?php echo $v['applicationID']; ?>" data-plate="<?php echo htmlspecialchars($v['plateNum']); ?>">Issue RFID & Vehicle Pass</button><br>
                      <?php endif; ?>
                  <?php endforeach; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="4" class="no-data">No pending records found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title-section">
          <h4 class="card-title">RFID Records</h4>
          <p>Vehicles with issued RFID tags and complete registration</p>
        </div>
        <div class="search-area">
          <div class="search-box">
            <input type="text" id="searchRegistered" placeholder="Search by owner name or plate number..." />
            <button class="search-btn" type="submit" title="Search">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="lucide lucide-search-icon lucide-search">
                <path d="m21 21-4.34-4.34" />
                <circle cx="11" cy="11" r="8" />
              </svg>
            </button>
          </div>
        </div>
      </div>
      <table class="rfid-table" id="registeredTable">
        <thead>
          <tr>
            <th>Owner</th>
            <th>Plate Number(s)</th>
            <th>Vehicle Type(s)</th>
            <th>RFID & Vehicle Pass</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($registeredResult && $registeredResult->num_rows > 0):
            // Group vehicles by owner
            $owners = [];
            while ($row = $registeredResult->fetch_assoc()) {
              $ownerKey = $row['OwnerID'];
              if (!isset($owners[$ownerKey])) {
                $owners[$ownerKey] = [
                  'name' => $row['fName'] . ' ' . $row['lName'],
                  'vehicles' => []
                ];
              }
              $owners[$ownerKey]['vehicles'][] = [
                'plateNum' => $row['plateNum'],
                'vehicleType' => $row['vehicleType'],
                'stickerID' => $row['stickerID'],
                'carpassid' => $row['carpassid']
              ];
            }
            foreach ($owners as $owner):
          ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($owner['name']); ?></strong></td>
              <td>
                <?php foreach ($owner['vehicles'] as $v): ?>
                  <div><?php echo htmlspecialchars($v['plateNum']); ?></div>
                <?php endforeach; ?>
              </td>
              <td>
                <?php foreach ($owner['vehicles'] as $v): ?>
                  <div><?php echo htmlspecialchars($v['vehicleType']); ?></div>
                <?php endforeach; ?>
              </td>
              <td>
                <?php foreach ($owner['vehicles'] as $v): ?>
                  <div>
                    RFID: <span class="sticker-id"><?php echo htmlspecialchars($v['stickerID'] ?? 'N/A'); ?></span><br>
                    Vehicle Pass: <span><?php echo htmlspecialchars($v['carpassid'] ?? 'N/A'); ?></span>
                  </div>
                <?php endforeach; ?>
              </td>
              <td>
                <?php foreach ($owner['vehicles'] as $v): ?>
                  <button class="btn-revoke" data-plate="<?php echo htmlspecialchars($v['plateNum']); ?>"
                    data-sticker="<?php echo htmlspecialchars($v['stickerID'] ?? ''); ?>">
                    Revoke Access
                  </button>
                <?php endforeach; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" class="no-data">No registered vehicles found</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<div id="issueRfidPopup" class="popup-overlay">
  <div class="popup-content minimal-modal">
    <h3>Issue RFID & Vehicle Pass to <span id="vehiclePlateDisplay"></span></h3>
    <select id="rfidTagSelect">
      <option value="">Select RFID tag...</option>
    </select>
    <select id="carpassIdInput">
      <option value="">Select Vehicle Pass ID...</option>
    </select>
    <input type="hidden" id="plateNumInput" value="" />
    <input type="hidden" id="registrationCodeInput" value="" />
    <div class="modal-actions">
      <button class="btn-cancel">Cancel</button>
      <button class="btn-confirm">Issue Both</button>
    </div>
  </div>
</div>

<div id="addRfidModal" class="popup-overlay">
  <div class="popup-content">
    <h3>Add New RFID Tag</h3>
    <p>Scan the RFID tag and enter the code below. The system will automatically assign an ID.</p>
    <input type="text" id="newRfidCode" placeholder="Enter scanned RFID tag code (e.g., E0F8FEFE009806...)" />
    <div class="popup-buttons">
      <button class="btn-cancel">Cancel</button>
      <button class="btn-add-confirm">Add RFID Tag</button>
    </div>
  </div>
</div>

<div id="successPopup" class="popup-overlay">
  <div class="popup-content success-popup">
    <div class="success-icon">✓</div>
    <h3 id="successMessage">RFID Tag Issued Successfully!</h3>
    <p id="successDescription">The RFID tag has been assigned to the vehicle and is now active.</p>
    <div class="popup-buttons">
      <button class="btn-success-ok">OK</button>
    </div>
  </div>
</div>

<?php
// Close database connection
$db->closeConnection();

// Include footer
include_once '../includes/footer.php';
?>