# Amitabh Builders & Developers – Project Documentation

## Table of Contents
1. [Project Overview](#project-overview)
2. [System Architecture](#system-architecture)
3. [Core Modules Description](#core-modules-description)
4. [Data Flow Diagrams (DFDs)](#data-flow-diagrams-dfds)
5. [Database Schema Overview](#database-schema-overview)
6. [Security & Authentication](#security--authentication)

---

## Project Overview

### Purpose
**Amitabh Builders & Developers** is a comprehensive Real Estate / Builders Website Management System designed to streamline property sales, customer interactions, and administrative operations. The platform enables:

- **Customers** to browse properties, submit booking inquiries, and access personal dashboards
- **Associates/Sales Representatives** to manage customer leads, track KYC submissions, and facilitate bookings
- **Super Administrators** to oversee the entire platform, manage properties, verify KYC documents, and generate reports

### Scope
This system provides a complete end-to-end solution for:
- Project showcasing (running and upcoming projects)
- Interactive plot mapping with zoom and interactive features
- Customer registration and authentication
- KYC (Know Your Customer) verification for compliance
- Booking management and quote generation
- Administrative dashboards for management oversight
- Gallery and multimedia content management

### Target Audience
- **Property Buyers/Customers**: Browse properties and submit inquiries
- **Sales Associates**: Manage customer leads and booking process
- **Super Administrators**: Oversee platform operations and KYC verification
- **Company Management**: Access analytics and reporting features

---

## System Architecture

### Technology Stack

| Component | Technology | Details |
|-----------|-----------|---------|
| **Backend** | PHP 7+ | Server-side logic, session management |
| **Frontend** | HTML5, CSS3, Bootstrap 5 | Responsive UI framework |
| **Client-Side Scripting** | JavaScript, jQuery | Dynamic interactions, form validation |
| **Database** | MySQL/MariaDB | Data persistence using PDO |
| **Web Server** | Apache (implied) | HTTP request handling |
| **Email Service** | PHPMailer (SMTP) | OTP and notification delivery |

### Database Connectivity

```
Application Layer (PHP)
         ↓
PDO (PHP Data Objects) - Prepared Statements
         ↓
MySQL/MariaDB Database
         ↓
Tables: tbl_hire, customer_details, tbl_regist, tbl_kyc, bookings_request, etc.
```

### Directory Structure

```
AmitabhBuilders/
├── Root-Level Pages (.php files)
│   ├── index.php                 # Homepage
│   ├── login.php                 # Associate Portal Login
│   ├── Customer_Login.php         # Customer Login
│   ├── superadminlogin.php       # Super Admin Login (OTP-based)
│   ├── kyc_submit.php            # KYC Document Submission
│   ├── submit_booking.php         # Booking Request Handler
│   ├── plotmap.php               # Interactive Plot Mapping
│   ├── getquote.php              # Quote Generation Engine
│   ├── running_projects.php       # Active Projects Listing
│   ├── upcoming_projects.php      # Future Projects Listing
│   └── [Other Pages: gallery.php, video.php, header.php, footer.php]
│
├── UI/                           # User Interface Directories
│   ├── CustomerP/                # Customer Portal
│   │   ├── index.php
│   │   └── connectdb.php
│   ├── Associate/                # Associate Portal
│   │   ├── Default.php
│   │   └── connectdb.php
│   └── superadmin/               # Super Admin Dashboard
│       ├── dashboard.php
│       └── [Admin Pages]
│
├── css/                          # Stylesheets (Bootstrap 5 customization)
├── js/                           # JavaScript Files
│   ├── jquery-3.6.0.min.js
│   ├── bootstrap.bundle.min.js
│   ├── main.js
│   └── adminfunction.js
├── images/, icon/, fonts/        # Static Assets
├── uploads/                      # User-Uploaded Files (KYC Documents)
├── vendor/                       # Composer Dependencies (PHPMailer)
├── connectdb.php                 # Database Connection (Root)
└── composer.json                 # PHP Dependencies
```

### Key Database Tables

| Table Name | Purpose | Key Fields |
|------------|---------|-----------|
| `tbl_hire` | Associate & Admin accounts | sponsor_id, sponsor_pass, super_admin_pass, status, otp, otp_created_at |
| `customer_details` | Customer accounts | customer_id, password, name, email |
| `tbl_regist` | Customer registration | mem_sid, aadhar_number, (linked to sponsor_id) |
| `tbl_kyc` | KYC verification | sponsor_id, address_proof_file |
| `bookings_request` | Booking inquiries | full_name, mobile_no, email, address, message |

---

## Core Modules Description

### 1. **Customer Login Module** (`Customer_Login.php`)
**Purpose**: Authenticate customers and provide access to their personal dashboard

**Features**:
- Session-based authentication
- Redirect to customer portal upon successful login
- Error handling for invalid credentials
- Clean, modern UI with Bootstrap 5 styling

**Flow**:
```
Customer enters ID & Password 
  → Validated against customer_details table 
  → Session created 
  → Redirects to UI/CustomerP/index.php
```

---

### 2. **Associate Login Module** (`login.php`)
**Purpose**: Authenticate sales representatives and associates with KYC compliance check

**Features**:
- Credential verification against `tbl_hire` table
- **KYC Mandatory Check**: Verifies Aadhaar number in `tbl_regist`
- If KYC missing → Triggers KYC modal for immediate submission
- "Remember Me" functionality with cookie storage
- Professional UI with orange brand colors

**Flow**:
```
Associate enters ID & Password 
  → Credentials verified 
  → Check Aadhaar in tbl_regist
    ├─ If present → Login successful → Redirect to UI/Associate/Default.php
    └─ If missing → Show KYC Modal → kyc_submit.php
```

---

### 3. **Super Admin Login Module** (`superadminlogin.php`)
**Purpose**: Secure admin access with Two-Factor Authentication (OTP)

**Features**:
- **Step 1**: Username & Password verification (check `super_admin_pass`)
- **Step 2**: OTP generation (6-digit random number)
- **Step 3**: OTP email delivery via PHPMailer (SMTP)
- **Step 4**: OTP verification with 5-minute expiration
- OTP resend functionality
- Automatic OTP clearance on expiration
- Status check: Only active admins can login

**Flow**:
```
Admin enters ID & Password 
  → Verified against tbl_hire (status = 'active')
  → OTP generated and stored with timestamp
  → OTP sent to email via PHPMailer
  → Admin receives OTP form
  → Enters OTP → Verified
    ├─ If valid & within 5 min → Session created → Redirect to dashboard
    └─ If expired/invalid → Error message → Prompt resend
```

---

### 4. **KYC (Know Your Customer) Submission** (`kyc_submit.php`)
**Purpose**: Collect and verify Aadhaar and address proof documents for compliance

**Features**:
- Multiple file upload support (PDF, JPEG, PNG)
- Aadhaar number validation (12-digit format)
- Server-side file type validation
- Timestamp-based file naming for security
- Document storage in `uploads/UI/admin/member_document/`
- Database update in `tbl_kyc` table

**Data Flow**:
```
Associate fills KYC form:
  - Sponsor ID (hidden, pre-filled)
  - Aadhaar Number (12 digits)
  - Address Proof Files (multiple)

Files processed:
  → Validated (size, type, error check)
  → Renamed (timestamp_originalname.ext)
  → Moved to uploads directory
  → Comma-separated paths stored in DB

Database updates:
  → INSERT into tbl_kyc (sponsor_id, address_proof_file)
  → UPDATE tbl_regist SET aadhar_number = ? WHERE mem_sid = ?
  → Session cleared, redirect to login
```

---

### 5. **Plot Mapping Module** (`plotmap.php`)
**Purpose**: Interactive visualization of available plots with selection capability

**Features**:
- Interactive plot map (98KB file — comprehensive functionality)
- Zoom and navigation features
- Plot information display (size, price, availability)
- Integration with quote generation
- Linked to booking process
- Project/phase selection

**Data Flow**:
```
User selects Project → Loads plotmap.php
  → Displays interactive plot map for that project
  → User clicks plot → Shows plot details
  → Selects plot → Stores selection (session/request)
  → Proceeds to Booking or Quote Generation
```

---

### 6. **Quote Generation Module** (`getquote.php`)
**Purpose**: Generate customized property quotes based on selected plots and customer preferences

**Features**:
- Large processing engine (97KB file)
- Dynamic quote calculation based on:
  - Selected plot details
  - Customer specifications
  - Current pricing rules
  - Applicable discounts
- Quote storage and retrieval
- Email distribution capability

**Flow**:
```
Customer/Associate selects plot 
  → Inputs customization details
  → System calculates:
      - Base price
      - Taxes & charges
      - Applicable discounts
      - Total cost
  → Quote generated
  → Displayed/Emailed to customer
```

---

### 7. **Booking Management Module** (`submit_booking.php`)
**Purpose**: Process booking inquiries and customer contact information

**Features**:
- Form validation (name, email, mobile, address)
- JSON response format for AJAX processing
- Database insertion into `bookings_request` table
- Error logging to `php-error.log`
- Sanitized input handling
- Email and phone validation

**Validation Rules**:
```
- Full Name: Required, not empty
- Mobile: 10-15 digits, pattern: /^[0-9+\-\s()]{10,15}$/
- Email: Valid email format (FILTER_VALIDATE_EMAIL)
- Address: Required, not empty
```

**Response Format**:
```json
{
  "success": true/false,
  "message": "Success or error message",
  "errors": [array of validation errors if any]
}
```

---

### 8. **Project Listing Modules**
**Running Projects** (`running_projects.php`):
- Displays currently active construction projects
- Project details: status, progress, location
- Links to plot maps and quote requests

**Upcoming Projects** (`upcoming_projects.php`):
- Showcases future projects in planning phase
- Pre-registration capability
- Market information and expected launch dates

---

### 9. **Header & Navigation** (`header.php`)
**Purpose**: Persistent navigation and branding across all pages

**Features**:
- **Sticky Header**: Remains fixed at top during scrolling
- **Multi-role Navigation**: Different menus for customers, associates, admins
- **Responsive Design**: Mobile sidebar with hamburger menu
- **Premium Booking Modal**: "Book Now" button with modal form
- **Brand Colors**: Orange (#ff6600) and Navy (#0A1D37)
- **Accessibility**: Bootstrap 5 compliance

---

### 10. **Footer** (`footer.php`)
**Purpose**: Consistent footer information and links

**Features**:
- Company information
- Links to policy pages (privacy, terms, return policy)
- Contact information
- Legal compliance links

---

## Data Flow Diagrams (DFDs)

### Level 0 DFD (Context Diagram)

```mermaid
graph TB
    Customer["👥 Customer"]
    Associate["👔 Associate/Sales Rep"]
    Admin["🔐 Super Admin"]
    System["🏢 Amitabh Builders<br/>System"]
    Database[(Database)]
    EmailService["📧 Email Service<br/>SMTP"]

    Customer <-->|Browse Projects<br/>Submit Booking<br/>View Dashboard| System
    Associate <-->|Manage Leads<br/>Submit KYC<br/>Track Bookings| System
    Admin <-->|Verify KYC<br/>Manage Users<br/>View Reports| System
    System <-->|Read/Write<br/>Data| Database
    System <-->|Send OTP<br/>Notifications| EmailService
```

---

### Level 1 DFD (Major Processes)

```mermaid
graph TB
    User["User<br/>Customer/Associate/Admin"]
    
    subgraph "Amitabh Builders System"
        Auth["1.0<br/>User Authentication"]
        ProjectMgmt["2.0<br/>Project Viewing<br/>& Plot Mapping"]
        KYCProcess["3.0<br/>KYC Verification<br/>& Document Handling"]
        BookingProcess["4.0<br/>Quote & Booking<br/>Processing"]
        AdminDash["5.0<br/>Admin Dashboard<br/>& Reporting"]
    end
    
    Database[(Database)]
    EmailService["Email Service"]
    
    User -->|Credentials| Auth
    Auth -->|Session Token| ProjectMgmt
    Auth -->|Verified| KYCProcess
    Auth -->|Admin Access| AdminDash
    
    ProjectMgmt -->|Plot Data| Database
    KYCProcess -->|Document Files| Database
    BookingProcess -->|Booking Data| Database
    AdminDash -->|Reports| Database
    
    KYCProcess -->|OTP/Notifications| EmailService
    BookingProcess -->|Confirmation| EmailService
```

---

### Level 2 DFD (Associate Login & KYC Flow - Most Complex Process)

```mermaid
graph TD
    Start["Associate Visits<br/>login.php"]
    
    Start --> EnterCred["📝 Enter ID &<br/>Password"]
    
    EnterCred --> ValidateCred["1.1 Validate<br/>Credentials"]
    
    ValidateCred --> CredsValid{Credentials<br/>Valid?}
    CredsValid -->|No| ErrorMsg["❌ Show Error<br/>Invalid ID/Password"]
    ErrorMsg --> End1["End - Return to Login"]
    
    CredsValid -->|Yes| CheckKYC["1.2 Check KYC Status<br/>Query tbl_regist<br/>for aadhar_number"]
    
    CheckKYC --> KYCExists{Aadhaar<br/>in DB?}
    
    KYCExists -->|Yes| LoginSuccess["✅ Login Successful<br/>Set Session Variables"]
    LoginSuccess --> SetSession["1.3 Store in Session:<br/>sponsor_id<br/>sponsor_name<br/>status"]
    SetSession --> Redirect1["Redirect to<br/>UI/Associate/Default.php"]
    
    KYCExists -->|No| KYCModal["1.4 Show KYC Modal"]
    KYCModal --> KYCForm["📋 KYC Form:<br/>- Sponsor ID<br/>- Aadhaar (12 digits)<br/>- Address Proof Files"]
    
    KYCForm --> FileUpload["1.5 File Upload<br/>Processing"]
    FileUpload --> ValidateFiles["1.6 Validate Files:<br/>- Type: PDF/JPEG/PNG<br/>- Size Check<br/>- Error Check"]
    
    ValidateFiles --> FilesValid{Files<br/>Valid?}
    FilesValid -->|No| FileError["❌ Upload Failed<br/>Show Error Message"]
    FileError --> KYCForm
    
    FilesValid -->|Yes| ProcessFiles["1.7 Process Files:<br/>- Rename: timestamp_name<br/>- Move to uploads/"]
    ProcessFiles --> SaveDB["1.8 Save to Database"]
    SaveDB --> UpdateKYC["INSERT tbl_kyc:<br/>(sponsor_id,<br/>address_proof_file)"]
    SaveDB --> UpdateRegist["UPDATE tbl_regist:<br/>SET aadhar_number = ?<br/>WHERE mem_sid = ?"]
    
    UpdateKYC --> ClearSession["1.9 Clear KYC Session<br/>unset KYC_required"]
    UpdateRegist --> ClearSession
    ClearSession --> Success["✅ KYC Submitted<br/>Successfully"]
    Success --> Redirect2["Redirect to login.php<br/>for Re-authentication"]
    
    Redirect1 --> End2["End - Associate Dashboard"]
    Redirect2 --> End3["End - Login Page"]
```

---

### Level 2 DFD (Customer Plot Selection to Booking Flow)

```mermaid
graph TD
    Start["Customer Visits<br/>Website"]
    
    Start --> Login["1.0 Login<br/>Customer_Login.php"]
    Login --> Dashboard["2.0 Access Dashboard<br/>UI/CustomerP/index.php"]
    
    Dashboard --> BrowseProjects["3.0 Browse Projects<br/>running_projects.php<br/>upcoming_projects.php"]
    
    BrowseProjects --> ViewProjects["Show Projects:<br/>- Location<br/>- Status<br/>- Launch Date"]
    
    ViewProjects --> SelectProject["Select Specific<br/>Project"]
    SelectProject --> ViewPlots["4.0 View Plot Map<br/>plotmap.php"]
    
    ViewPlots --> PlotDisplay["Interactive Map:<br/>- Zoom/Pan<br/>- Plot Details<br/>- Availability<br/>- Size & Price"]
    
    PlotDisplay --> SelectPlot["Customer Selects<br/>Plot"]
    SelectPlot --> PlotSelected["Plot Data:<br/>- Plot ID<br/>- Size<br/>- Base Price<br/>- Phase"]
    
    PlotSelected --> GetQuote["5.0 Generate Quote<br/>getquote.php"]
    
    GetQuote --> QuoteCalc["Calculate Quote:<br/>- Base Price<br/>- Taxes<br/>- Discounts<br/>- Total Cost"]
    
    QuoteCalc --> DisplayQuote["Display Quote<br/>to Customer"]
    
    DisplayQuote --> Decision{Proceed<br/>to Booking?}
    
    Decision -->|No| SaveDraft["Save as Draft<br/>End Session"]
    Decision -->|Yes| BookingForm["6.0 Booking Form<br/>submit_booking.php"]
    
    BookingForm --> FillForm["Form Fields:<br/>- Full Name<br/>- Mobile<br/>- Email<br/>- Address<br/>- Message/Notes"]
    
    FillForm --> Validate["7.0 Validate Input:<br/>- Email format<br/>- Phone format<br/>- Required fields"]
    
    Validate --> ValidOk{Validation<br/>OK?}
    
    ValidOk -->|No| ValidationErr["❌ Show Errors<br/>Highlight Fields"]
    ValidationErr --> FillForm
    
    ValidOk -->|Yes| InsertDB["8.0 Insert into DB<br/>INSERT bookings_request:<br/>(full_name, mobile_no,<br/>email, address, message)"]
    
    InsertDB --> SendConfirm["9.0 Send Confirmation<br/>Email to Customer"]
    SendConfirm --> Success["✅ Booking Submitted<br/>Confirmation Sent"]
    
    Success --> Notify["10.0 Notify Associate<br/>Associate receives<br/>lead notification"]
    Notify --> End["End - Follow-up<br/>by Associate"]
    
    SaveDraft --> End2["End - Session Saved"]
```

---

### Level 2 DFD (Super Admin OTP Login Flow)

```mermaid
graph TD
    Start["Admin Visits<br/>superadminlogin.php"]
    
    Start --> LoginForm["📝 Super Admin<br/>Login Form"]
    LoginForm --> EnterCreds["Enter ID &<br/>Password"]
    
    EnterCreds --> ValidateCreds["1.0 Validate Credentials<br/>Query tbl_hire:<br/>WHERE sponsor_id = ?<br/>AND super_admin_pass = ?<br/>AND status = 'active'"]
    
    ValidateCreds --> CredsOk{Credentials<br/>Valid & Active?}
    
    CredsOk -->|No| CredsError["❌ Error:<br/>Invalid credentials<br/>or inactive account"]
    CredsError --> End1["End - Return to Login"]
    
    CredsOk -->|Yes| GenOTP["2.0 Generate OTP<br/>otp = rand(100000,999999)"]
    
    GenOTP --> StoreOTP["3.0 Store OTP<br/>UPDATE tbl_hire SET:<br/>otp = ?,<br/>otp_created_at = NOW()"]
    
    StoreOTP --> StoreSession["4.0 Store Temp Session<br/>temp_sponsor_id<br/>temp_sponsor_name<br/>role = superadmin"]
    
    StoreSession --> SendEmail["5.0 Send OTP Email<br/>Via PHPMailer SMTP"]
    SendEmail --> EmailCheck{Email<br/>Sent?}
    
    EmailCheck -->|No| EmailError["❌ Failed to send OTP<br/>Show error message"]
    EmailError --> End2["End - Error"]
    
    EmailCheck -->|Yes| OTPForm["6.0 Display OTP Form<br/>Countdown Timer<br/>5 minutes"]
    
    OTPForm --> EnterOTP["User Enters<br/>OTP"]
    
    EnterOTP --> VerifyOTP["7.0 Verify OTP<br/>Query tbl_hire:<br/>WHERE sponsor_id = ?<br/>AND otp = ?"]
    
    VerifyOTP --> OTPValid{OTP Valid<br/>& In Time?}
    
    OTPValid -->|Expired| ExpireOTP["❌ OTP Expired<br/>Show error<br/>Prompt resend"]
    ExpireOTP --> ClearExpired["8.0 Clear Expired OTP<br/>UPDATE tbl_hire<br/>SET otp = NULL"]
    ClearExpired --> OTPForm
    
    OTPValid -->|Wrong| WrongOTP["❌ Invalid OTP<br/>Show error<br/>Allow retry"]
    WrongOTP --> OTPForm
    
    OTPValid -->|Yes| OTPSuccess["✅ OTP Verified"]
    
    OTPSuccess --> ClearOTP["9.0 Clear OTP from DB<br/>UPDATE tbl_hire<br/>SET otp = NULL,<br/>otp_created_at = NULL"]
    
    ClearOTP --> SetSession["10.0 Set Session:<br/>sponsor_id<br/>sponsor_name<br/>status<br/>role = superadmin"]
    
    SetSession --> RememberMe{Remember<br/>Me Checked?}
    
    RememberMe -->|Yes| SetCookie["11.0 Set Cookie<br/>30 days expiry<br/>sponsor_login data"]
    RememberMe -->|No| ClearCookie["Clear Cookie"]
    
    SetCookie --> Success["✅ Login Successful"]
    ClearCookie --> Success
    
    Success --> ShowSuccess["12.0 Show Success<br/>Redirect Page"]
    ShowSuccess --> Redirect["Refresh to:<br/>UI/superadmin/dashboard.php"]
    Redirect --> End3["End - Admin Dashboard"]
```

---

## Database Schema Overview

### Core Tables

#### `tbl_hire` (Associates & Admin)
```sql
sponsor_id        VARCHAR(50) PRIMARY KEY
sponsor_pass      VARCHAR(255)
super_admin_pass  VARCHAR(255)
s_name            VARCHAR(100)
status            ENUM('active', 'inactive')
otp               VARCHAR(6)
otp_created_at    TIMESTAMP
```

#### `customer_details` (Customers)
```sql
customer_id       VARCHAR(50) PRIMARY KEY
password          VARCHAR(255)
name              VARCHAR(100)
email             VARCHAR(100)
phone             VARCHAR(15)
created_at        TIMESTAMP
```

#### `tbl_regist` (Registration Data)
```sql
mem_sid           VARCHAR(50) PRIMARY KEY
aadhar_number     VARCHAR(12)
created_at        TIMESTAMP
```

#### `tbl_kyc` (KYC Records)
```sql
kyc_id            INT PRIMARY KEY AUTO_INCREMENT
sponsor_id        VARCHAR(50) FOREIGN KEY
address_proof_file VARCHAR(500)  -- Comma-separated file paths
submitted_at      TIMESTAMP
verified_at       TIMESTAMP
status            ENUM('pending', 'approved', 'rejected')
```

#### `bookings_request` (Booking Inquiries)
```sql
booking_id        INT PRIMARY KEY AUTO_INCREMENT
full_name         VARCHAR(100)
mobile_no         VARCHAR(15)
email             VARCHAR(100)
address           VARCHAR(255)
message           TEXT
plot_id           INT (optional)
created_at        TIMESTAMP
status            ENUM('pending', 'contacted', 'closed')
```

---

## Security & Authentication

### 1. **Password Management**
- ⚠️ **Current State**: Plaintext storage (CRITICAL ISSUE)
- ✅ **Recommended**: Use `password_hash()` and `password_verify()`

### 2. **Session Management**
```php
session_start();
$_SESSION['sponsor_id'] = $row['sponsor_id'];
$_SESSION['role'] = 'associate'; // or 'superadmin'
```

### 3. **OTP Security** (Super Admin)
- 6-digit random OTP: `rand(100000, 999999)`
- Expiration: 5 minutes from generation
- Email delivery via PHPMailer (SMTP)
- Automatic clearance on timeout or use

### 4. **SQL Injection Prevention**
- **Prepared Statements Used**: PDO parameterized queries
```php
$stmt = $pdo->prepare("SELECT * FROM tbl_hire WHERE sponsor_id = ? AND sponsor_pass = ?");
$stmt->execute([$sponsorid, $sponsorpass]);
```

### 5. **File Upload Security** (KYC Module)
- Allowed types: PDF, JPEG, PNG
- File renaming: `time() . "_" . basename()`
- Server-side type validation
- Upload directory: `UI/admin/member_document/`

### 6. **Input Validation**
```php
// Email validation
filter_var($email, FILTER_VALIDATE_EMAIL)

// Phone validation
preg_match('/^[0-9+\-\s()]{10,15}$/', $mobile_no)

// Aadhaar validation (pattern)
pattern="[0-9]{12}"
```

---

## Deployment & Configuration

### Required Environment
- **PHP**: 7.0+ (uses PDO, PHPMailer)
- **MySQL/MariaDB**: 5.7+
- **Web Server**: Apache (with .htaccess support)
- **Extensions**: PDO MySQL, SMTP support

### Configuration Files
- `connectdb.php`: Database credentials (DSN encoded)
- `superadminlogin.php`: Email credentials (PHPMailer)

### Directory Permissions
```bash
uploads/                 → 755 (read/write)
UI/admin/member_document/ → 755 (for KYC files)
```

---

## Future Enhancements

1. **Password Security**: Implement bcrypt hashing
2. **Two-Factor Authentication**: SMS-based OTP for all users
3. **API Layer**: RESTful API for mobile app integration
4. **Payment Gateway**: Integrate Razorpay/PayPal for online transactions
5. **Advanced Reporting**: Analytics dashboard for management
6. **CRM Integration**: Sync with external CRM systems
7. **Document Management**: Digital signature integration
8. **Notification System**: WhatsApp/SMS notifications for bookings

---

**Last Updated**: June 2026  
**Developed By**: Amitabh Builders & Developers  
**Status**: Production Ready (with security recommendations)
