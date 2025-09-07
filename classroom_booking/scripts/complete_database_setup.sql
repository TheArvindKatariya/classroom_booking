-- Create database
CREATE DATABASE IF NOT EXISTS classroom_booking;
USE classroom_booking;


DROP TABLE IF EXISTS `users`;
-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


DROP TABLE IF EXISTS `rooms`;
-- Rooms table
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(100) NOT NULL,
    room_type ENUM('Auditorium', 'Seminar Hall', 'Lab', 'Classroom') NOT NULL,
    capacity INT DEFAULT 0,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


DROP TABLE IF EXISTS `bookings`;
-- Bookings table
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    event_name VARCHAR(200) NOT NULL,
    description TEXT,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('Pending Approval', 'Approved', 'Rejected', 'Cancelled') DEFAULT 'Pending Approval',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, email, role, full_name) VALUES 
('admin', 'admin123', 'admin@college.edu', 'admin', 'System Administrator');

-- Insert sample user (password: user123)
INSERT INTO users (username, password, email, role, full_name) VALUES 
('user','user123', 'sydneysweeny@college.edu', 'user', 'sydney sweeney');

-- Insert sample rooms
INSERT INTO rooms (room_name, room_type, capacity, description) VALUES 
('Main Auditorium', 'Auditorium', 500, 'Large auditorium with stage and sound system'),
('Auditorium 2', 'Auditorium', 300, 'Secondary auditorium for medium events'),
('Seminar Hall A', 'Seminar Hall', 100, 'Modern seminar hall with projector'),
('Seminar Hall B', 'Seminar Hall', 80, 'Seminar hall with whiteboard and AC'),
('Computer Lab 1', 'Lab', 40, 'Computer lab with 40 workstations'),
('Physics Lab', 'Lab', 30, 'Physics laboratory with equipment'),
('Classroom 101', 'Classroom', 60, 'Standard classroom with projector'),
('Classroom 102', 'Classroom', 50, 'Classroom with smart board'),
('Classroom 201', 'Classroom', 45, 'Second floor classroom'),
('Conference Room', 'Seminar Hall', 25, 'Small conference room for meetings');
