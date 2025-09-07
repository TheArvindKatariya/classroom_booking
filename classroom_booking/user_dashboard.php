<?php
require_once 'config/database.php';

// Check if user is logged in and is a regular user
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$full_name = $_SESSION['full_name'];

$success_message = '';
$error_message = '';

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_room'])) {
    $room_id = $_POST['room_id'];
    $event_name = trim($_POST['event_name']);
    $description = trim($_POST['description']);
    $booking_date = $_POST['booking_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    
    // Validation
    if (empty($room_id) || empty($event_name) || empty($booking_date) || empty($start_time) || empty($end_time)) {
        $error_message = "Please fill in all required fields.";
    } elseif ($start_time >= $end_time) {
        $error_message = "End time must be after start time.";
    } elseif ($booking_date < date('Y-m-d')) {
        $error_message = "Booking date cannot be in the past.";
    } else {
        // --- DATABASE LOGIC STARTS HERE ---

        // 1. PREPARE the SQL query to check for booking conflicts.
        // Using '?' as placeholders is a security measure to prevent SQL injection.
        $conflict_sql = "
            SELECT COUNT(*) as count FROM bookings 
            WHERE room_id = ? AND booking_date = ? 
            AND status IN ('Pending Approval', 'Approved')
            AND (
                (start_time <= ? AND end_time > ?) OR
                (start_time < ? AND end_time >= ?) OR
                (start_time >= ? AND end_time <= ?)
            )
        ";
        $conflict_stmt = mysqli_prepare($conn, $conflict_sql);
        
        // 2. BIND the user-provided values to the placeholders.
        // 'isssssss' tells mysqli the type of each variable: i=integer, s=string.
        // This is a crucial security step.
        mysqli_stmt_bind_param($conflict_stmt, 'isssssss', $room_id, $booking_date, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time);
        
        // 3. EXECUTE the prepared statement.
        mysqli_stmt_execute($conflict_stmt);
        
        // 4. GET THE RESULT from the executed statement.
        $conflict_result = mysqli_stmt_get_result($conflict_stmt);
        $conflict = mysqli_fetch_assoc($conflict_result);

        // 5. Check if the 'count' is greater than 0. If so, there's a conflict.
        if ($conflict && $conflict['count'] > 0) {
            $error_message = "This room is already booked for the selected time slot.";
        } else {
            // we can insert the new booking.
            
            // 1. PREPARE the INSERT statement.
            $insert_sql = "
                INSERT INTO bookings (user_id, room_id, event_name, description, booking_date, start_time, end_time) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = mysqli_prepare($conn, $insert_sql);
            
            // 2. BIND the parameters for the new booking.
            // 'iisssss' corresponds to the data types: integer, integer, string, string, string, string, string.
            mysqli_stmt_bind_param($stmt, 'iisssss', $user_id, $room_id, $event_name, $description, $booking_date, $start_time, $end_time);

            // 3. EXECUTE the insert statement and check if it was successful.
            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Booking request submitted successfully! Waiting for admin approval.";
            } else {
                // If the insert fails, show an error.
                $error_message = "Database error. Please try again. " . mysqli_error($conn);
            }
        }
    }
}

// Handle booking cancellation
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $booking_id = $_GET['cancel'];
    $cancel_sql = "UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status = 'Pending Approval'";
    $stmt = mysqli_prepare($conn, $cancel_sql);
    mysqli_stmt_bind_param($stmt, 'ii', $booking_id, $user_id);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $success_message = "Booking cancelled successfully.";
    } else {
        $error_message = "Unable to cancel booking. It may have already been processed or does not exist.";
    }
}

// Get rooms for dropdown
// Get user's bookings
$bookings_sql = "
    SELECT b.*, r.room_name, r.room_type 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.user_id = ? 
    ORDER BY b.booked_at DESC
