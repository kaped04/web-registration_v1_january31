<?php
header('Content-Type: application/json; charset=utf-8');
ob_start();

try {
    require_once '../dbConnection.php';

    $db = new Database();
    $conn = $db->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    if (!isset($_GET['owner'])) {
        throw new Exception('Owner name required');
    }
    
    $ownerName = trim($_GET['owner']);
    
    // Split owner name into first and last (assume format: First Last)
    $parts = explode(' ', $ownerName, 2);
    $fName = trim($parts[0] ?? '');
    $lName = trim($parts[1] ?? '');
    
    error_log("get_owner_vehicles - fName: $fName, lName: $lName");
    
    if (!$fName || !$lName) {
        throw new Exception('Invalid owner name format');
    }
    
    // Get all vehicles for this owner (not just fully registered ones)
    $query = "SELECT v.*, vo.fName, vo.lName, vo.email, vo.role, 
                     vo.course, vo.year, vo.section, vo.academicYear, vo.employment_type,
                     r.issuedBy AS rfidIssuedBy, r.status AS rfidStatus 
              FROM vehicle v 
              LEFT JOIN vehicleowner vo ON v.OwnerID = vo.OwnerID 
              LEFT JOIN rfidtag r ON v.stickerID = r.stickerID
              WHERE vo.fName = ? AND vo.lName = ?
              ORDER BY v.plateNum";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception('Query prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param("ss", $fName, $lName);
    
    if (!$stmt->execute()) {
        throw new Exception('Query execute failed: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $vehicles = [];
    
    while ($row = $result->fetch_assoc()) {
        $vehicles[] = $row;
    }
    
    error_log("Found " . count($vehicles) . " vehicles for owner");
    
    if (count($vehicles) > 0) {
        ob_end_clean();
        echo json_encode(['success' => true, 'vehicles' => $vehicles]);
    } else {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'No vehicles found for this owner']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    ob_end_clean();
    error_log('get_owner_vehicles error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} finally {
    if (isset($db)) {
        $db->closeConnection();
    }
}
exit;