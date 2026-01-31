<?php
require_once 'php/dbConnection.php';

$db = new Database();
$conn = $db->getConnection();

echo "Current parking status:\n";
$result = $conn->query('SELECT * FROM parkingstatus');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']}, Total Capacity: {$row['totalCapacity']}, Allocated Students: {$row['allocatedStudents']}, Faculty: {$row['allocatedFaculty']}, Staff: {$row['allocatedStaff']}, Guests: {$row['allocatedGuests']}\n";
    }
} else {
    echo "No data found in parkingstatus table\n";
}

$db->closeConnection();
?>
