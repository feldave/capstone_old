<?php
// EmployeeDashboard.php
session_start();
if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

// Include database connection
require 'config.php';

// Get employee number from session
$employee_number = $_SESSION['id'];

// Query to get days worked from attendance table
$sql = "SELECT COUNT(*) as days_present 
        FROM attendance 
        WHERE employee_number = ? 
        AND time_in IS NOT NULL 
        AND time_out IS NOT NULL";

// Prepare and execute the statement
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $employee_number);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$days_present = $row['days_present'];

// Get unread messages count (placeholder - replace with actual query)
$unread_messages = 3; // This should be replaced with a query to count actual unread messages

// Close database connections
$stmt->close();
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-color: #2ecc71;
            --secondary-color: #27ae60;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --text-color: #333;
            --light-text: #7f8c8d;
            --card-shadow: 0 4px 8px rgba(0,0,0,0.1);
            --hover-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: #f0f0f0;
            color: #333;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
            position: fixed;
            height: 100%;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
        }
        
        .logo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }
        
        .menu, .footer-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .menu {
            flex-grow: 1;
        }
        
        .menu li, .footer-menu li {
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        .menu a, .footer-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .menu a:hover, .footer-menu a:hover {
            background-color: rgba(0,0,0,0.05);
            color: var(--primary-color);
            padding-left: 25px;
        }
        
        .menu a i, .footer-menu a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        
        .footer-menu {
            margin-top: auto;
            border-top: 1px solid rgba(0,0,0,0.1);
        }
        
        /* Dropdown Styles */
        .dropdown {
            position: relative;
        }
        
        .dropdown > a::after {
            content: '\f078';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            margin-left: auto;
            font-size: 12px;
            transition: transform 0.3s;
        }
        
        .dropdown.active > a::after {
            transform: rotate(180deg);
        }
        
        .dropdown-content {
            display: none;
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        .dropdown-content a {
            padding-left: 50px;
            font-size: 14px;
        }
        
        .dropdown.active .dropdown-content {
            display: block;
        }
        
        /* Main Content */
        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin-left: 250px;
            width: calc(100% - 250px);
        }
        
        header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .employee-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .employee-photo {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
        }
        
        .employee-details {
            display: flex;
            flex-direction: column;
        }
        
        .employee-name {
            font-weight: 600;
            color: white;
        }
        
        .employee-id {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .time {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .notification-icon {
            position: relative;
            cursor: pointer;
        }
        
        .notification-icon i {
            font-size: 1.2rem;
            color: white;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--accent-color);
            color: white;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        /* Content Area */
        .content {
            padding: 30px;
            background-color: #f9f9f9;
            flex: 1;
        }
        
        .welcome-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .welcome-section::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: -80px;
            width: 250px;
            height: 250px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .welcome-section h1 {
            margin-bottom: 10px;
            font-size: 2.2rem;
            position: relative;
            z-index: 1;
        }
        
        .welcome-section p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .date-display {
            margin-top: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
        }
        
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-card h3 {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: var(--light-text);
            font-weight: 500;
        }
        
        .stat-card p {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .stat-card .progress-info {
            margin-top: 15px;
            font-size: 0.9rem;
            color: var(--light-text);
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
        }
        
        .dashboard-card h2 {
            color: var(--secondary-color);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .dashboard-card h2 i {
            color: var(--primary-color);
        }
        
        .announcement-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s;
            cursor: pointer;
        }
        
        .announcement-item:hover {
            background-color: #f9f9f9;
        }
        
        .announcement-item:last-child {
            border-bottom: none;
        }
        
        .announcement-title {
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .announcement-title i {
            color: var(--primary-color);
            font-size: 0.9rem;
        }
        
        .announcement-content {
            margin-bottom: 8px;
            color: var(--text-color);
            line-height: 1.5;
        }
        
        .announcement-date {
            font-size: 0.85rem;
            color: var(--light-text);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Days Worked Info */
        .days-worked-info {
            background-color: #e8f4fc;
            border-left: 4px solid var(--primary-color);
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
        }
        
        .days-worked-info h3 {
            color: var(--secondary-color);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .days-worked-info p {
            margin: 8px 0;
            color: #555;
            line-height: 1.6;
        }
        
        .days-worked-info a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            display: inline-block;
            margin-top: 10px;
        }
        
        .days-worked-info a:hover {
            text-decoration: underline;
        }
        
        /* Profile Form */
        .profile-form {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-top: 30px;
        }
        
        .profile-form h2 {
            color: var(--secondary-color);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background-color: #f9f9f9;
            transition: border-color 0.3s;
        }
        
        .form-group input[type="file"]:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        
        .btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        footer {
            background-color: var(--primary-color);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: auto;
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
                overflow: hidden;
            }
            
            .sidebar-header h2, .menu a span, .footer-menu a span {
                display: none;
            }
            
            .menu a, .footer-menu a {
                justify-content: center;
                padding: 15px;
            }
            
            .menu a i, .footer-menu a i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .dropdown > a::after {
                display: none;
            }
            
            .dropdown-content {
                display: none !important;
            }
            
            .main-content {
                margin-left: 70px;
                width: calc(100% - 70px);
            }
            
            .content {
                padding: 20px;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
                padding: 15px 20px;
            }
            
            .header-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .welcome-section h1 {
                font-size: 1.8rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .content {
                padding: 15px;
            }
            
            .welcome-section {
                padding: 20px;
            }
            
            .dashboard-card, .profile-form {
                padding: 20px;
            }
            
            .employee-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="/Capstone/Icons/logo.png" alt="Logo" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
            <h2>Cogon Pardo</h2>
        </div>
        <hr>
        <ul class="menu">
            <li><a href="EmployeeDashboard.php"><i class="fas fa-home"></i> <span>HOME</span></a></li>
            <li class="dropdown">
                <a href="#"><i class="fas fa-money-check-alt"></i> <span>PAYROLL</span></a>
                <div class="dropdown-content">
                    <a href="PayStub.php"><i class="fas fa-file-invoice-dollar"></i> <span>Pay Stub</span></a>
                    <a href="DetailedPayroll.php"><i class="fas fa-list-alt"></i> <span>Detailed Payroll</span></a>
                </div>
            </li>
            <li><a href="ReportMessagesEmployee.php"><i class="fas fa-file-alt"></i> <span>REPORT</span></a></li>
        </ul>
        <ul class="footer-menu">
            <li><a href="#"><i class="fas fa-cog"></i> <span>SETTING</span></a></li>
            <li><a href="ChangeEmployeePassword.php"><i class="fas fa-lock"></i> <span>CHANGE PASSWORD</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>LOGOUT</span></a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <div class="employee-info">
                <img src="<?php echo isset($_SESSION['profile_pic']) && !empty($_SESSION['profile_pic']) ? $_SESSION['profile_pic'] : 'uploads/default-image.jpg'; ?>" alt="Employee Photo" class="employee-photo">
                <div class="employee-details">
                    <span class="employee-name"><?php echo htmlspecialchars($_SESSION['user']); ?></span>
                    <span class="employee-id">ID: <?php echo htmlspecialchars($_SESSION['id']); ?></span>
                </div>
            </div>
            <div class="header-right">
                <div class="notification-icon">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge"><?php echo $unread_messages; ?></span>
                </div>
                <div class="time" id="time">Time: --:--:--</div>
            </div>
        </header>

        <div class="content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['user']); ?>!</h1>
                <p>Here's an overview of your activity and important updates.</p>
                <div class="date-display">
                    <i class="fas fa-calendar-alt"></i>
                    <span id="current-date">Loading date...</span>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-calendar-check"></i>
                    <h3>Days Worked This Month</h3>
                    <p><?php echo $days_present; ?></p>
                    <div class="progress-info">Based on attendance records</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-envelope"></i>
                    <h3>Unread Messages</h3>
                    <p><?php echo $unread_messages; ?></p>
                    <div class="progress-info">From HR and Management</div>
                </div>
            </div>
            
            <!-- Days Worked Information -->
            <div class="days-worked-info">
                <h3><i class="fas fa-info-circle"></i> About Days Worked Calculation</h3>
                <p>Your "Days Worked This Month" count is based on your attendance records where you have both a clock-in and clock-out time.</p>
                <p>For detailed information, visit the <a href="PayStub.php">Pay Stub</a> page.</p>
            </div>
            
            <!-- Dashboard Content Grid -->
            <div class="dashboard-grid">
                <!-- Announcements Card -->
                <div class="dashboard-card">
                    <h2><i class="fas fa-bullhorn"></i> Announcements</h2>
                    <div class="announcement-item">
                        <div class="announcement-title"><i class="fas fa-flag"></i> Holiday Schedule</div>
                        <div class="announcement-content">Office will be closed on November 28-29 for Thanksgiving.</div>
                        <div class="announcement-date"><i class="far fa-clock"></i> Posted on: 2023-11-20</div>
                    </div>
                    <div class="announcement-item">
                        <div class="announcement-title"><i class="fas fa-gift"></i> New Benefits Portal</div>
                        <div class="announcement-content">The new benefits portal is now available. Please update your information.</div>
                        <div class="announcement-date"><i class="far fa-clock"></i> Posted on: 2023-11-15</div>
                    </div>
                    <div class="announcement-item">
                        <div class="announcement-title"><i class="fas fa-party-horn"></i> Year-End Party</div>
                        <div class="announcement-content">Save the date for our annual year-end party on December 15.</div>
                        <div class="announcement-date"><i class="far fa-clock"></i> Posted on: 2023-11-10</div>
                    </div>
                </div>
                
                <!-- Upcoming Events Card -->
                <div class="dashboard-card">
                    <h2><i class="fas fa-calendar-day"></i> Upcoming Events</h2>
                    <div class="announcement-item">
                        <div class="announcement-title"><i class="fas fa-briefcase"></i> Performance Review</div>
                        <div class="announcement-content">Scheduled for next Monday at 10:00 AM with your manager.</div>
                        <div class="announcement-date"><i class="far fa-clock"></i> Date: 2023-11-27</div>
                    </div>
                    <div class="announcement-item">
                        <div class="announcement-title"><i class="fas fa-users"></i> Team Meeting</div>
                        <div class="announcement-content">Weekly team meeting this Friday at 9:00 AM in Conference Room B.</div>
                        <div class="announcement-date"><i class="far fa-clock"></i> Date: 2023-11-24</div>
                    </div>
                    <div class="announcement-item">
                        <div class="announcement-title"><i class="fas fa-graduation-cap"></i> Training Workshop</div>
                        <div class="announcement-content">Advanced skills training next month. Please confirm your attendance.</div>
                        <div class="announcement-date"><i class="far fa-clock"></i> Date: 2023-12-05</div>
                    </div>
                </div>
            </div>
            
            <!-- Profile Picture Upload Form -->
            <div class="profile-form">
                <h2><i class="fas fa-user-circle"></i> Update Profile Picture</h2>
                <form action="upload_profile_pic.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="profile_pic">Select an image to upload (JPG, PNG, max 2MB):</label>
                        <input type="file" name="profile_pic" id="profile_pic" accept="image/jpeg, image/png" required>
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-upload"></i> Upload Picture</button>
                </form>
            </div>
        </div>

        <!-- Footer -->
        <footer>
            <span>COPYRIGHT © CEC - Payroll Management System, All Rights Reserved.</span>
        </footer>
    </div>

    <!-- JavaScript for interactive elements -->
    <script>
        // Real-time clock function
        function updateTime() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('time').textContent = `Time: ${hours}:${minutes}:${seconds}`;
        }
        
        // Update date display
        function updateDate() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('current-date').textContent = now.toLocaleDateString('en-US', options);
        }
        
        // Dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            const dropdowns = document.querySelectorAll('.dropdown');
            
            dropdowns.forEach(dropdown => {
                // Handle dropdown toggle
                const dropdownLink = dropdown.querySelector('a');
                dropdownLink.addEventListener('click', function(e) {
                    if (window.innerWidth > 992) {
                        e.preventDefault();
                        dropdown.classList.toggle('active');
                    }
                });
                
                // Make dropdown content links clickable
                const dropdownContentLinks = dropdown.querySelectorAll('.dropdown-content a');
                dropdownContentLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        // Allow navigation to the href
                        e.stopPropagation();
                    });
                });
            });
            
            // Initialize time and date immediately
            updateTime();
            updateDate();
            
            // Update time every second
            setInterval(updateTime, 1000);
            
            // Notification click handler
            const notificationIcon = document.querySelector('.notification-icon');
            if (notificationIcon) {
                notificationIcon.addEventListener('click', function() {
                    alert('You have ' + <?php echo $unread_messages; ?> + ' unread notifications');
                });
            }
            
            // File input validation
            const fileInput = document.getElementById('profile_pic');
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        // Check file size (max 2MB)
                        if (file.size > 2 * 1024 * 1024) {
                            alert('File size must be less than 2MB');
                            this.value = '';
                            return;
                        }
                        
                        // Check file type
                        const validTypes = ['image/jpeg', 'image/png'];
                        if (!validTypes.includes(file.type)) {
                            alert('Please select a JPEG or PNG image');
                            this.value = '';
                            return;
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>