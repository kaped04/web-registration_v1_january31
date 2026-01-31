<?php
require_once 'php/dbConnection.php';

$db = new Database();
$conn = $db->getConnection();

echo "Current parking status:\n";
$result = $conn->query("SELECT * FROM parkingstatus ORDER BY id ASC LIMIT 1");
$data = $result->fetch_assoc();
echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";

echo "Testing Python allocation query:\n";
$result = $conn->query("SELECT allocatedStudents, allocatedFaculty, allocatedStaff, allocatedGuests FROM parkingstatus WHERE id = 1");
$allocation_data = $result->fetch_assoc();
echo json_encode($allocation_data, JSON_PRETTY_PRINT) . "\n";

$db->closeConnection();
?>
