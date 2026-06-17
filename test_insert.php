<?php
require_once 'api/db.php';
try {
    $db->exec("INSERT INTO patients (name, email, phone, password) VALUES ('Test Patient', 'patient@test.com', '1234567890', 'pass')");
    $db->exec("INSERT INTO doctors (name, email, phone, password, specialization, status) VALUES ('Test Doctor', 'doc@test.com', '0987654321', 'pass', 'General', 'approved')");
    $db->exec("INSERT INTO doctors (name, email, phone, password, specialization, status) VALUES ('Pending Doctor', 'pend@test.com', '1111111111', 'pass', 'Dermatology', 'pending')");
    $db->exec("INSERT INTO appointments (patientId, doctorId, date, time, status) VALUES (1, 1, '2026-06-01', '10:00 AM', 'pending')");
    $db->exec("INSERT INTO consultation_messages (appointment_id, patient_id, doctor_id, sender, message) VALUES (1, 1, 1, 'patient', 'Hello doc')");
    echo "Data inserted successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
