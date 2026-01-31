<?php
/**
 * Migration Script: Move Fully Registered Applicants to Vehicle Owner
 * This script identifies applicants who have both RFID tag (stickerID) and vehicle pass (carpassid)
 * and moves their data from the applications table to the vehicleowner table to maintain consistency.
 * 
 * Run this once to migrate existing fully registered applicants.
 */

session_start();

// Check authorization - only admin can run this
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'SSEDMMO Admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Only admin can run this migration.']);
    exit;
}

require_once 'dbConnection.php';

$db = new Database();
$conn = $db->getConnection();

try {
    $conn->begin_transaction();
    
    // Find all applications where the applicant has both RFID and vehicle pass
    $query = "
    SELECT DISTINCT a.OwnerID, a.fName, a.lName, a.mName, a.schoolID, a.role, a.employment_type,
           a.email, a.contact_num, a.college, a.course, a.year, a.section, a.academicYear,
           a.drivers_license, a.additional_driver_name, a.additional_driver_relationship
    FROM applications a
    INNER JOIN vehicle v ON a.plateNum = v.plateNum
    WHERE a.OwnerID IS NOT NULL
      AND v.stickerID IS NOT NULL AND v.stickerID != ''
      AND v.carpassid IS NOT NULL AND v.carpassid != ''
      AND NOT EXISTS (
        SELECT 1 FROM vehicleowner vo WHERE vo.OwnerID = a.OwnerID
      )
    GROUP BY a.OwnerID
    ";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception('Database query error: ' . $conn->error);
    }
    
    $migratedCount = 0;
    $failedCount = 0;
    $errors = [];
    
    while ($applicant = $result->fetch_assoc()) {
        try {
            $ownerID = $applicant['OwnerID'];
            $approvalTime = date('Y-m-d H:i:s');
            
            // Insert into vehicleowner
            $insertQuery = "INSERT INTO vehicleowner 
                           (OwnerID, fName, lName, mName, schoolID, role, employment_type, email, 
                            contact_num, college, course, year, section, academicYear, drivers_license, 
                            additional_driver_name, additional_driver_relationship, registrationStatus, approvalTimestamp)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', ?)";
            
            $stmt = $conn->prepare($insertQuery);
            
            if (!$stmt) {
                throw new Exception('Prepare statement error: ' . $conn->error);
            }
            
            $stmt->bind_param(
                "ssssssssssssssssss",
                $ownerID,
                $applicant['fName'],
                $applicant['lName'],
                $applicant['mName'],
                $applicant['schoolID'],
                $applicant['role'],
                $applicant['employment_type'],
                $applicant['email'],
                $applicant['contact_num'],
                $applicant['college'],
                $applicant['course'],
                $applicant['year'],
                $applicant['section'],
                $applicant['academicYear'],
                $applicant['drivers_license'],
                $applicant['additional_driver_name'],
                $applicant['additional_driver_relationship'],
                $approvalTime
            );
            
            if ($stmt->execute()) {
                // Update all applications for this owner to mark them as processed
                $updateQuery = "UPDATE applications SET registrationStatus = 'approved' WHERE OwnerID = ? AND registrationStatus != 'rejected'";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bind_param("s", $ownerID);
                
                if (!$updateStmt->execute()) {
                    throw new Exception('Failed to update application status: ' . $updateStmt->error);
                }
                
                $migratedCount++;
            } else {
                throw new Exception('Failed to insert into vehicleowner: ' . $stmt->error);
            }
            
            $stmt->close();
            
        } catch (Exception $e) {
            $failedCount++;
            $errors[] = "Owner $ownerID: " . $e->getMessage();
        }
    }
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Migration completed successfully",
        'migrated_count' => $migratedCount,
        'failed_count' => $failedCount,
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Migration failed: ' . $e->getMessage()
    ]);
} finally {
    $db->closeConnection();
}
?>
