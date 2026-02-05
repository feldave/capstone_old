<?php
// DetailedPayroll.php
session_start();
require 'config.php';

// Enhanced session validation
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

// Validate employee number
$employee_number = $_SESSION['id'];
if (!preg_match('/^[a-zA-Z0-9]+$/', $employee_number)) {
    die("Invalid employee number format");
}

// Get current month and year for filtering
$current_month = date('m');
$current_year = date('Y');

// First, get employee's basic pay and fixed deductions
$emp_sql = "SELECT basic_pay, sss, pag_ibig, philhealth, other_deduction FROM employees WHERE employee_number = ?";
$emp_stmt = $mysqli->prepare($emp_sql);
$emp_stmt->bind_param("s", $employee_number);
$emp_stmt->execute();
$emp_result = $emp_stmt->get_result();

if ($emp_row = $emp_result->fetch_assoc()) {
    $basic_pay = $emp_row['basic_pay'];
    $sss_deduction = $emp_row['sss'];
    $pag_ibig_deduction = $emp_row['pag_ibig'];
    $philhealth_deduction = $emp_row['philhealth'];
    $other_deduction = $emp_row['other_deduction'];
} else {
    // Default values if employee not found
    $basic_pay = 0;
    $sss_deduction = $pag_ibig_deduction = $philhealth_deduction = $other_deduction = 0;
}
$emp_stmt->close();

// Get attendance records for the current month
$sql = "SELECT a.date, a.time_in, a.time_out, a.status
        FROM attendance a
        WHERE a.employee_number = ? 
          AND MONTH(a.date) = ?
          AND YEAR(a.date) = ?
          AND a.time_in IS NOT NULL 
          AND a.time_out IS NOT NULL
        ORDER BY a.date";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("sii", $employee_number, $current_month, $current_year);
$stmt->execute();
$result = $stmt->get_result();

// Function to calculate hours worked
function get_hours_worked($time_in, $time_out) {
    if (empty($time_in) || empty($time_out)) {
        return 0;
    }
    
    try {
        $in = new DateTime($time_in);
        $out = new DateTime($time_out);
        
        if ($out < $in) {
            return 0; // Invalid time range
        }
        
        $interval = $out->diff($in);
        return $interval->h + ($interval->i / 60); // Returns hours as decimal
    } catch (Exception $e) {
        return 0;
    }
}

// Function to calculate late minutes
function calculate_late_minutes($time_in, $scheduled_time = '09:00:00') {
    if (empty($time_in)) {
        return 0;
    }
    
    try {
        $in = new DateTime($time_in);
        $scheduled = new DateTime($scheduled_time);
        
        if ($in > $scheduled) {
            $diff = $in->diff($scheduled);
            return ($diff->h * 60) + $diff->i; // Return late minutes
        }
        return 0;
    } catch (Exception $e) {
        return 0;
    }
}

// FIXED: Function to calculate overtime - ₱50 ONLY FOR FULL OVERTIME HOURS (beyond 8 hours)
function calculate_overtime($hours_worked) {
    if ($hours_worked > 9) { // Must work at least 9 hours to get 1 full overtime hour
        $overtime_hours = floor($hours_worked - 8); // Only count full hours
        return $overtime_hours * 50;  // ₱50 for each full overtime hour
    }
    return 0;
}

// Function to calculate overtime hours
function get_overtime_hours($hours_worked) {
    if ($hours_worked > 9) { // Must work at least 9 hours to get 1 full overtime hour
        return floor($hours_worked - 8); // Only count full hours
    }
    return 0;
}

// FIXED: Function to calculate undertime deduction (3% per hour for late time, starts after 15 minutes)
function calculate_undertime($time_in, $basic_pay) {
    $late_minutes = calculate_late_minutes($time_in);
    
    // Only count as late if more than 15 minutes
    if ($late_minutes <= 15) {
        return 0;
    }
    
    // Calculate late hours (convert minutes to hours, subtract the 15-minute grace period)
    $late_hours = ($late_minutes - 15) / 60;
    
    // Calculate hourly rate from basic pay (assuming 8 hours per day)
    $hourly_rate = $basic_pay / 8;
    
    // Calculate undertime deduction: 3% of the hourly rate for each late hour
    $undertime_deduction = ($hourly_rate * $late_hours) * 0.03;
    
    return $undertime_deduction;
}

// Function to calculate day's regular earnings
function calculate_regular_earnings($hours_worked, $basic_pay) {
    $regular_hours = min($hours_worked, 8); // Count up to 8 hours as regular
    $hourly_rate = $basic_pay / 8;
    return $regular_hours * $hourly_rate;
}

// Function to calculate day's total pay
function calculate_daily_total($hours_worked, $basic_pay, $time_in) {
    $regular_earnings = calculate_regular_earnings($hours_worked, $basic_pay);
    $overtime = calculate_overtime($hours_worked);
    $undertime = calculate_undertime($time_in, $basic_pay);
    
    return $regular_earnings + $overtime - $undertime;
}

