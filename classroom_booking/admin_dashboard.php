<?php
require_once 'config/database.php'; // Make sure this path is correct

// Check if user is logged in and is an admin
// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['full_name'];

$success_message = '';
$error_message = '';

// Handle booking approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_booking'])) {
        $booking_id = $_POST['booking_id'];
        
        // --- DATABASE LOGIC FOR APPROVAL (using mysqli) ---

        // 1. First, get the details of the booking being approved.
        $booking_sql = "SELECT * FROM bookings WHERE id = ?";
        $booking_stmt = mysqli_prepare($conn, $booking_sql);
        mysqli_stmt_bind_param($booking_stmt, 'i', $booking_id);
        mysqli_stmt_execute($booking_stmt);
        $booking_result = mysqli_stmt_get_result($booking_stmt);
        $booking = mysqli_fetch_assoc($booking_result);
        
        if ($booking) {
            // 2. Before approving, double-check for any other approved bookings at the same time.
            $conflict_sql = "
                SELECT COUNT(*) as count FROM bookings 
                WHERE room_id = ? AND booking_date = ? AND id != ?
                AND status = 'Approved'
                AND (
                    (start_time <= ? AND end_time > ?) OR
                    (start_time < ? AND end_time >= ?) OR
                    (start_time >= ? AND end_time <= ?)
                )
            ";
            $conflict_stmt = mysqli_prepare($conn, $conflict_sql);
            mysqli_stmt_bind_param($conflict_stmt, 'isissssss', 
                $booking['room_id'], $booking['booking_date'], $booking_id,
                $booking['start_time'], $booking['start_time'],
                $booking['end_time'], $booking['end_time'],
                $booking['start_time'], $booking['end_time']
            );
            mysqli_stmt_execute($conflict_stmt);
            $conflict_result = mysqli_stmt_get_result($conflict_stmt);
            $conflict = mysqli_fetch_assoc($conflict_result);
            
            // 3. If there are no conflicts, approve the booking.
            if ($conflict['count'] > 0) {
                $error_message = "Cannot approve: Another booking has been approved for this time slot.";
            } else {
                $approve_sql = "UPDATE bookings SET status = 'Approved' WHERE id = ?";
                $stmt = mysqli_prepare($conn, $approve_sql);
                mysqli_stmt_bind_param($stmt, 'i', $booking_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Booking approved successfully.";
                } else {
                    $error_message = "Error approving booking: " . mysqli_error($conn);
                }
            }
        } else {
            $error_message = "Booking not found.";
        }

    } elseif (isset($_POST['reject_booking'])) {
        $booking_id = $_POST['booking_id'];
        
        // --- DATABASE LOGIC FOR REJECTION (using mysqli) ---
        $reject_sql = "UPDATE bookings SET status = 'Rejected' WHERE id = ?";
        $stmt = mysqli_prepare($conn, $reject_sql);
        mysqli_stmt_bind_param($stmt, 'i', $booking_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success_message = "Booking rejected successfully.";
        } else {
            $error_message = "Error rejecting booking: " . mysqli_error($conn);
        }
    }
}

// --- DATA FETCHING FOR THE DASHBOARD (using mysqli) ---

// Get pending bookings
$pending_sql = "
    SELECT b.*, u.full_name as user_name, r.room_name, r.room_type 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.status = 'Pending Approval' 
    ORDER BY b.booked_at ASC
";
$pending_result = mysqli_query($conn, $pending_sql);
$pending_bookings = mysqli_fetch_all($pending_result, MYSQLI_ASSOC);

// Get all bookings, sorted by the most recently created
$all_bookings_sql = "
    SELECT b.*, u.full_name as user_name, r.room_name, r.room_type 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN rooms r ON b.room_id = r.id 
    ORDER BY b.booked_at DESC
";
$all_bookings_result = mysqli_query($conn, $all_bookings_sql);
$all_bookings = mysqli_fetch_all($all_bookings_result, MYSQLI_ASSOC);

// Get statistics
$stats_sql = "
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'Pending Approval' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count
    FROM bookings
