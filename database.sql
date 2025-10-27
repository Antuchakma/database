-- Create Database
CREATE DATABASE IF NOT EXISTS bhalobasha;
USE bhalobasha;

-- Users Table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    user_type ENUM('student', 'owner', 'admin') NOT NULL,
    phone VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    profile_picture VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE
);

-- Apartments Table
CREATE TABLE apartments (
    apartment_id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    rent DECIMAL(10,2) NOT NULL,
    location VARCHAR(200) NOT NULL,
    bedrooms INT NOT NULL,
    bathrooms INT NOT NULL,
    available_from DATE,
    status ENUM('available', 'booked', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Apartment Images Table
CREATE TABLE apartment_images (
    image_id INT PRIMARY KEY AUTO_INCREMENT,
    apartment_id INT,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (apartment_id) REFERENCES apartments(apartment_id) ON DELETE CASCADE
);

-- Roommate Profiles Table
CREATE TABLE roommate_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    gender ENUM('male', 'female', 'other') NOT NULL,
    budget_min DECIMAL(10,2),
    budget_max DECIMAL(10,2),
    preferred_location VARCHAR(200),
    lifestyle_preferences TEXT,
    study_habits TEXT,
    smoking_preference ENUM('yes', 'no', 'outside_only'),
    pet_preference ENUM('yes', 'no', 'negotiable'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Bookings Table
CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    apartment_id INT,
    user_id INT,
    booking_date DATE NOT NULL,
    move_in_date DATE NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (apartment_id) REFERENCES apartments(apartment_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Messages Table
CREATE TABLE messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT,
    receiver_id INT,
    message_text TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_read BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Favorites Table
CREATE TABLE favorites (
    favorite_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    apartment_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (user_id, apartment_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (apartment_id) REFERENCES apartments(apartment_id) ON DELETE CASCADE
);

-- Reviews Table
CREATE TABLE reviews (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    apartment_id INT,
    user_id INT,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (apartment_id) REFERENCES apartments(apartment_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Trigger for Apartment Status Update
DELIMITER //
CREATE TRIGGER update_apartment_status
AFTER UPDATE ON bookings
FOR EACH ROW
BEGIN
    IF NEW.status = 'confirmed' THEN
        UPDATE apartments SET status = 'booked'
        WHERE apartment_id = NEW.apartment_id;
    ELSEIF NEW.status = 'cancelled' AND OLD.status = 'confirmed' THEN
        UPDATE apartments SET status = 'available'
        WHERE apartment_id = NEW.apartment_id;
    END IF;
END//
DELIMITER ;

-- Stored Procedure for Roommate Matching
DELIMITER //
CREATE PROCEDURE find_compatible_roommates(
    IN user_id_param INT,
    IN budget_range DECIMAL(10,2)
)
BEGIN
    SELECT 
        u.user_id,
        u.full_name,
        rp.*,
        CASE 
            WHEN rp.smoking_preference = p.smoking_preference THEN 20
            WHEN rp.smoking_preference = 'outside_only' THEN 10
            ELSE 0
        END +
        CASE 
            WHEN rp.pet_preference = p.pet_preference THEN 20
            WHEN rp.pet_preference = 'negotiable' THEN 10
            ELSE 0
        END +
        CASE 
            WHEN ABS(rp.budget_min - p.budget_min) < budget_range THEN 30
            ELSE 0
        END as compatibility_score
    FROM roommate_profiles rp
    JOIN users u ON rp.user_id = u.user_id
    JOIN roommate_profiles p ON p.user_id = user_id_param
    WHERE rp.user_id != user_id_param
    ORDER BY compatibility_score DESC;
END//
DELIMITER ;

-- View for Available Apartments with Owner Info
CREATE VIEW available_apartments_view AS
SELECT 
    a.*,
    u.full_name as owner_name,
    u.phone as owner_phone,
    u.email as owner_email,
    COUNT(DISTINCT ai.image_id) as image_count,
    AVG(r.rating) as average_rating
FROM apartments a
LEFT JOIN users u ON a.owner_id = u.user_id
LEFT JOIN apartment_images ai ON a.apartment_id = ai.apartment_id
LEFT JOIN reviews r ON a.apartment_id = r.apartment_id
WHERE a.status = 'available'
GROUP BY a.apartment_id;

-- Example Queries

-- Complex JOIN with Subquery (Apartments with their latest booking)
SELECT 
    a.*,
    b.booking_date,
    b.status as booking_status,
    u.full_name as booked_by
FROM apartments a
LEFT JOIN (
    SELECT 
        apartment_id,
        MAX(booking_date) as latest_booking
    FROM bookings
    GROUP BY apartment_id
) latest ON a.apartment_id = latest.apartment_id
LEFT JOIN bookings b ON b.apartment_id = latest.apartment_id 
    AND b.booking_date = latest.latest_booking
LEFT JOIN users u ON b.user_id = u.user_id;

-- UNION Example (All interactions between two users)
SELECT 
    'message' as interaction_type,
    sender_id as user1,
    receiver_id as user2,
    sent_at as interaction_date
FROM messages
WHERE sender_id = 1 AND receiver_id = 2
UNION
SELECT 
    'booking' as interaction_type,
    u.user_id as user1,
    a.owner_id as user2,
    b.created_at as interaction_date
FROM bookings b
JOIN apartments a ON b.apartment_id = a.apartment_id
JOIN users u ON b.user_id = u.user_id
WHERE (u.user_id = 1 AND a.owner_id = 2)
   OR (u.user_id = 2 AND a.owner_id = 1)
ORDER BY interaction_date;

-- INTERSECT-style query (Users who both sent and received messages)
SELECT DISTINCT u.user_id, u.full_name
FROM users u
WHERE EXISTS (
    SELECT 1 FROM messages m1 WHERE m1.sender_id = u.user_id
)
AND EXISTS (
    SELECT 1 FROM messages m2 WHERE m2.receiver_id = u.user_id
);

-- Window Function Example (Ranking apartments by rent in each location)
SELECT 
    *,
    RANK() OVER (PARTITION BY location ORDER BY rent) as price_rank
FROM apartments
WHERE status = 'available';

-- Booking History Table
CREATE TABLE booking_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT,
    old_status ENUM('pending', 'confirmed', 'cancelled', 'completed'),
    new_status ENUM('pending', 'confirmed', 'cancelled', 'completed'),
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    changed_by INT,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Stored Procedure to Check Apartment Availability
DELIMITER //
CREATE PROCEDURE check_apartment_availability(
    IN apartment_id_param INT,
    IN check_date_param DATE
)
BEGIN
    SELECT 
        CASE 
            WHEN a.status != 'available' THEN FALSE
            WHEN EXISTS (
                SELECT 1 FROM bookings b 
                WHERE b.apartment_id = apartment_id_param 
                AND b.status = 'confirmed'
                AND b.move_in_date <= check_date_param
            ) THEN FALSE
            ELSE TRUE
        END as is_available,
        a.status as current_status,
        (
            SELECT b.move_in_date 
            FROM bookings b 
            WHERE b.apartment_id = apartment_id_param 
            AND b.status = 'confirmed'
            AND b.move_in_date > check_date_param
            ORDER BY b.move_in_date ASC
            LIMIT 1
        ) as next_available_date
    FROM apartments a
    WHERE a.apartment_id = apartment_id_param;
END//
DELIMITER ;

-- Stored Procedure to Handle Booking Requests
DELIMITER //
CREATE PROCEDURE create_booking(
    IN apartment_id_param INT,
    IN user_id_param INT,
    IN move_in_date_param DATE,
    OUT booking_id_out INT,
    OUT status_out VARCHAR(50)
)
BEGIN
    DECLARE apartment_status VARCHAR(20);
    DECLARE is_available BOOLEAN;
    
    START TRANSACTION;
    
    -- Check apartment status
    SELECT status INTO apartment_status
    FROM apartments 
    WHERE apartment_id = apartment_id_param;
    
    -- Check if there are any confirmed bookings for the date
    SELECT NOT EXISTS (
        SELECT 1 FROM bookings 
        WHERE apartment_id = apartment_id_param 
        AND status = 'confirmed'
        AND move_in_date = move_in_date_param
    ) INTO is_available;
    
    IF apartment_status = 'available' AND is_available THEN
        -- Create booking
        INSERT INTO bookings (apartment_id, user_id, booking_date, move_in_date)
        VALUES (apartment_id_param, user_id_param, CURDATE(), move_in_date_param);
        
        SET booking_id_out = LAST_INSERT_ID();
        SET status_out = 'success';
        
        COMMIT;
    ELSE
        SET booking_id_out = 0;
        SET status_out = 'apartment_not_available';
        
        ROLLBACK;
    END IF;
END//
DELIMITER ;

-- Trigger to Log Booking History
DELIMITER //
CREATE TRIGGER log_booking_history
AFTER UPDATE ON bookings
FOR EACH ROW
BEGIN
    INSERT INTO booking_history (
        booking_id, 
        old_status, 
        new_status, 
        changed_by
    )
    VALUES (
        NEW.booking_id,
        OLD.status,
        NEW.status,
        @current_user_id
    );
END//
DELIMITER ;

-- Create Index for Better Performance
CREATE INDEX idx_apartment_location ON apartments(location);
CREATE INDEX idx_booking_dates ON bookings(booking_date, move_in_date);
CREATE INDEX idx_message_users ON messages(sender_id, receiver_id);
CREATE INDEX idx_booking_status ON bookings(status);
CREATE INDEX idx_booking_history_dates ON booking_history(changed_at);