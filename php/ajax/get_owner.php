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

    if (!isset($_GET['ownerID'])) {
        throw new Exception('Owner ID required');
    }
    
    $ownerID = trim($_GET['ownerID']);
    
    error_log("get_owner - ownerID: $ownerID");
    
    $query = "SELECT * FROM vehicleowner WHERE OwnerID = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception('Query prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param("s", $ownerID);
    
    if (!$stmt->execute()) {
        throw new Exception('Query execute failed: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $owner = $result->fetch_assoc();
        error_log("Owner found: " . json_encode($owner));
        ob_end_clean();
        echo json_encode(['success' => true, 'owner' => $owner]);
    } else {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Owner not found']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    ob_end_clean();
    error_log('get_owner error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} finally {
    if (isset($db)) {
        $db->closeConnection();
    }
}
exit;