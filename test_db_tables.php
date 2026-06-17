<?php
$conn = new mysqli("localhost", "root", "", "docpal");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$result = $conn->query("SHOW TABLES");
if ($result) {
    echo "TABLES:\n";
    while ($row = $result->fetch_row()) {
        $table = $row[0];
        echo "- " . $table . "\n";
        
        $desc = $conn->query("DESCRIBE " . $table);
        if ($desc) {
            while ($col = $desc->fetch_assoc()) {
                echo "  " . $col['Field'] . " (" . $col['Type'] . ")\n";
            }
        }
    }
} else {
    echo "Error: " . $conn->error;
}
?>
