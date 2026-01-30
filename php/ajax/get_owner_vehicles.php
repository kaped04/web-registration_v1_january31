<?php
header('Content-Type: application/json');
require_once '../dbConnection.php';

$db = new Database();
$conn = $db->getConnection();

if (isset($_GET['owner'])) {
    $ownerName = $_GET['owner'];
    // Split owner name into first and last (assume format: First Last)
    $parts = explode(' ', $ownerName, 2);
    $fName = $parts[0] ?? '';
    $lName = $parts[1] ?? '';
    $query = "SELECT v.*, vo.fName, vo.lName, vo.email, r.issuedBy AS rfidIssuedBy, r.status AS rfidStatus 
              FROM vehicle v 
              LEFT JOIN vehicleowner vo ON v.OwnerID = vo.OwnerID 
              LEFT JOIN rfidtag r ON v.stickerID = r.stickerID
              WHERE vo.fName = ? AND vo.lName = ?
                AND v.stickerID IS NOT NULL AND v.stickerID != ''
                AND v.carpassid IS NOT NULL AND v.carpassid != ''";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $fName, $lName);
    $stmt->execute();
    $result = $stmt->get_result();
    $vehicles = [];
    while ($row = $result->fetch_assoc()) {
        $vehicles[] = $row;
    }
    if (count($vehicles) > 0) {
        echo json_encode(['success' => true, 'vehicles' => $vehicles]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No vehicles found for this owner']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Owner required']);
}

$db->closeConnection();
?>