# Web-Based Senior Citizen Management System with Data Analytics

## Project Overview
- **Project Name**: SenCi-Man (Senior Citizen Management System)
- **Project Type**: Full-stack Web Application
- **Core Functionality**: Digitize senior citizen records, manage benefits, and provide data analytics for OSCA Candoni
- **Target Users**: OSCA Staff, Administrators, and Viewers in Municipality of Candoni, Philippines

## Technology Stack
- **Frontend**: HTML5, Tailwind CSS, JavaScript
- **Backend**: PHP (Native)
- **Database**: MySQL
- **Data Analytics**: TensorFlow.js, Chart.js
- **Additional**: Font Awesome Icons, PHPMailer (optional)

---

## UI/UX Specification

### Color Palette
- **Primary**: `#1e3a8a` (Blue-900 - Deep Government Blue)
- **Primary Light**: `#3b82f6` (Blue-500)
- **Secondary**: `#0f766e` (Teal-700)
- **Accent**: `#f59e0b` (Amber-500)
- **Background**: `#f8fafc` (Slate-50)
- **Card Background**: `#ffffff`
- **Text Primary**: `#1e293b` (Slate-800)
- **Text Secondary**: `#64748b` (Slate-500)
- **Success**: `#10b981` (Emerald-500)
- **Warning**: `#f59e0b` (Amber-500)
- **Danger**: `#ef4444` (Red-500)
- **Border**: `#e2e8f0` (Slate-200)

### Typography
- **Font Family**: 'Inter', system-ui, sans-serif
- **Headings**: 
  - H1: 2.25rem (36px), font-weight: 700
  - H2: 1.875rem (30px), font-weight: 600
  - H3: 1.5rem (24px), font-weight: 600
  - H4: 1.25rem (20px), font-weight: 500
- **Body**: 1rem (16px), font-weight: 400
- **Small**: 0.875rem (14px)

### Layout Structure

#### Sidebar Navigation (Fixed Left)
- Width: 280px (desktop), collapsible on mobile
- Logo/Brand area at top
- Navigation links with icons
- User profile section at bottom
- Active state: Primary color background with white text

#### Main Content Area
- Left margin: 280px (desktop)
- Padding: 24px
- Max-width: 1440px

#### Top Header Bar
- Height: 64px
- Search bar
- User dropdown
- Notifications

### Responsive Breakpoints
- **Mobile**: < 768px (Sidebar becomes hamburger menu)
- **Tablet**: 768px - 1024px
- **Desktop**: > 1024px

### Component Specifications

#### Cards
- Border-radius: 12px
- Box-shadow: 0 1px 3px rgba(0,0,0,0.1)
- Padding: 24px
- Hover: Subtle lift effect (translateY(-2px))

#### Buttons
- Primary: Blue background, white text
- Secondary: White background, blue border
- Danger: Red background, white text
- Border-radius: 8px
- Padding: 12px 24px
- Hover: Darken by 10%

#### Form Inputs
- Border: 1px solid #e2e8f0
- Border-radius: 8px
- Padding: 12px 16px
- Focus: Ring-2 primary color
- Height: 48px

