<?php
require_once 'config/database.php';

// Ensure user is logged in to prevent unauthorized access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['error' => 'Authentication required.']);
    exit();
}

header('Content-Type: application/json');

// Get parameters from the AJAX request
$booking_date = $_GET['booking_date'] ?? '';
$start_time = $_GET['start_time'] ?? '';
$end_time = $_GET['end_time'] ?? '';

// If any of the required parameters are missing, return an empty list.
if (empty($booking_date) || empty($start_time) || empty($end_time)) {
    echo json_encode([]);
    exit();
}

// Also check for a valid time range.
if ($start_time >= $end_time) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'End time must be after start time.']);
    exit();
}

// SQL to find rooms that are NOT booked during the selected time.
// A conflict exists if an existing booking's time range overlaps with the new time range.
// The condition for overlap is: (existing_start_time < new_end_time) AND (existing_end_time > new_start_time)
$sql = "
    SELECT r.id, r.room_name, r.room_type, r.capacity 
    FROM rooms r
    WHERE r.is_active = 1 AND r.id NOT IN (
        SELECT b.room_id 
        FROM bookings b
        WHERE b.booking_date = ? 
        AND b.status IN ('Pending Approval', 'Approved')
        AND b.start_time < ? 
        AND b.end_time > ?
    )
    ORDER BY r.room_type, r.room_name
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'sss', $booking_date, $end_time, $start_time);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$available_rooms = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Return the list of available rooms as a JSON string
echo json_encode($available_rooms);