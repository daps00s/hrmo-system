-- File: database/hrmo_database.sql

CREATE DATABASE IF NOT EXISTS hrmo_system;
USE hrmo_system;

-- Table for users (admin only)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    user_role ENUM('admin', 'hr_officer', 'viewer') DEFAULT 'hr_officer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, user_role) 
VALUES ('admin', '$2y$10$YourHashedPasswordHere', 'System Administrator', 'admin@lgucamiling.gov.ph', 'admin');

-- Employees table (main) - FIXED VERSION
CREATE TABLE employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    item_number VARCHAR(20),
    old_item_number VARCHAR(20),
    position_title VARCHAR(100) NOT NULL,
    salary_grade DECIMAL(4,1),
    annual_salary DECIMAL(12,2),
    area VARCHAR(50),
    step_level INT DEFAULT 1,
    emp_type ENUM('permanent', 'co_term', 'casual', 'job_order') DEFAULT 'permanent',
    emp_level VARCHAR(10),
    
    last_name VARCHAR(50) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    
    birthdate DATE NOT NULL,
    date_of_original_appointment DATE NOT NULL,
    year_of_orig_appointment YEAR,
    date_of_last_promotion DATE,
    promotion_position VARCHAR(100),
    
    current_step INT DEFAULT 1,
    
    status ENUM('active', 'inactive', 'retired', 'resigned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Step Increment table
CREATE TABLE step_increments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    from_step INT NOT NULL,
    to_step INT NOT NULL,
    increment_date DATE NOT NULL,
    effective_date DATE NOT NULL,
    salary_before DECIMAL(12,2),
    salary_after DECIMAL(12,2),
    status ENUM('pending', 'approved', 'processed', 'cancelled') DEFAULT 'pending',
    approved_by INT,
    approved_date DATE,
    notes TEXT,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Loyalty Awards table
CREATE TABLE loyalty_awards (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    award_year INT NOT NULL,
    award_type ENUM('10th', '15th', '20th', '25th', '30th', '35th', '40th') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    award_date DATE NOT NULL,
    processed_date DATE,
    status ENUM('pending', 'processed', 'paid') DEFAULT 'pending',
    processed_by INT,
    notes TEXT,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Retirement forecast table
CREATE TABLE retirement_forecast (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    retirement_type ENUM('optional', 'compulsory', 'disability') NOT NULL,
    projected_date DATE NOT NULL,
    age_at_retirement INT,
    years_of_service_at_retirement INT,
    status ENUM('pending', 'retired', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

-- Salary Grade table
CREATE TABLE salary_grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    salary_grade INT NOT NULL,
    step_1 DECIMAL(12,2),
    step_2 DECIMAL(12,2),
    step_3 DECIMAL(12,2),
    step_4 DECIMAL(12,2),
    step_5 DECIMAL(12,2),
    step_6 DECIMAL(12,2),
    step_7 DECIMAL(12,2),
    step_8 DECIMAL(12,2),
    effective_year YEAR NOT NULL
);

-- System configuration
CREATE TABLE system_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(50) UNIQUE NOT NULL,
    config_value TEXT,
    config_group VARCHAR(30),
    description TEXT
);

-- Insert default configurations
INSERT INTO system_config (config_key, config_value, config_group, description) VALUES
('retirement_age', '65', 'retirement', 'Compulsory retirement age'),
('optional_retirement_years', '30', 'retirement', 'Years of service for optional retirement'),
('optional_retirement_age', '60', 'retirement', 'Age for optional retirement'),
('step_increment_months', '12', 'step_increment', 'Months between step increments'),
('loyalty_award_10th', '10000', 'benefits', '10th year loyalty award amount'),
('loyalty_award_15th', '15000', 'benefits', '15th year loyalty award amount'),
('loyalty_award_20th', '20000', 'benefits', '20th year loyalty award amount'),
('loyalty_award_25th', '25000', 'benefits', '25th year loyalty award amount'),
('loyalty_award_30th', '30000', 'benefits', '30th year loyalty award amount'),
('loyalty_award_35th', '35000', 'benefits', '35th year loyalty award amount'),
('loyalty_award_40th', '40000', 'benefits', '40th year loyalty award amount'),
('current_year', '2025', 'system', 'Current fiscal year');

-- Activity logs
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Create VIEW for years of service
CREATE VIEW employee_service_view AS
SELECT 
    e.*,
    TIMESTAMPDIFF(YEAR, e.date_of_original_appointment, CURDATE()) as years_of_service,
    TIMESTAMPDIFF(YEAR, e.birthdate, CURDATE()) as current_age
FROM employees e;

-- Create indexes for better performance
CREATE INDEX idx_employees_status ON employees(status);
CREATE INDEX idx_employees_appointment ON employees(date_of_original_appointment);
CREATE INDEX idx_step_increments_status ON step_increments(status);
CREATE INDEX idx_loyalty_awards_status ON loyalty_awards(status);
CREATE INDEX idx_retirement_status ON retirement_forecast(status);

-- Insert some sample salary grade data (Philippine Government 2024 Salary Standardization Law)
INSERT INTO salary_grades (salary_grade, step_1, step_2, step_3, step_4, step_5, step_6, step_7, step_8, effective_year) VALUES
(1, 13000, 13349, 13707, 14075, 14453, 14842, 15242, 15653, 2024),
(2, 13819, 14195, 14580, 14977, 15385, 15804, 16235, 16678, 2024),
(3, 14678, 15082, 15496, 15922, 16360, 16811, 17275, 17751, 2024),
(27, 107000, 109902, 112873, 115915, 119029, 122216, 125477, 128814, 2024),
(30, 135000, 138645, 142383, 146216, 150147, 154178, 158310, 162545, 2024),
(33, 170000, 174590, 179263, 184021, 188868, 193805, 198835, 203960, 2024);

-- Create a function to calculate years of service
DELIMITER $$
CREATE FUNCTION calculate_years_of_service(appointment_date DATE)
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN TIMESTAMPDIFF(YEAR, appointment_date, CURDATE());
END$$
DELIMITER ;

-- Create a function to calculate age
DELIMITER $$
CREATE FUNCTION calculate_age(birth_date DATE)
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN TIMESTAMPDIFF(YEAR, birth_date, CURDATE());
END$$
DELIMITER ;

-- Create a procedure to update retirement forecasts
DELIMITER $$
CREATE PROCEDURE update_retirement_forecasts()
BEGIN
    -- Clear old forecasts
    DELETE FROM retirement_forecast WHERE status = 'pending';
    
    -- Insert new forecasts for active employees
    INSERT INTO retirement_forecast (employee_id, retirement_type, projected_date, age_at_retirement, years_of_service_at_retirement, status)
    SELECT 
        e.id,
        'compulsory' as retirement_type,
        DATE_ADD(e.birthdate, INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'retirement_age') YEAR) as projected_date,
        (SELECT config_value FROM system_config WHERE config_key = 'retirement_age') as age_at_retirement,
        TIMESTAMPDIFF(YEAR, e.date_of_original_appointment, DATE_ADD(e.birthdate, INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'retirement_age') YEAR)) as years_of_service_at_retirement,
        'pending' as status
    FROM employees e
    WHERE e.status = 'active';
    
    -- Insert optional retirement based on years of service
    INSERT INTO retirement_forecast (employee_id, retirement_type, projected_date, age_at_retirement, years_of_service_at_retirement, status)
    SELECT 
        e.id,
        'optional' as retirement_type,
        DATE_ADD(e.date_of_original_appointment, INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'optional_retirement_years') YEAR) as projected_date,
        TIMESTAMPDIFF(YEAR, e.birthdate, DATE_ADD(e.date_of_original_appointment, INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'optional_retirement_years') YEAR)) as age_at_retirement,
        (SELECT config_value FROM system_config WHERE config_key = 'optional_retirement_years') as years_of_service_at_retirement,
        'pending' as status
    FROM employees e
    WHERE e.status = 'active'
    AND DATE_ADD(e.date_of_original_appointment, INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'optional_retirement_years') YEAR) < DATE_ADD(e.birthdate, INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'retirement_age') YEAR);
