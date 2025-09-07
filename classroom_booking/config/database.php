<?php
// Start session
// This must be called before any output is sent to the browser.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
$host = 'localhost';
$dbname = 'classroom_booking';
$username = 'root';
$password = '';

//mysqli method :- (exception-handeling)
try{
    $conn = mysqli_connect($host, $username, $password, $dbname);
}
catch(mysqli_sql_exception $e){
    // Using die() is better than echo here because it stops execution
    // and can provide a clear error without interfering with headers that need to be sent.
    die("Could not connect to the database: " . $e->getMessage());
}
?>
