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

    if (!isset($_GET['plateNum'])) {
        throw new Exception('Plate number required');
    }
    
    $plateNum = trim($_GET['plateNum']);
    
    error_log("get_vehicle - plateNum: $plateNum");

    $query = "SELECT v.*, vo.fName, vo.lName, vo.email, vo.role, 
                     vo.course, vo.year, vo.section, vo.academicYear, vo.employment_type,
                     r.issuedBy AS rfidIssuedBy, r.status AS rfidStatus 
              FROM vehicle v 
              LEFT JOIN vehicleowner vo ON v.OwnerID = vo.OwnerID 
              LEFT JOIN rfidtag r ON v.stickerID = r.stickerID
              WHERE v.plateNum = ?";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception('Query prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param("s", $plateNum);
    
    if (!$stmt->execute()) {
        throw new Exception('Query execute failed: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $vehicle = $result->fetch_assoc();
        error_log("Vehicle found: " . json_encode($vehicle));
        ob_end_clean();
        echo json_encode(['success' => true, 'vehicle' => $vehicle]);
    } else {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Vehicle not found']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    ob_end_clean();
    error_log('get_vehicle error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} finally {
    if (isset($db)) {
        $db->closeConnection();
    }
}
exit;