";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);

// Get active rooms count
$rooms_count_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM rooms WHERE is_active = 1");
$rooms_count = mysqli_fetch_assoc($rooms_count_result)['count'];


 if (isset($_REQUEST['delete']) == 'delete') {
                $id = $_REQUEST['id'];
                $sql = "DELETE FROM users WHERE id='$id' limit 1";
                if (mysqli_query($conn, $sql)) {
                    header("location:admin_dashboard.php");
                } else {
                    $_SESSION['error'] = "Some error occured! please try again.";
                    header("location:users.php");
                }
            }
?>
<!DOCTYPE html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <html lang="en"></html>
    <title>Admin Dashboard - Classroom Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background-color: #2D353C;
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
        .stats-card {
            background: linear-gradient(135deg, #e088b2 0%, #c24984 100%);
            color: white;
            border-radius: 20px;
        }
        .card-body{
            padding: 20px;
        }
        .status-badge {
            font-size: 0.8em;
            padding: 0.4em 0.8em;
        }
        .status-pending-approval { background-color: #ffc107; color: #000; }
        .status-approved { background-color: #28a745; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
        .status-cancelled { background-color: #6c757d; color: #fff; }
        .bg-peach{
            background-color: #fcecec;
        }
        .card-header{
            background-color: #ffe8e8;
        }
        .peach-btn{
            color: #c24984;
        }
        .peach-btn:hover{
            background-color: #c24984;
            border-radius: 10px;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 text-white">
                        <i class="fas fa-user-shield fa-3x mb-2"></i>
                        <h5><?php echo htmlspecialchars($admin_name); ?></h5>
                        <small>Admin Dashboard</small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#overview" onclick="showSection('overview')">
                                <i class="fas fa-tachometer-alt me-2"></i>Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#pending-bookings" onclick="showSection('pending-bookings')">
                                <i class="fas fa-clock me-2"></i>Pending Bookings
                                <?php if($stats['pending_count']>0): ?>
                                    <span class="badge bg-warning text-dark ms-2"><?php echo $stats['pending_count']; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#all-bookings" onclick="showSection('all-bookings')">
                                <i class="fas fa-list me-2"></i>All Bookings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#manage_users" onclick="showSection('manage_users')">
                                <i class="fa fa-user me-2"></i>Manage Users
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
                    <h1 class="h2">Admin Dashboard</h1>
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

                <!-- Overview Section -->
                <div id="overview" class="section">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stats-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                    <h3><?php echo $stats['total_bookings'] ?? 0; ?></h3>
                                    <p class="mb-0">Total Bookings</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stats-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <h3><?php echo $stats['pending_count'] ?? 0; ?></h3>
                                    <p class="mb-0">Pending</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stats-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <h3><?php echo $stats['approved_count'] ?? 0; ?></h3>
                                    <p class="mb-0">Approved</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stats-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-door-open fa-2x mb-2"></i>
                                    <h3><?php echo $rooms_count ?? 0; ?></h3>
                                    <p class="mb-0">Active Rooms</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Quick Actions</h5>
                                </div>
                                <div class="card-body bg-peach">
                                    <div class="d-grid gap-2">
                                        <button class="btn peach-btn" onclick="showSection('pending-bookings')">
                                            <i class="fas fa-clock me-2"></i>Review Pending Bookings
                                            <?php if ($stats['pending_count'] > 0): ?>
                                                <span class="badge bg-dark ms-2"><?php echo $stats['pending_count']; ?></span>
                                            <?php endif; ?>
                                        </button>
                                        <button class="btn peach-btn" onclick="showSection('all-bookings')">
                                            <i class="fas fa-list me-2"></i>View All Bookings
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Recent Activity</h5>
                                </div>
                                <div class="bg-peach card-body">
                                    <?php if (empty($all_bookings)): ?>
                                        <p class="text-muted">No recent bookings</p>
                                    <?php else: ?>
                                        <?php foreach (array_slice($all_bookings, 0, 5) as $booking): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['user_name']); ?></small><br>
                                                    <strong><?php echo htmlspecialchars($booking['room_name']); ?></strong>
                                                </div>
                                                <span class="badge status-badge status-<?php echo strtolower(str_replace(' ', '-', $booking['status'])); ?>">
                                                    <?php echo htmlspecialchars($booking['status']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Bookings Section -->
                <div id="pending-bookings" class="section" style="display: none;">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-clock me-2"></i>Pending Bookings 
                                <span class="badge bg-warning text-dark ms-2"><?php echo count($pending_bookings); ?></span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($pending_bookings)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h5>All caught up!</h5>
                                    <p class="text-muted">No pending bookings to review.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>User</th>
                                                <th>Room</th>
                                                <th>Event</th>
                                                <th>Date & Time</th>
                                                <th>Requested</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pending_bookings as $booking): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['room_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($booking['room_type']); ?></small>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['event_name']); ?></strong>
                                                        <?php if ($booking['description']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($booking['description'], 0, 50)); ?>...</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></strong><br>
                                                        <small><?php echo date('g:i A', strtotime($booking['start_time'])); ?> - <?php echo date('g:i A', strtotime($booking['end_time'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted"><?php echo date('M d, g:i A', strtotime($booking['booked_at'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                            <button type="submit" name="approve_booking" class="btn btn-sm btn-success me-1"
                                                                    onclick="return confirm('Approve this booking?')">
                                                                <i class="fas fa-check"></i> Approve
                                                            </button>
                                                            <button type="submit" name="reject_booking" class="btn btn-sm btn-danger"
                                                                    onclick="return confirm('Reject this booking?')">
                                                                <i class="fas fa-times"></i> Reject
                                                            </button>
                                                        </form>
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

                <!-- All Bookings Section -->
                <div id="all-bookings" class="section" style="display: none;">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Bookings</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($all_bookings)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <h5>No bookings yet</h5>
                                    <p class="text-muted">Bookings will appear here once users start making requests.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>User</th>
                                                <th>Room</th>
                                                <th>Event</th>
                                                <th>Date & Time</th>
                                                <th>Status</th>
                                                <th>Requested</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($all_bookings as $booking): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['room_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($booking['room_type']); ?></small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                                    <td>
                                                        <strong><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></strong><br>
                                                        <small><?php echo date('g:i A', strtotime($booking['start_time'])); ?> - <?php echo date('g:i A', strtotime($booking['end_time'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge status-badge status-<?php echo strtolower(str_replace(' ', '-', $booking['status'])); ?>">
                                                            <?php echo htmlspecialchars($booking['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted"><?php echo date('M d, g:i A', strtotime($booking['booked_at'])); ?></small>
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
                <!-- Manage Users section -->
                <div id="manage_users" class="section" style="display: none;">
                   <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5 class="mb-0">All System Users</h5>
                        <form action="register.php" method="get">
                        <button type="submit" class="btn btn-info"><i class="fa fa-users"></i>ADD USERS</buttton>
                    </form>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Role</th>
                                        <th>E-Mail</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sql = "SELECT * FROM users order by id";
                                    $result = mysqli_query($conn, $sql);
                                    if (mysqli_num_rows($result) > 0) {

                                    $i = 1;
                                    while ($row = mysqli_fetch_assoc($result)) {
                                    ?>
                                    <tr>
                                        <td>
                                            <?php echo $row['id']; ?>
                                        </td>
                                        <td>
                                            <?php echo $row['username']; ?>
                                        </td>
                                        <td>
                                            <?php echo $row['full_name']; ?>
                                        </td>
                                        <td>
                                            <?php echo $row['role']; ?>
                                        </td>
                                        <td>
                                            <?php echo $row['email']; ?>
                                        </td>

                                        <td class="d-flex">
                                            <form>
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button class="btn btn-danger" type="submit" name="delete">
                                                    <i class="fa fa-trash text-white"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php $i++;
                                    }
                                }
                                ?>

                        </div>
                    </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
            document.querySelector(`a[href="#${sectionId}"]`).classList.add('active');
        }
    </script>
</body>
</html>