#### Tables
- Striped rows (alternating #f8fafc)
- Hover: #f1f5f9
- Header: #f1f5f9 background

#### Charts
- Chart.js for visualizations
- Consistent color scheme matching palette

---

## Database Schema

### users
| Field | Type | Constraints |
|-------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| username | VARCHAR(50) | UNIQUE, NOT NULL |
| password | VARCHAR(255) | NOT NULL (hashed) |
| full_name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(100) | UNIQUE |
| role | ENUM('admin', 'viewer') | DEFAULT 'viewer' |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |
| last_login | TIMESTAMP | NULL |
| status | ENUM('active', 'inactive') | DEFAULT 'active' |

### senior_citizens
| Field | Type | Constraints |
|-------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| osca_id | VARCHAR(20) | UNIQUE, NOT NULL |
| first_name | VARCHAR(50) | NOT NULL |
| middle_name | VARCHAR(50) | |
| last_name | VARCHAR(50) | NOT NULL |
| suffix | VARCHAR(20) | |
| date_of_birth | DATE | NOT NULL |
| age | INT | NOT NULL |
| gender | ENUM('Male', 'Female') | NOT NULL |
| civil_status | VARCHAR(20) | |
| address | VARCHAR(255) | |
| barangay_id | INT | FOREIGN KEY |
| contact_number | VARCHAR(20) | |
| photo | VARCHAR(255) | |
| status | ENUM('Active', 'Deceased', 'Inactive') | DEFAULT 'Active' |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |
| updated_at | TIMESTAMP | ON UPDATE CURRENT_TIMESTAMP |

### barangays
| Field | Type | Constraints |
|-------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| code | VARCHAR(10) | UNIQUE |

### benefits
| Field | Type | Constraints |
|-------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| description | TEXT | |
| type | ENUM('Social Pension', 'Medical', 'Burial', 'Other') | |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

### assistance_records
| Field | Type | Constraints |
|-------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| senior_citizen_id | INT | FOREIGN KEY |
| benefit_id | INT | FOREIGN KEY |
| amount | DECIMAL(10,2) | |
| date_received | DATE | |
| remarks | TEXT | |
| processed_by | INT | FOREIGN KEY (users) |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

---

## Page Structure

### 1. Login Page (login.php)
- Centered card design
- Logo and system name
- Username/Password fields
- Remember me checkbox
- Login button
- Forgot password link

### 2. Dashboard (index.php)
- Welcome message with user name
- Statistics cards:
  - Total Senior Citizens
  - Male count
  - Female count
  - Active beneficiaries
- Charts:
  - Gender distribution (pie chart)
  - Age group distribution (bar chart)
  - Barangay distribution (bar chart)
- Recent registrations table
- Quick action buttons

### 3. Senior Citizens List (seniors.php)
- Search bar
- Filter dropdowns (Barangay, Gender, Status)
- Data table with columns:
  - OSCA ID
  - Name
  - Age
  - Gender
  - Barangay
  - Status
  - Actions (View, Edit, Delete)
- Pagination
- Add New button

### 4. Register Senior Citizen (register.php)
- Multi-section form:
  - Personal Information
  - Address Details
  - Contact Information
  - Photo Upload
- Auto-calculate age from DOB
- Form validation
- Save and Cancel buttons

### 5. Senior Citizen Profile (profile.php?id=)
- Photo and basic info card
- Full details section
- Benefits received table
- Edit button
- Print button

### 6. Benefits Management (benefits.php)
- Benefits list table
- Add new benefit form
- Track assistance button
- Edit/Delete actions

### 7. Data Analytics (analytics.php)
- TensorFlow.js predictions:
  - Population trend prediction
  - Future elderly population forecast
- Chart.js visualizations:
  - Population by age group
  - Gender distribution over years
  - Benefits utilization
  - Barangay population heatmap
- Date range selector
- Export analytics button

### 8. Reports (reports.php)
- Report type selector
- Date range picker
- Filter options
- Preview area
- Export buttons (PDF, Excel)
- Report templates

### 9. User Management (users.php) - Admin only
- Users table
- Add new user form
- Role assignment
- Status toggle

### 10. Settings (settings.php)
- Profile settings
- System settings
- Change password

---

## Functionality Specification

### Authentication
- Login with username/password
- Session management
- Role-based access control
- Logout functionality

### Senior Citizen Management
- CRUD operations for senior citizens
- Auto-generate OSCA ID
- Photo upload with file validation
- Duplicate check (by name + DOB)
- Status management

### Benefits Tracking
- Add/Edit benefits
- Record assistance given
- Track payment history
- Generate beneficiary lists

### Search & Filtering
- Real-time search
- Multi-criteria filtering
- Advanced search modal

### Data Analytics
- TensorFlow.js linear regression for population prediction
- Chart.js for all visualizations
- Export analytics as image

### Reports
- Pre-built report templates
- Dynamic filtering
- PDF export using TCPDF/DOMPDF
- Excel export using PhpSpreadsheet

---

## Security Features
- Password hashing (bcrypt)
- SQL injection prevention (prepared statements)
- XSS prevention (htmlspecialchars)
- CSRF token validation
- Session timeout
- Input validation

---

## Acceptance Criteria

### Visual Checkpoints
- [ ] Login page displays centered card with blue theme
- [ ] Dashboard shows 4 statistics cards in grid
- [ ] Charts render with correct data and colors
- [ ] Sidebar navigation highlights active page
- [ ] Forms have proper validation styling
- [ ] Tables have striped rows and hover effects
- [ ] Mobile view shows hamburger menu

### Functional Checkpoints
- [ ] User can login with valid credentials
- [ ] Dashboard displays accurate statistics
- [ ] Senior citizen can be registered with all fields
- [ ] Search returns correct results
- [ ] Filters work correctly
- [ ] Analytics charts display data
- [ ] Reports can be generated and exported
- [ ] Role-based access restricts unauthorized pages

### Performance
- [ ] Page load time < 3 seconds
- [ ] Responsive on mobile devices
- [ ] Charts load without lag