";
$bookings_stmt = mysqli_prepare($conn, $bookings_sql);
mysqli_stmt_bind_param($bookings_stmt, 'i', $user_id);
mysqli_stmt_execute($bookings_stmt);
$bookings_result = mysqli_stmt_get_result($bookings_stmt);
$user_bookings = mysqli_fetch_all($bookings_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Classroom Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background:#2D353C;
            min-height: 100vh;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            color: white !important;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
        }
        .card {
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        .card-header{
            background-color: #ffe8e8;
        }
        .status-badge {
            font-size: 0.8em;
            padding: 0.4em 0.8em;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-approved { background-color: #28a745; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
        .status-cancelled { background-color: #6c757d; color: #fff; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 text-white">
                        <i class="fas fa-user-circle fa-3x mb-2"></i>
                        <h5><?php echo htmlspecialchars($full_name); ?></h5>
                        <small>User Dashboard</small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#book-room" onclick="showSection('book-room')">
                                <i class="fas fa-calendar-plus me-2"></i>Book a Room
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#my-bookings" onclick="showSection('my-bookings')">
                                <i class="fas fa-list me-2"></i>My Bookings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Welcome, <?php echo htmlspecialchars($full_name); ?>!</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="badge bg-primary">User</span>
                        </div>
                    </div>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Book a Room Section -->
                <div id="book-room" class="section">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Book a Room</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="booking_date" class="form-label">Date *</label>
                                        <input type="date" class="form-control" id="booking_date" name="booking_date" 
                                               min="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="start_time" class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" id="start_time" name="start_time" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="end_time" class="form-label">End Time *</label>
                                        <input type="time" class="form-control" id="end_time" name="end_time" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="room_type" class="form-label">Room Type</label>
                                        <select class="form-select" id="room_type" onchange="filterRooms()">
                                            <option value="">All Types</option>
                                            <option value="Auditorium">Auditorium</option>
                                            <option value="Seminar Hall">Seminar Hall</option>
                                            <option value="Lab">Lab</option>
                                            <option value="Classroom">Classroom</option>                                           
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="room_id" class="form-label">Select Room *</label>
                                        <select class="form-select" id="room_id" name="room_id" required>
                                            <!-- This will be populated by JavaScript -->
                                            <option value="">Select date and time first</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="event_name" class="form-label">Event/Activity Name *</label>
                                    <input type="text" class="form-control" id="event_name" name="event_name" 
                                           placeholder="e.g., Computer Science Seminar" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                              placeholder="Provide additional details about your event..."></textarea>
                                </div>
                                
                                <button type="submit" name="book_room" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Booking Request
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- My Bookings Section -->
                <div id="my-bookings" class="section" style="display: none;">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>My Bookings</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($user_bookings)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <h5>No bookings yet</h5>
                                    <p class="text-muted">Start by booking your first room!</p>
                                    <button class="btn btn-primary" onclick="showSection('book-room')">
                                        <i class="fas fa-plus me-2"></i>Book a Room
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Room</th>
                                                <th>Event</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($user_bookings as $booking): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['room_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($booking['room_type']); ?></small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                                    <td>
                                                        <?php echo date('g:i A', strtotime($booking['start_time'])); ?> - 
                                                        <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge status-badge status-<?php echo strtolower(str_replace(' ', '-', $booking['status'])); ?>">
                                                            <?php echo htmlspecialchars($booking['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($booking['status'] === 'Pending Approval'): ?>
                                                            <a href="?cancel=<?php echo $booking['id']; ?>" 
                                                               class="btn btn-sm btn-outline-danger"
                                                               onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                                <i class="fas fa-times"></i> Cancel
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.section').forEach(section => {
                section.style.display = 'none';
            });
            
            // Show selected section
            document.getElementById(sectionId).style.display = 'block';
            
            // Update active nav link
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector(`[href="#${sectionId}"]`).classList.add('active');
        }

        // This function now just filters the already-loaded available rooms by type
        function filterRooms() {
            const roomType = document.getElementById('room_type').value;
            const roomSelect = document.getElementById('room_id');
            const options = roomSelect.querySelectorAll('option');
            
            // Loop through the options in the dropdown
            options.forEach(option => {
                // Always show the placeholder option (like "Choose a room...")
                if (option.value === '') {
                    option.style.display = 'block';
                // Show the option if 'All Types' is selected OR if the option's type matches the selected type
                } else if (roomType === '' || option.dataset.type === roomType) {
                    option.style.display = 'block';
                } else {
                    // Otherwise, hide it
                    option.style.display = 'none';
                }
            });
            
            // If the currently selected room is now hidden, reset the dropdown to the placeholder
            if (roomSelect.value && roomSelect.querySelector(`option[value="${roomSelect.value}"]`).style.display === 'none') {
                roomSelect.value = '';
            }
        }

        // This is the new function to fetch available rooms from the server
        function fetchAvailableRooms() {
            const date = $('#booking_date').val();
            const startTime = $('#start_time').val();
            const endTime = $('#end_time').val();
            const roomSelect = $('#room_id');

            // Only proceed if all three fields have values
            if (!date || !startTime || !endTime) {
                roomSelect.html('<option value="">Select date and time first</option>');
                return;
            }

            // Basic validation
            if (startTime >= endTime) {
                roomSelect.html('<option value="">End time must be after start time</option>');
                return;
            }

            // Show a loading message while we fetch data
            roomSelect.html('<option value="">Checking availability...</option>').prop('disabled', true);

            // The AJAX call to our new PHP file
            $.ajax({
                url: 'ajax_get_available_rooms.php',
                type: 'GET',
                data: {
                    booking_date: date,
                    start_time: startTime,
                    end_time: endTime
                },
                dataType: 'json',
                success: function(rooms) {
                    roomSelect.html('<option value="">Choose a room</option>').prop('disabled', false);
                    if (rooms.length > 0) {
                        rooms.forEach(function(room) {
                            const optionText = `${room.room_name} (${room.room_type}) - Capacity: ${room.capacity}`;
                            roomSelect.append(`<option value="${room.id}" data-type="${room.room_type}">${optionText}</option>`);
                        });
                    } else {
                        roomSelect.html('<option value="">No rooms available for this slot</option>');
                    }
                    // After loading, apply the type filter immediately
                    filterRooms();
                },
                error: function() {
                    roomSelect.html('<option value="">Error loading rooms</option>').prop('disabled', false);
                }
            });
        }

        $(document).ready(function() {
            // Attach the fetchAvailableRooms function to the change event of date and time inputs
            $('#booking_date, #start_time, #end_time').on('change', fetchAvailableRooms);

            // Original form validation
            $('#book-room form').on('submit', function(e) {
                const startTime = $('#start_time').val();
                const endTime = $('#end_time').val();
                
                if (startTime && endTime && startTime >= endTime) {
                    e.preventDefault();
                    alert('End time must be after start time.');
                    return false;
                }
            });
        });

    </script>
</body>
</html>