// Initialize variables for summary
$total_regular_earnings = 0;
$total_overtime = 0;
$total_undertime = 0;
$total_gross = 0;
$days_present = 0;
$total_worked_hours = 0;
$total_regular_hours = 0;
$total_overtime_hours = 0;
$total_late_minutes = 0;
$late_days = 0;

// Pre-calculate summary values
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $hours_worked = get_hours_worked($row['time_in'], $row['time_out']);
        $total_worked_hours += $hours_worked;
        
        // Count as full day present if worked at least 4 hours
        if ($hours_worked >= 4) {
            $days_present++;
            $total_regular_hours += min($hours_worked, 8);
        }
        
        // Calculate overtime hours
        $overtime_hours = get_overtime_hours($hours_worked);
        $total_overtime_hours += $overtime_hours;
        
        // Calculate earnings and deductions
        $regular_earnings = calculate_regular_earnings($hours_worked, $basic_pay);
        $overtime = calculate_overtime($hours_worked);
        $undertime = calculate_undertime($row['time_in'], $basic_pay);
        $daily_total = calculate_daily_total($hours_worked, $basic_pay, $row['time_in']);
        
        // Update summary values
        $total_regular_earnings += $regular_earnings;
        $total_overtime += $overtime;
        $total_undertime += $undertime;
        $total_gross += $daily_total;
        
        // Calculate late minutes
        $late_minutes = calculate_late_minutes($row['time_in']);
        $total_late_minutes += $late_minutes;
        
        // Count late days (more than 15 minutes late)
        if ($late_minutes > 15) {
            $late_days++;
        }
    }
    
    // Reset result pointer to beginning for later display
    $result->data_seek(0);
}

// Calculate total deductions (including undertime)
$total_deductions = $sss_deduction + $pag_ibig_deduction + $philhealth_deduction + $other_deduction + $total_undertime;

// Net Pay = Gross Earnings - Deductions
$net_pay = $total_gross - $total_deductions;

// Get the current month name for display
$current_month_name = date('F');

