-- MSSQL Schema (Primary Keys and Foreign Keys Only)
CREATE DATABASE SportsBookingDB;
GO

USE SportsBookingDB;
GO

CREATE TABLE Users (
    user_id INT IDENTITY(1,1) PRIMARY KEY,
    username VARCHAR(50),
    email VARCHAR(120),
    password_hash VARCHAR(255),
    role VARCHAR(20),
    created_at DATETIME
);
GO

CREATE TABLE Venues (
    venue_id INT IDENTITY(1,1) PRIMARY KEY,
    venue_name VARCHAR(100),
    location VARCHAR(200),
    contact_number VARCHAR(30),
    created_at DATETIME
);
GO

CREATE TABLE UserProfiles (
    profile_id INT IDENTITY(1,1) PRIMARY KEY,
    user_id INT,
    first_name VARCHAR(60),
    last_name VARCHAR(60),
    phone VARCHAR(30),
    city VARCHAR(80),
    state_province VARCHAR(80),
    zip_code VARCHAR(20),
    preferred_venue_id INT,
    preferred_sport VARCHAR(40),
    skill_level VARCHAR(30),
    bio VARCHAR(500),
    avatar_path VARCHAR(255),
    updated_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (preferred_venue_id) REFERENCES Venues(venue_id)
);
GO

CREATE TABLE Courts (
    court_id INT IDENTITY(1,1) PRIMARY KEY,
    venue_id INT,
    court_name VARCHAR(80),
    sport_type VARCHAR(40),
    hourly_rate DECIMAL(10, 2),
    peak_rate DECIMAL(10, 2),
    status VARCHAR(20),
    created_at DATETIME,
    FOREIGN KEY (venue_id) REFERENCES Venues(venue_id)
);
GO

CREATE TABLE CourtSchedules (
    schedule_id INT IDENTITY(1,1) PRIMARY KEY,
    court_id INT,
    schedule_date DATE,
    start_time TIME,
    end_time TIME,
    status VARCHAR(20),
    reason VARCHAR(200),
    created_at DATETIME,
    FOREIGN KEY (court_id) REFERENCES Courts(court_id)
);
GO

CREATE TABLE CourtReservations (
    reservation_id INT IDENTITY(1,1) PRIMARY KEY,
    booking_ref VARCHAR(30),
    user_id INT,
    court_id INT,
    reservation_date DATE,
    start_time TIME,
    end_time TIME,
    duration_hours INT,
    total_amount DECIMAL(10, 2),
    status VARCHAR(20),
    created_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (court_id) REFERENCES Courts(court_id)
);
GO

CREATE TABLE OpenPlaySessions (
    session_id INT IDENTITY(1,1) PRIMARY KEY,
    court_id INT,
    title VARCHAR(120),
    session_type VARCHAR(30),
    session_date DATE,
    start_time TIME,
    end_time TIME,
    max_capacity INT,
    price_per_slot DECIMAL(10, 2),
    status VARCHAR(20),
    created_at DATETIME,
    FOREIGN KEY (court_id) REFERENCES Courts(court_id)
);
GO

CREATE TABLE OpenPlayParticipants (
    participant_id INT IDENTITY(1,1) PRIMARY KEY,
    booking_ref VARCHAR(30),
    session_id INT,
    user_id INT,
    slots_reserved INT,
    guest_names VARCHAR(255),
    skill_preference VARCHAR(30),
    total_amount DECIMAL(10, 2),
    status VARCHAR(20),
    joined_at DATETIME,
    FOREIGN KEY (session_id) REFERENCES OpenPlaySessions(session_id),
    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);
GO

CREATE TABLE Payments (
    payment_id INT IDENTITY(1,1) PRIMARY KEY,
    receipt_no VARCHAR(35),
    user_id INT,
    booking_type VARCHAR(25),
    reference_id INT,
    amount DECIMAL(10, 2),
    payment_method VARCHAR(50),
    payment_status VARCHAR(20),
    paid_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);
GO

INSERT INTO Venues (venue_name, location, contact_number, created_at) VALUES
    ('Cavite Indang', 'Indang, Cavite', '0917-555-0101', GETDATE()),
    ('Cavite Imus', 'Imus, Cavite', '0917-555-0102', GETDATE()),
    ('Cavite Dasma', 'Dasmariñas, Cavite', '0917-555-0103', GETDATE()),
    ('Manila', 'Manila, Metro Manila', '0917-555-0104', GETDATE()),
    ('Quezon Lucena', 'Lucena City, Quezon', '0917-555-0105', GETDATE());
GO

INSERT INTO Courts (venue_id, court_name, sport_type, hourly_rate, peak_rate, status, created_at) VALUES
    (1, 'Court 01', 'Pickleball', 300.00, 380.00, 'Available', GETDATE()),
    (1, 'Court 02', 'Pickleball', 300.00, 380.00, 'Available', GETDATE()),
    (2, 'Court 01', 'Pickleball', 350.00, 430.00, 'Available', GETDATE()),
    (2, 'Court 02', 'Pickleball', 350.00, 430.00, 'Available', GETDATE()),
    (3, 'Court 01', 'Pickleball', 350.00, 430.00, 'Available', GETDATE()),
    (3, 'Court 02', 'Pickleball', 350.00, 430.00, 'Available', GETDATE()),
    (4, 'Court 01', 'Pickleball', 450.00, 550.00, 'Available', GETDATE()),
    (4, 'Court 02', 'Pickleball', 450.00, 550.00, 'Available', GETDATE()),
    (5, 'Court 01', 'Pickleball', 300.00, 380.00, 'Available', GETDATE()),
    (5, 'Court 02', 'Pickleball', 300.00, 380.00, 'Available', GETDATE());
GO