END$$
DELIMITER ;

-- Create a trigger to auto-calculate year_of_orig_appointment
DELIMITER $$
CREATE TRIGGER before_employee_insert
BEFORE INSERT ON employees
FOR EACH ROW
BEGIN
    IF NEW.date_of_original_appointment IS NOT NULL THEN
        SET NEW.year_of_orig_appointment = YEAR(NEW.date_of_original_appointment);
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER before_employee_update
BEFORE UPDATE ON employees
FOR EACH ROW
BEGIN
    IF NEW.date_of_original_appointment != OLD.date_of_original_appointment THEN
        SET NEW.year_of_orig_appointment = YEAR(NEW.date_of_original_appointment);
    END IF;
END$$
DELIMITER ;

-- Create a trigger to create initial step increment record
DELIMITER $$
CREATE TRIGGER after_employee_insert
AFTER INSERT ON employees
FOR EACH ROW
BEGIN
    -- Insert initial step increment record
    INSERT INTO step_increments (employee_id, from_step, to_step, increment_date, effective_date, status)
    VALUES (NEW.id, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL (SELECT config_value FROM system_config WHERE config_key = 'step_increment_months') MONTH), 'pending');
    
    -- Log the activity
    INSERT INTO activity_logs (user_id, action, table_name, record_id, details)
    VALUES (NULL, 'Auto-create step increment', 'employees', NEW.id, CONCAT('Initial step increment created for employee ID ', NEW.id));
