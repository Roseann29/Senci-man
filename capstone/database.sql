-- Senior Citizen Management System Database
-- For OSCA Municipality of Candoni

-- Create database
CREATE DATABASE IF NOT EXISTS senci_man_db;
USE senci_man_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    role ENUM('admin', 'viewer') DEFAULT 'viewer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Barangays table (Candoni, Negros Occidental)
CREATE TABLE IF NOT EXISTS barangays (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(10) UNIQUE
);

-- Senior Citizens table
CREATE TABLE IF NOT EXISTS senior_citizens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    osca_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    suffix VARCHAR(20),
    date_of_birth DATE NOT NULL,
    age INT NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    civil_status VARCHAR(20),
    address VARCHAR(255),
    barangay_id INT,
    contact_number VARCHAR(20),
    photo VARCHAR(255),
    status ENUM('Active', 'Deceased', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE SET NULL
);

-- Benefits table
CREATE TABLE IF NOT EXISTS benefits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    type ENUM('Social Pension', 'Medical', 'Burial', 'Other') DEFAULT 'Other',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Assistance Records table
CREATE TABLE IF NOT EXISTS assistance_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    senior_citizen_id INT NOT NULL,
    benefit_id INT NOT NULL,
    amount DECIMAL(10,2),
    date_received DATE,
    remarks TEXT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (senior_citizen_id) REFERENCES senior_citizens(id) ON DELETE CASCADE,
    FOREIGN KEY (benefit_id) REFERENCES benefits(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default barangays for Candoni, Negros Occidental
INSERT INTO barangays (name, code) VALUES 
('Barangay I (Poblacion)', 'BC-001'),
('Barangay II (Poblacion)', 'BC-002'),
('Borawen', 'BC-003'),
('Cabadiahan', 'BC-004'),
('Cambag-Id', 'BC-005'),
('Cambug', 'BC-006'),
('Consuelo', 'BC-007'),
('Guintorilan', 'BC-008'),
('Lopes', 'BC-009'),
('Macahoy', 'BC-010'),
('Manlucahoc', 'BC-011'),
('Molatan', 'BC-012'),
('Poblacion East', 'BC-013'),
('Poblacion West', 'BC-014'),
('San Miguel', 'BC-015'),
('Tagoc', 'BC-016'),
('Tambad', 'BC-017'),
('Tan-ag', 'BC-018');

-- Insert default benefits
INSERT INTO benefits (name, description, type) VALUES 
('Social Pension', 'Monthly pension for indigent senior citizens', 'Social Pension'),
('Medical Assistance', 'Financial assistance for medical needs', 'Medical'),
('Burial Assistance', 'Financial assistance for burial expenses', 'Burial'),
('ICCP Program', 'Individual Cash Credit Program for livelihood', 'Other'),
('PhilHealth Coverage', 'Free PhilHealth membership for senior citizens', 'Other');

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, role, status) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'OSCA Administrator', 'osca@candoni.gov.ph', 'admin', 'active');

-- Insert sample viewer user
INSERT INTO users (username, password, full_name, email, role, status) VALUES 
('viewer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'OSCA Staff', 'staff@candoni.gov.ph', 'viewer', 'active');

-- Insert sample senior citizens for demonstration
INSERT INTO senior_citizens (osca_id, first_name, middle_name, last_name, suffix, date_of_birth, age, gender, civil_status, address, barangay_id, contact_number, status) VALUES
('OSCA-2024-0001', 'Juan', 'Dela Cruz', 'Santos', 'Sr.', '1955-03-15', 69, 'Male', 'Married', 'Purok Mangga', 1, '09123456789', 'Active'),
('OSCA-2024-0002', 'Maria', 'Garcia', 'Cruz', '', '1960-07-22', 64, 'Female', 'Widowed', 'Purok Kabataan', 2, '09123456790', 'Active'),
('OSCA-2024-0003', 'Pedro', 'Mendoza', 'Bautista', '', '1958-11-10', 66, 'Male', 'Married', 'Purok Bulaklak', 3, '09123456791', 'Active'),
('OSCA-2024-0004', 'Ana', 'Reyes', 'Torres', '', '1952-01-05', 72, 'Female', 'Single', 'Purok Star', 4, '09123456792', 'Active'),
('OSCA-2024-0005', 'Roberto', 'Aquino', 'Lim', 'Jr.', '1962-09-18', 62, 'Male', 'Married', 'Purok Bagong Lipunan', 5, '09123456793', 'Active'),
('OSCA-2024-0006', 'Carmen', 'Villar', 'Mendoza', '', '1950-05-30', 74, 'Female', 'Widowed', 'Purok Pag-asa', 6, '09123456794', 'Active'),
('OSCA-2024-0007', 'Manuel', 'Ng', 'Sy', 'Sr.', '1957-12-12', 67, 'Male', 'Married', 'Purok Bagong Silang', 7, '09123456795', 'Active'),
('OSCA-2024-0008', 'Teresa', 'Co', 'Chua', '', '1963-08-25', 61, 'Female', 'Married', 'Purok Mabayabas', 8, '09123456796', 'Active'),
('OSCA-2024-0009', 'Ramon', 'Ong', 'Gomez', '', '1954-04-08', 70, 'Male', 'Single', 'Purok Kalamay', 9, '09123456797', 'Active'),
('OSCA-2024-0010', 'Fe', 'Uy', 'Lee', '', '1948-10-20', 76, 'Female', 'Widowed', 'Purok Kamuning', 10, '09123456798', 'Active'),
('OSCA-2024-0011', 'Carlos', 'Tan', 'Romualdez', '', '1961-02-14', 63, 'Male', 'Married', 'Purok Narra', 11, '09123456799', 'Active'),
('OSCA-2024-0012', 'Luz', 'Sy', 'Dy', '', '1956-06-28', 68, 'Female', 'Married', 'Purok Ilang-Ilang', 12, '09123456800', 'Active'),
('OSCA-2024-0013', 'Jose', 'Go', 'Pimentel', 'Sr.', '1953-09-03', 71, 'Male', 'Widowed', 'Purok Duyan', 13, '09123456801', 'Deceased'),
('OSCA-2024-0014', 'Rosario', 'Cu', 'So', '', '1945-07-15', 79, 'Female', 'Widowed', 'Purok Ligaya', 14, '09123456802', 'Active'),
('OSCA-2024-0015', 'Antonio', 'Cheng', 'Kong', '', '1959-11-22', 65, 'Male', 'Married', 'Purok Masaganang Buhay', 15, '09123456803', 'Active');

-- Insert sample assistance records
INSERT INTO assistance_records (senior_citizen_id, benefit_id, amount, date_received, remarks, processed_by) VALUES
(1, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(1, 2, 5000.00, '2024-02-20', 'Medical assistance for hospitalization', 1),
(2, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(3, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(4, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(4, 3, 10000.00, '2024-03-01', 'Burial assistance for spouse', 1),
(5, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(6, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(7, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(7, 4, 15000.00, '2024-02-10', 'ICCP livelihood loan', 1),
(8, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(9, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(10, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(10, 2, 3000.00, '2024-02-28', 'Medical checkup assistance', 1),
(11, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(12, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(14, 1, 1000.00, '2024-01-15', 'January Social Pension', 1),
(15, 1, 1000.00, '2024-01-15', 'January Social Pension', 1);

