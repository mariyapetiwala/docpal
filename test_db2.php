<?php
$conn = new mysqli("localhost", "root", "");
if ($conn->connect_error) {
    echo "Error: " . $conn->connect_error;
} else {
    echo "Success";
}
