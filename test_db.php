<?php
$conn = new mysqli("localhost", "root", "", "docpal");
if ($conn->connect_error) {
    echo "Error";
} else {
    echo "Success";
}