// Calculate hourly rate for display
$hourly_rate = $basic_pay / 8;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Detailed Payroll</title>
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
        
        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
        }
        
        .card h3 {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: var(--light-text);
            font-weight: 500;
        }
        
        .card p {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .card.total p {
            color: var(--primary-color);
        }
        
        .warning-text {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .overtime-text {
            color: #27ae60;
            font-weight: bold;
        }
        
        /* Table Container */
        .table-container {
            background-color: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        tr:hover {
            background-color: #f1f8ff;
        }
        
        /* Action Buttons */
        .actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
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
        
        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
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
            
            .summary-cards {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            
            .summary-cards {
                grid-template-columns: 1fr;
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            table {
                min-width: 800px;
            }
            
            .actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .content {
                padding: 15px;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .card {
                padding: 15px;
            }
            
            .card p {
                font-size: 1.8rem;
            }
        }
        
        /* Print Styles */
        @media print {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            header, .actions, footer {
                display: none;
            }
            
            .content {
                padding: 0;
            }
            
            .card, .table-container {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            
            th {
                background-color: #f0f0f0 !important;
                color: #333 !important;
            }
        }
        
        .employee-summary {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .employee-summary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
        }
        
        .employee-summary h3 {
            color: var(--secondary-color);
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .employee-summary p {
            margin: 8px 0;
            display: flex;
            justify-content: space-between;
        }
        
        .employee-summary p strong {
            color: var(--secondary-color);
        }
        
        .line {
            height: 2px;
            background-color: #e0e0e0;
            margin: 30px 0;
            border-radius: 2px;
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
                <div class="time" id="time">Time: --:--:--</div>
            </div>
        </header>

        <div class="content">
            <h1>Detailed Payroll - <?php echo $current_month_name . ' ' . $current_year; ?></h1>
            
            <!-- Employee Summary -->
            <div class="employee-summary">
                <h3><i class="fas fa-user-circle"></i> Employee Summary</h3>
                <p><strong>Name:</strong> <span><?php echo htmlspecialchars($_SESSION['user']); ?></span></p>
                <p><strong>Employee ID:</strong> <span><?php echo htmlspecialchars($_SESSION['id']); ?></span></p>
                <p><strong>Pay Period:</strong> <span><?php echo $current_month_name . ' ' . $current_year; ?></span></p>
                <p><strong>Days Worked:</strong> <span><?php echo $days_present; ?> days</span></p>
                <p><strong>Total Hours:</strong> <span><?php echo number_format($total_worked_hours, 2); ?> hours</span></p>
                <p><strong>Regular Hours:</strong> <span><?php echo number_format($total_regular_hours, 2); ?> hours</span></p>
                <p><strong>Overtime Hours:</strong> <span class="overtime-text"><?php echo number_format($total_overtime_hours, 2); ?> hours</span></p>
                <p><strong>Late Days (>15min):</strong> <span class="warning-text"><?php echo $late_days; ?> days</span></p>
                <p><strong>Total Late Minutes:</strong> <span class="warning-text"><?php echo number_format($total_late_minutes, 0); ?> minutes</span></p>
            </div>

            <!-- Summary Cards -->
            <div class="summary-cards">
                <div class="card">
                    <h3>Regular Earnings</h3>
                    <p>₱<?php echo number_format($total_regular_earnings, 2); ?></p>
                </div>
                <div class="card">
                    <h3>Overtime Pay</h3>
                    <p class="overtime-text">₱<?php echo number_format($total_overtime, 2); ?></p>
                </div>
                <div class="card">
                    <h3>Late Deductions</h3>
                    <p class="warning-text">₱<?php echo number_format($total_undertime, 2); ?></p>
                </div>
                <div class="card">
                    <h3>Gross Earnings</h3>
                    <p>₱<?php echo number_format($total_gross, 2); ?></p>
                </div>
                <div class="card total">
                    <h3>Net Pay</h3>
                    <p>₱<?php echo number_format($net_pay, 2); ?></p>
                </div>
            </div>
            
            <!-- Payroll Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Hours Worked</th>
                            <th>Regular Hours</th>
                            <th>Overtime Hours</th>
                            <th>Late Minutes</th>
                            <th>Regular Pay</th>
                            <th>Overtime Pay</th>
                            <th>Late Deduction</th>
                            <th>Daily Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Loop through the attendance records and display the payroll
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $hours_worked = get_hours_worked($row['time_in'], $row['time_out']);
                                $regular_hours = min($hours_worked, 8);
                                $overtime_hours = get_overtime_hours($hours_worked);
                                $late_minutes = calculate_late_minutes($row['time_in']);
                                $regular_earnings = calculate_regular_earnings($hours_worked, $basic_pay);
                                $overtime = calculate_overtime($hours_worked);
                                $undertime = calculate_undertime($row['time_in'], $basic_pay);
                                $daily_total = calculate_daily_total($hours_worked, $basic_pay, $row['time_in']);
                                
                                // Format date safely
                                $formatted_date = !empty($row['date']) ? date('M j, Y', strtotime($row['date'])) : 'N/A';
                                
                                echo "<tr>
                                    <td>" . $formatted_date . "</td>
                                    <td>" . htmlspecialchars($row['time_in']) . "</td>
                                    <td>" . htmlspecialchars($row['time_out']) . "</td>
                                    <td>" . number_format($hours_worked, 2) . " hrs</td>
                                    <td>" . number_format($regular_hours, 2) . " hrs</td>
                                    <td class='overtime-text'>" . number_format($overtime_hours, 2) . " hrs</td>
                                    <td class='warning-text'>" . number_format($late_minutes, 0) . " min</td>
                                    <td>₱" . number_format($regular_earnings, 2) . "</td>
                                    <td class='overtime-text'>₱" . number_format($overtime, 2) . "</td>
                                    <td class='warning-text'>₱" . number_format($undertime, 2) . "</td>
                                    <td><strong>₱" . number_format($daily_total, 2) . "</strong></td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='11' style='text-align: center;'>No attendance records found for this period</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="line"></div>

            <!-- Deductions Summary -->
            <h2><i class="fas fa-minus-circle"></i> Monthly Deductions Summary</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>SSS</th>
                            <th>PAG-IBIG</th>
                            <th>PhilHealth</th>
                            <th>Late Deductions</th>
                            <th>Other Deductions</th>
                            <th>Total Deductions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>₱<?php echo number_format($sss_deduction, 2); ?></td>
                            <td>₱<?php echo number_format($pag_ibig_deduction, 2); ?></td>
                            <td>₱<?php echo number_format($philhealth_deduction, 2); ?></td>
                            <td class="warning-text">₱<?php echo number_format($total_undertime, 2); ?></td>
                            <td>₱<?php echo number_format($other_deduction, 2); ?></td>
                            <td><strong>₱<?php echo number_format($total_deductions, 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Action Buttons -->
            <div class="actions">
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Payroll
                </button>
                <button class="btn btn-success" onclick="downloadCSV()">
                    <i class="fas fa-download"></i> Export to CSV
                </button>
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
        });
        
        // CSV Export function
        function downloadCSV() {
            // Create CSV content
            let csv = 'Date,Time In,Time Out,Hours Worked,Regular Hours,Overtime Hours,Late Minutes,Regular Pay,Overtime Pay,Late Deduction,Daily Total\n';
            
            // Get all table rows
            const rows = document.querySelectorAll('table tbody tr');
            
            // Skip the header row
            for (let i = 0; i < rows.length; i++) {
                const cols = rows[i].querySelectorAll('td');
                if (cols.length === 0) continue;
                
                let rowData = [];
                for (let j = 0; j < cols.length; j++) {
                    // Remove currency symbols and commas for proper CSV formatting
                    let text = cols[j].innerText.replace('₱', '').replace(/,/g, '');
                    // Wrap in quotes if it contains a comma
                    if (text.includes(',')) {
                        text = `"${text}"`;
                    }
                    rowData.push(text);
                }
                csv += rowData.join(',') + '\n';
            }
            
            // Create download link
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.setAttribute('href', url);
            link.setAttribute('download', 'detailed_payroll_<?php echo $current_month_name . '_' . $current_year; ?>.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>

<?php
$stmt->close();
$mysqli->close();
?>