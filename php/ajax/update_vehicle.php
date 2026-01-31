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

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    $plateNum = isset($_POST['plateNum']) ? trim($_POST['plateNum']) : null;
    
    error_log('Update vehicle - plateNum: ' . ($plateNum ?? 'NULL'));
    
    if (!$plateNum) {
        throw new Exception('Plate number is required');
    }
    
    if (isset($_POST['vehicleType']) && !empty($_POST['vehicleType'])) {
        // Update vehicle info
        $vehicleType = trim($_POST['vehicleType']);
        $model = trim($_POST['model'] ?? '');
        $manufacturer = trim($_POST['manufacturer'] ?? '');
        $color = trim($_POST['color'] ?? '');
        
        error_log("Updating vehicle $plateNum - type: $vehicleType, model: $model, manufacturer: $manufacturer, color: $color");
        
        if (!$vehicleType || !$model || !$manufacturer || !$color) {
            throw new Exception('Missing required fields');
        }
        
        $query = "UPDATE vehicle SET vehicleType = ?, model = ?, manufacturer = ?, color = ? WHERE plateNum = ?";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Database prepare error: ' . $conn->error);
        }
        
        $stmt->bind_param("sssss", $vehicleType, $model, $manufacturer, $color, $plateNum);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to update vehicle: ' . $stmt->error);
        }
        
        $affected = $stmt->affected_rows;
        error_log("Update affected rows: $affected");
        
        if ($affected === 0) {
            throw new Exception('No vehicle found with plate number: ' . $plateNum);
        }
        
        $stmt->close();
        
        $result = ['success' => true, 'message' => 'Vehicle updated successfully'];
        
    } else if (isset($_POST['stickerID']) || isset($_POST['carpassid'])) {
        // Update RFID/Car Pass info
        $stickerID = isset($_POST['stickerID']) ? trim($_POST['stickerID']) : null;
        
        $query = "UPDATE vehicle SET stickerID = ? WHERE plateNum = ?";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Database prepare error: ' . $conn->error);
        }
        
        $stmt->bind_param("ss", $stickerID, $plateNum);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to update RFID record: ' . $stmt->error);
        }
        
        $affected = $stmt->affected_rows;
        error_log("RFID update affected rows: $affected");
        
        $stmt->close();
        
        $result = ['success' => true, 'message' => 'RFID record updated successfully'];
        
    } else {
        throw new Exception('No data to update');
    }
    
    ob_end_clean();
    echo json_encode($result);
    
} catch (Exception $e) {
    ob_end_clean();
    $errorMsg = $e->getMessage();
    error_log('Update vehicle error: ' . $errorMsg);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $errorMsg]);
} finally {
    if (isset($db)) {
        $db->closeConnection();
    }
}
exit;