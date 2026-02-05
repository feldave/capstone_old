<?php
// ReportMessagesEmployee.php
session_start();
if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

// Initialize or update last activity time
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
}

// Session timeout check (30 minutes)
if (time() - $_SESSION['last_activity'] > 1800) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit();
}

$_SESSION['last_activity'] = time(); // Update session activity
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Messages</title>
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
        
        /* Content Area */
        .content {
            padding: 30px;
            background-color: #f9f9f9;
            flex: 1;
        }
        
        h1 {
            color: var(--secondary-color);
            margin-bottom: 30px;
            text-align: center;
            font-size: 2rem;
        }
        
        /* Report Form Styles */
        .report-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }
        
        .report-card:hover {
            box-shadow: var(--hover-shadow);
        }
        
        .report-card h2 {
            color: var(--secondary-color);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .report-card h2 i {
            color: var(--primary-color);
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
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background-color: #f9f9f9;
            transition: border-color 0.3s;
            font-size: 1rem;
        }
        
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(46, 204, 113, 0.2);
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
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
        
        /* Previous Reports Section */
        .previous-reports {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
        }
        
        .previous-reports h2 {
            color: var(--secondary-color);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .previous-reports h2 i {
            color: var(--primary-color);
        }
        
        .report-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s;
        }
        
        .report-item:last-child {
            border-bottom: none;
        }
        
        .report-item:hover {
            background-color: #f9f9f9;
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .report-type {
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .report-date {
            color: var(--light-text);
            font-size: 0.9rem;
        }
        
        .report-content {
            color: var(--text-color);
            line-height: 1.5;
        }
        
        .report-status {
            margin-top: 10px;
            font-size: 0.9rem;
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            background-color: #f0f0f0;
            color: var(--light-text);
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-resolved {
            background-color: #d4edda;
            color: #155724;
        }
        
        /* Footer */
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
            
            .report-header {
                flex-direction: column;
                gap: 5px;
            }
        }
        
        @media (max-width: 480px) {
            .content {
                padding: 15px;
            }
            
            .report-card, .previous-reports {
                padding: 15px;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="/Capstone/Icons/logo.png" alt="Logo" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
            <h2>Cogon Paro</h2>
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
                <div class="time" id="time">Time: --:--:--</div>
            </div>
        </header>

        <div class="content">
            <h1>Employee Reports & Messages</h1>
            
            <!-- Report Form -->
            <div class="report-card">
                <h2><i class="fas fa-comment-alt"></i> Submit a New Report</h2>
                <form id="reportForm" action="submit_report.php" method="POST">
                    <div class="form-group">
                        <label for="reportType">Report Type:</label>
                        <select id="reportType" name="reportType" required>
                            <option value="">-- Select Report Type --</option>
                            <option value="payroll">Payroll Issue</option>
                            <option value="attendance">Attendance Correction</option>
                            <option value="technical">Technical Problem</option>
                            <option value="suggestion">Suggestion</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="reportMessage">Your Message:</label>
                        <textarea id="reportMessage" name="reportMessage" placeholder="Please describe your issue or message in detail..." required></textarea>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-paper-plane"></i> Submit Report
                    </button>
                </form>
            </div>
            
            <!-- Previous Reports Section -->
            <div class="previous-reports">
                <h2><i class="fas fa-history"></i> Your Previous Reports</h2>
                
                <!-- This section would typically be populated from a database -->
                <div class="report-item">
                    <div class="report-header">
                        <span class="report-type">Payroll Issue</span>
                        <span class="report-date">2023-11-15</span>
                    </div>
                    <div class="report-content">
                        My overtime hours for last week were not included in my payroll calculation.
                    </div>
                    <span class="report-status status-resolved">Resolved</span>
                </div>
                
                <div class="report-item">
                    <div class="report-header">
                        <span class="report-type">Attendance Correction</span>
                        <span class="report-date">2023-11-10</span>
                    </div>
                    <div class="report-content">
                        I was present on November 8th but it shows as absent in the system.
                    </div>
                    <span class="report-status status-pending">Pending</span>
                </div>
                
                <div class="report-item">
                    <div class="report-header">
                        <span class="report-type">Technical Problem</span>
                        <span class="report-date">2023-10-28</span>
                    </div>
                    <div class="report-content">
                        Unable to access the time clock system from my workstation.
                    </div>
                    <span class="report-status status-resolved">Resolved</span>
                </div>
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
        
        // Initialize time immediately
        updateTime();
        
        // Update time every second
        setInterval(updateTime, 1000);
        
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
            
            // Form submission handling
            const reportForm = document.getElementById('reportForm');
            if (reportForm) {
                reportForm.addEventListener('submit', function(e) {
                    // In a real application, this would submit to the server
                    // For now, we'll just show an alert
                    e.preventDefault();
                    const reportType = document.getElementById('reportType').value;
                    const reportMessage = document.getElementById('reportMessage').value;
                    
                    if (reportType && reportMessage) {
                        alert('Your report has been submitted successfully!');
                        this.reset();
                    } else {
                        alert('Please fill in all required fields.');
                    }
                });
            }
        });
    </script>
</body>
</html>