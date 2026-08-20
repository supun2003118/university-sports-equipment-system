//Database

CREATE DATABASE university_sports_equipment_db;
USE university_sports_equipment_db;

//user

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'counter_staff') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active'
);

//Students

CREATE TABLE students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    registration_no VARCHAR(30) NOT NULL UNIQUE,
    student_name VARCHAR(100) NOT NULL,
    faculty VARCHAR(100) NOT NULL,
    contact_no VARCHAR(20)
);

//Categories

CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL UNIQUE
);


//Equipment

CREATE TABLE equipment (
    equipment_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    total_quantity INT NOT NULL,
    available_quantity INT NOT NULL,
    condition_status VARCHAR(50) NOT NULL DEFAULT 'Good',
    status ENUM('Available', 'Unavailable') NOT NULL DEFAULT 'Available',

    FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
);


//Borrowings

CREATE TABLE borrowings (
    borrowing_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    issued_by INT NOT NULL,
    borrow_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_date DATE NOT NULL,
    return_date DATETIME NULL,
    status ENUM('Active', 'Partially_Returned', 'Returned') 
        NOT NULL DEFAULT 'Active',

    FOREIGN KEY (student_id)
        REFERENCES students(student_id),

    FOREIGN KEY (issued_by)
        REFERENCES users(user_id)
);

//Borrowing Details

CREATE TABLE borrowing_details (
    borrowing_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL,
    equipment_id INT NOT NULL,
    quantity_borrowed INT NOT NULL,
    quantity_returned INT NOT NULL DEFAULT 0,
    item_status ENUM('Borrowed', 'Returned', 'Lost', 'Damaged')
        NOT NULL DEFAULT 'Borrowed',
    condition_borrowed VARCHAR(50) NOT NULL,
    condition_returned VARCHAR(50),

    FOREIGN KEY (borrowing_id)
        REFERENCES borrowings(borrowing_id),

    FOREIGN KEY (equipment_id)
        REFERENCES equipment(equipment_id)
);

//Lost Items

CREATE TABLE loss_records (
    loss_id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_detail_id INT NOT NULL,
    lost_quantity INT NOT NULL,
    reported_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    description TEXT,
    status ENUM('Pending', 'Resolved') NOT NULL DEFAULT 'Pending',

    FOREIGN KEY (borrowing_detail_id)
        REFERENCES borrowing_details(borrowing_detail_id)
);