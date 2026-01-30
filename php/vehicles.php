<?php
session_start();

// Check authentication and single session
require_once 'auth_check.php';

// Set page title and current page for navigation highlighting
$pageTitle = "Vehicles";
$currentPage = "vehicles";
$cssFiles = ["vehicles.css"];
$jsFiles = ["script.js", "admin-auth.js", "vehicles.js"];

// Include database connection
require_once 'dbConnection.php';

// Create database instance
$db = new Database();
$conn = $db->getConnection();

// Get only fully registered vehicles (with both RFID tag and car pass)
$query = "SELECT v.*, vo.fName, vo.lName, vo.email, 
                    COUNT(viol.violationID) as pending_violations
                    FROM vehicle v 
                    LEFT JOIN vehicleowner vo ON v.OwnerID = vo.OwnerID 
                    LEFT JOIN violations viol ON v.plateNum = viol.plateNum AND viol.status = 'pending'
                    WHERE v.stickerID IS NOT NULL AND v.stickerID <> ''
                        AND v.carpassid IS NOT NULL AND v.carpassid <> ''
                    GROUP BY v.plateNum
                    ORDER BY v.plateNum";
$result = $conn->query($query);

// Include header
include_once '../includes/header.php';
?>

<main class="main">
    <div class="container">
        <div class="header">
            <h2>Vehicles</h2>
            <div class="header-actions">
                <div class="search-container">
                    <input type="text" id="searchInput" placeholder="Search vehicles..." />
                    <button class="search-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="lucide lucide-search">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </button>
                </div>
                <div class="filter-container">
                    <select id="filterStatus">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
                <?php if ($_SESSION['role'] === 'SSEDMMO Admin'): ?>
                    <button class="add-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="lucide lucide-plus">
                            <path d="M5 12h14" />
                            <path d="M12 5v14" />
                        </svg>
                        Add Vehicle
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <table class="data-table" style="width:100%;">
                <thead>
                    <tr>
                        <th style="text-align:left;">Plate Number</th>
                        <th style="text-align:left;">Owner</th>
                        <th style="text-align:left;">Vehicle Type</th>
                        <th style="text-align:left;">Model</th>
                        <th style="text-align:left;">Manufacturer</th>
                        <th style="text-align:left;">RFID Tag</th>
                        <th style="text-align:left;">Car Pass ID</th>
                        <th style="text-align:left;">Violations</th>
                        <th style="text-align:left;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result && $result->num_rows > 0):
                        // Group vehicles by owner
                        $owners = [];
                        while ($row = $result->fetch_assoc()) {
                            $ownerKey = $row['OwnerID'];
                            if (!isset($owners[$ownerKey])) {
                                $owners[$ownerKey] = [
                                    'name' => trim(($row['fName'] ?? '') . ' ' . ($row['lName'] ?? '')),
                                    'vehicles' => []
                                ];
                            }
                            $owners[$ownerKey]['vehicles'][] = [
                                'plateNum' => $row['plateNum'],
                                'vehicleType' => $row['vehicleType'],
                                'model' => $row['model'],
                                'manufacturer' => $row['manufacturer'],
                                'stickerID' => $row['stickerID'],
                                'carpassid' => $row['carpassid'],
                                'pending_violations' => $row['pending_violations']
                            ];
                        }
                        foreach ($owners as $owner):
                    ?>
                        <tr>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <div><?php echo htmlspecialchars($v['plateNum']); ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;"><div class="owner-info"><strong><?php echo htmlspecialchars($owner['name']); ?></strong></div></td>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <div><?php echo htmlspecialchars($v['vehicleType']); ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <div><?php echo htmlspecialchars($v['model']); ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <div><?php echo htmlspecialchars($v['manufacturer']); ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <div><?php echo !empty($v['stickerID']) ? htmlspecialchars($v['stickerID']) : '<span style="color:#f59e0b;">Not Assigned</span>'; ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <div><?php echo !empty($v['carpassid']) ? htmlspecialchars($v['carpassid']) : '<span style="color:#f59e0b;">Not Assigned</span>'; ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;">
                                <?php foreach ($owner['vehicles'] as $v): ?>
                                    <?php if ($v['pending_violations'] > 0): ?>
                                        <div><span class="violation-badge" data-plate="<?php echo $v['plateNum']; ?>" style="cursor: pointer;">⚠️ <?php echo $v['pending_violations']; ?> Pending</span></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </td>
                            <td style="text-align:left;">
                                <div class="action-buttons">
                                    <button class="btn-view" data-owner="<?php echo htmlspecialchars($owner['name']); ?>">View</button>
                                    <?php if ($_SESSION['role'] === 'SSEDMMO Admin'): ?>
                                        <button class="btn-edit" data-owner="<?php echo htmlspecialchars($owner['name']); ?>">Edit</button>
                                        <button class="btn-delete" data-owner="<?php echo htmlspecialchars($owner['name']); ?>">Delete</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="no-data">No vehicles found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div id="addModal" class="modal">
    <div class="modal-content" style="text-align:left;">
        <span class="close">&times;</span>
        <h3>Add New Vehicle</h3>
        <form id="addForm">
            <input type="hidden" name="action" value="add">

            <div class="form-group">
                <label>Owner:</label>
                <select id="addOwnerID" name="ownerID" required>
                    <option value="">Select Owner</option>
                    <?php
                    $ownerQuery = "SELECT vo.OwnerID, vo.fName, vo.lName, vo.email FROM vehicleowner vo WHERE EXISTS (SELECT 1 FROM vehicle v WHERE v.OwnerID = vo.OwnerID AND v.stickerID IS NOT NULL AND v.stickerID != '' AND v.carpassid IS NOT NULL AND v.carpassid != '') ORDER BY vo.lName, vo.fName";
                    $ownerResult = $conn->query($ownerQuery);
                    if ($ownerResult && $ownerResult->num_rows > 0) {
                        while ($owner = $ownerResult->fetch_assoc()) {
                            echo '<option value="' . htmlspecialchars($owner['OwnerID']) . '">' .
                                htmlspecialchars($owner['fName'] . ' ' . $owner['lName'] . ' (' . $owner['email'] . ')') . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label>Plate Number:</label>
                <input type="text" id="addPlateNum" name="plateNum" required>
            </div>

            <div class="form-group">
                <label>Vehicle Type:</label>
                <select id="addVehicleType" name="vehicleType" required>
                    <option value="">Select Type</option>
                    <option value="Car">Car</option>
                    <option value="Motorcycle">Motorcycle</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Model:</label>
                <input type="text" id="addModel" name="model" required>
            </div>

            <div class="form-group">
                <label>Manufacturer:</label>
                <input type="text" id="addManufacturer" name="manufacturer" required>
            </div>

            <div class="form-group">
                <label>Color:</label>
                <input type="text" id="addColor" name="color" required>
            </div>

            <div class="form-group">
                <label>Cubic Capacity (cc):</label>
                <input type="number" id="addCubicCapacity" name="cubicCapacity">
            </div>

            <div class="form-group">
                <label>Number of Wheels:</label>
                <select id="addNumWheels" name="numOfWheels" required>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="4">4</option>
                </select>
            </div>

            <div class="form-group">
                <label>Fuel Type:</label>
                <select id="addFuelType" name="fuelType" required>
                    <option value="Gasoline">Gasoline</option>
                    <option value="Diesel">Diesel</option>
                    <option value="Electric">Electric</option>
                    <option value="Hybrid">Hybrid</option>
                </select>
            </div>

            <hr style="margin:15px 0;">
            <p style="color:#dc2626;font-weight:600;">Admin Confirmation Required</p>

            <div class="form-group">
                <label>Admin Password:</label>
                <input type="password" id="addVehicleAdminPassword" name="adminPassword" required placeholder="Confirm your password">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel">Cancel</button>
                <button type="button" id="saveAdd" class="btn-save">Add Vehicle</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Edit Vehicle</h3>
        <form id="editForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="editPlateNum" name="plateNum">

            <div class="form-group">
                <label>Type:</label>
                <input type="text" id="editVehicleType" name="vehicleType">
            </div>

            <div class="form-group">
                <label>Model:</label>
                <input type="text" id="editModel" name="model">
            </div>

            <div class="form-group">
                <label>Manufacturer:</label>
                <input type="text" id="editManufacturer" name="manufacturer">
            </div>

            <div class="form-group">
                <label>Color:</label>
                <input type="text" id="editColor" name="color">
            </div>

            <hr style="margin:15px 0;">
            <div class="form-group">
                <label>Admin Password:</label>
                <input type="password" id="editVehicleAdminPassword" name="adminPassword" required placeholder="Confirm password">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel">Cancel</button>
                <button type="button" id="saveEdit" class="btn-save">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<div id="viewModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Vehicle Details</h3>
        <div id="viewContent"></div>
    </div>
</div>

<div id="deleteVehicleModal" class="modal">
    <div class="modal-content small">
        <h3 class="text-danger">Confirm Deletion</h3>
        <p>Are you sure you want to delete this vehicle? This action cannot be undone.</p>
        <form id="deleteForm">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" id="deleteVehiclePlateNum" name="plateNum">
            <div class="form-group">
                <label>Admin Password:</label>
                <input type="password" id="deleteVehicleAdminPassword" name="adminPassword" required placeholder="Enter password">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel">Cancel</button>
                <button type="button" id="confirmDeleteVehicleBtn" class="btn-danger">Delete Vehicle</button>
            </div>
        </form>
    </div>
</div>

<?php
$db->closeConnection();
include_once '../includes/footer.php';
?>