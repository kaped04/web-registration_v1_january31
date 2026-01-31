<?php
// Process RFID tag issuance via AJAX
session_start();
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Check required parameters
if (!isset($_POST['plateNum']) || !isset($_POST['stickerID'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$plateNum = $_POST['plateNum'];
$stickerID = $_POST['stickerID'];

// Include database connection
require_once '../dbConnection.php';

// Create database instance
$db = new Database();
$conn = $db->getConnection();

try {
    // Check if RFID tag is available in rfidtag table
    $checkRfidQuery = "SELECT status FROM rfidtag WHERE stickerID = ?";
    $checkRfidStmt = $conn->prepare($checkRfidQuery);
    $checkRfidStmt->bind_param("s", $stickerID);
    $checkRfidStmt->execute();
    $rfidResult = $checkRfidStmt->get_result();

    if ($rfidResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid RFID tag ID']);
        exit;
    }

    $rfidData = $rfidResult->fetch_assoc();
    if ($rfidData['status'] === 'unavailable') {
        echo json_encode(['success' => false, 'message' => 'RFID tag is already assigned']);
        exit;
    }

    // Check if vehicle already has an RFID tag
    $checkQuery = "SELECT stickerID FROM vehicle WHERE plateNum = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("s", $plateNum);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Vehicle not found']);
        exit;
    }

    $vehicle = $checkResult->fetch_assoc();
    if (!empty($vehicle['stickerID'])) {
        echo json_encode(['success' => false, 'message' => 'Vehicle already has an RFID tag assigned']);
        exit;
    }

    // Start transaction
    $conn->begin_transaction();

    // Update vehicle with sticker ID
    $updateQuery = "UPDATE vehicle SET stickerID = ? WHERE plateNum = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("ss", $stickerID, $plateNum);

    if ($updateStmt->execute()) {
        // Update rfidtag status to unavailable
        $username = $_SESSION['username'] ?? 'admin';
        $updateRfidQuery = "UPDATE rfidtag SET status = 'unavailable', issuedBy = ? WHERE stickerID = ?";
        $updateRfidStmt = $conn->prepare($updateRfidQuery);
        $updateRfidStmt->bind_param("ss", $username, $stickerID);

        if ($updateRfidStmt->execute()) {
            $conn->commit();
            
            // Check if vehicle now has both RFID and car pass - if so, move applicant to vehicleowner
            try {
                $checkVehicleQuery = "SELECT OwnerID FROM vehicle WHERE plateNum = ? AND stickerID IS NOT NULL AND carpassid IS NOT NULL";
                $checkVehicleStmt = $conn->prepare($checkVehicleQuery);
                $checkVehicleStmt->bind_param("s", $plateNum);
                $checkVehicleStmt->execute();
                $vehicleResult = $checkVehicleStmt->get_result();
                
                if ($vehicleResult->num_rows > 0) {
                    $vehicleData = $vehicleResult->fetch_assoc();
                    $ownerID = $vehicleData['OwnerID'];
                    
                    // Check if this owner is already in vehicleowner table
                    $checkOwnerQuery = "SELECT OwnerID FROM vehicleowner WHERE OwnerID = ?";
                    $checkOwnerStmt = $conn->prepare($checkOwnerQuery);
                    $checkOwnerStmt->bind_param("s", $ownerID);
                    $checkOwnerStmt->execute();
                    $ownerResult = $checkOwnerStmt->get_result();
                    
                    // If not in vehicleowner, move the application data there
                    if ($ownerResult->num_rows === 0) {
                        $conn->begin_transaction();
                        
                        $getAppQuery = "SELECT fName, lName, mName, schoolID, role, employment_type, email, contact_num, college, course, year, section, academicYear, drivers_license, additional_driver_name, additional_driver_relationship 
                                       FROM applications WHERE OwnerID = ? ORDER BY applicationDate DESC LIMIT 1";
                        $getAppStmt = $conn->prepare($getAppQuery);
                        $getAppStmt->bind_param("s", $ownerID);
                        $getAppStmt->execute();
                        $appDataResult = $getAppStmt->get_result();
                        
                        if ($appDataResult->num_rows > 0) {
                            $appData = $appDataResult->fetch_assoc();
                            $approvalTime = date('Y-m-d H:i:s');
                            
                            $insertOwnerQuery = "INSERT INTO vehicleowner (OwnerID, fName, lName, mName, schoolID, role, employment_type, email, contact_num, college, course, year, section, academicYear, drivers_license, additional_driver_name, additional_driver_relationship, registrationStatus, approvalTimestamp) 
                                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', ?)";
                            $insertOwnerStmt = $conn->prepare($insertOwnerQuery);
                            $insertOwnerStmt->bind_param(
                                "ssssssssssssssssss",
                                $ownerID,
                                $appData['fName'],
                                $appData['lName'],
                                $appData['mName'],
                                $appData['schoolID'],
                                $appData['role'],
                                $appData['employment_type'],
                                $appData['email'],
                                $appData['contact_num'],
                                $appData['college'],
                                $appData['course'],
                                $appData['year'],
                                $appData['section'],
                                $appData['academicYear'],
                                $appData['drivers_license'],
                                $appData['additional_driver_name'],
                                $appData['additional_driver_relationship'],
                                $approvalTime
                            );
                            
                            if ($insertOwnerStmt->execute()) {
                                $updateAppStatusQuery = "UPDATE applications SET registrationStatus = 'approved' WHERE OwnerID = ?";
                                $updateAppStatusStmt = $conn->prepare($updateAppStatusQuery);
                                $updateAppStatusStmt->bind_param("s", $ownerID);
                                $updateAppStatusStmt->execute();
                            }
                            
                            $conn->commit();
                        }
                    }
                }
            } catch (Exception $e) {
                // Don't fail the RFID issuance if owner migration fails
                error_log('Failed to move applicant to vehicleowner: ' . $e->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'RFID tag issued successfully']);
        } else {
            // Rollback vehicle update if rfidtag update fails
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to update RFID tag status']);
        }
    } else {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to issue RFID tag: ' . $conn->error]);
    }
} catch (Exception $e) {
    if ($conn)
        $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} finally {
    $db->closeConnection();
}
?>