END$$
DELIMITER ;

-- Create a trigger to check for loyalty award eligibility
DELIMITER $$
CREATE TRIGGER check_loyalty_award_after_update
AFTER UPDATE ON employees
FOR EACH ROW
BEGIN
    DECLARE years_service INT;
    DECLARE award_amount DECIMAL(12,2);
    DECLARE award_type VARCHAR(10);
    DECLARE next_award_date DATE;
    DECLARE award_years INT;
    
    -- Only process if appointment date changed or employee is active
    IF (NEW.date_of_original_appointment != OLD.date_of_original_appointment OR (NEW.status = 'active' AND OLD.status != 'active')) THEN
        SET years_service = TIMESTAMPDIFF(YEAR, NEW.date_of_original_appointment, CURDATE());
        
        -- Check for 10, 15, 20, 25, 30, 35, 40 year awards
        IF years_service >= 10 AND years_service < 15 THEN
            SET award_years = 10;
        ELSEIF years_service >= 15 AND years_service < 20 THEN
            SET award_years = 15;
        ELSEIF years_service >= 20 AND years_service < 25 THEN
            SET award_years = 20;
        ELSEIF years_service >= 25 AND years_service < 30 THEN
            SET award_years = 25;
        ELSEIF years_service >= 30 AND years_service < 35 THEN
            SET award_years = 30;
        ELSEIF years_service >= 35 AND years_service < 40 THEN
            SET award_years = 35;
        ELSEIF years_service >= 40 THEN
            SET award_years = 40;
        END IF;
        
        -- If eligible for an award, check if it already exists
        IF award_years IS NOT NULL THEN
            SET award_type = CONCAT(award_years, 'th');
            SET award_amount = (SELECT config_value FROM system_config WHERE config_key = CONCAT('loyalty_award_', award_type));
            SET next_award_date = DATE_ADD(NEW.date_of_original_appointment, INTERVAL award_years YEAR);
            
            -- Check if award already exists
            IF NOT EXISTS (SELECT 1 FROM loyalty_awards WHERE employee_id = NEW.id AND award_type = award_type) THEN
                INSERT INTO loyalty_awards (employee_id, award_year, award_type, amount, award_date, status)
                VALUES (NEW.id, award_years, award_type, COALESCE(award_amount, 0), next_award_date, 'pending');
            END IF;
        END IF;
    END IF;
END$$
DELIMITER ;