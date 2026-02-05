<?php
// PayStub.php
session_start();
require 'config.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

$employee_number = $_SESSION['id'];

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
    $basic_pay = 0;
    $sss_deduction = $pag_ibig_deduction = $philhealth_deduction = $other_deduction = 0;
}
$emp_stmt->close();

// Determine current pay period
$current_day = date('j');
$current_month = date('m');
$current_year = date('Y');

// Determine which pay period we're in and set date ranges
if ($current_day <= 15) {
    // First pay period: 1st to 15th
    $period_start = date('Y-m-01');
    $period_end = date('Y-m-15');
    $period_label = "1st - 15th";
} else {
    // Second pay period: 16th to end of month
    $period_start = date('Y-m-16');
    $period_end = date('Y-m-t'); // Last day of month
    $period_label = "16th - " . date('t');
}

// Get attendance records for the current pay period
$sql = "SELECT a.date, a.time_in, a.time_out, a.status
        FROM attendance a
        WHERE a.employee_number = ? 
          AND a.date BETWEEN ? AND ?
          AND a.time_in IS NOT NULL 
          AND a.time_out IS NOT NULL
        ORDER BY a.date";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("sss", $employee_number, $period_start, $period_end);
$stmt->execute();
$result = $stmt->get_result();

// Function to calculate hours worked
function get_hours_worked($time_in, $time_out) {
    $in = strtotime($time_in);
    $out = strtotime($time_out);
    
    if ($out < $in) {
        return 0;
    }
    
    return ($out - $in) / 3600;
}

// Function to calculate overtime
function calculate_overtime($hours_worked) {
    if ($hours_worked > 9) {
        $overtime_hours = floor($hours_worked - 8);
        return $overtime_hours * 50;
    }
    return 0;
}

// Function to calculate overtime hours
function get_overtime_hours($hours_worked) {
    if ($hours_worked > 9) {
        return floor($hours_worked - 8);
    }
    return 0;
}

// Function to calculate late minutes
function calculate_late_minutes($time_in, $scheduled_time = '09:00:00') {
    $in = strtotime($time_in);
    $scheduled = strtotime($scheduled_time);
    
    if ($in > $scheduled) {
        return ($in - $scheduled) / 60;
    }
    return 0;
}

// Function to calculate undertime deduction
function calculate_undertime($time_in, $time_out, $basic_pay) {
    $late_minutes = calculate_late_minutes($time_in);
    
    if ($late_minutes <= 15) {
        return 0;
    }
    
    $late_hours = ($late_minutes - 15) / 60;
    $hourly_rate = $basic_pay / 8;
    $undertime_deduction = ($hourly_rate * $late_hours) * 0.03;
    
    return $undertime_deduction;
}

// Initialize variables
$total_overtime = 0;
$total_undertime = 0;
$days_present = 0;
$total_worked_hours = 0;
$total_regular_hours = 0;
$total_late_minutes = 0;
$late_days = 0;
$total_overtime_hours = 0;

// Loop through attendance records
while ($row = $result->fetch_assoc()) {
    if (!empty($row['time_in']) && !empty($row['time_out'])) {
        $hours_worked = get_hours_worked($row['time_in'], $row['time_out']);
        $total_worked_hours += $hours_worked;
        
        if ($hours_worked >= 4) {
            $days_present++;
            $total_regular_hours += min($hours_worked, 8);
        }
        
        $overtime_hours_for_day = get_overtime_hours($hours_worked);
        $total_overtime_hours += $overtime_hours_for_day;
        
        if ($overtime_hours_for_day > 0) {
            $total_overtime += $overtime_hours_for_day * 50;
        }
        
        $late_minutes = calculate_late_minutes($row['time_in']);
        $total_late_minutes += $late_minutes;
        
        if ($late_minutes > 15) {
            $late_days++;
        }
        
        $total_undertime += calculate_undertime($row['time_in'], $row['time_out'], $basic_pay);
    }
}

// Calculate hourly rate
$hourly_rate = $basic_pay / 8;

// Calculate regular earnings based on hours worked
$regular_earnings = $total_regular_hours * $hourly_rate;

// Gross Earnings
$gross_earnings = $regular_earnings + $total_overtime;

// MODIFIED: Divide statutory deductions by 2 for semi-monthly pay
$sss_deduction_period = $sss_deduction / 2;
$pag_ibig_deduction_period = $pag_ibig_deduction / 2;
$philhealth_deduction_period = $philhealth_deduction / 2;

// Calculate total deductions for this pay period
$total_deductions = $sss_deduction_period + $pag_ibig_deduction_period + $philhealth_deduction_period + $other_deduction + $total_undertime;

// Net Pay
$net_pay = $gross_earnings - $total_deductions;

// Close database connections
$stmt->close();
$mysqli->close();

// Get the current month for display
$current_month_name = date('F');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Paystub</title>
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
        
        .table-container {
            background-color: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .table-container table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table-header {
            background-color: var(--primary-color);
            color: white;
            font-weight: bold;
            padding: 15px;
            text-align: center;
        }
        
        .table-container td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .table-container tr:last-child td {
            border-bottom: none;
        }
        
        .table-container tr:hover {
            background-color: #f9f9f9;
        }
        
        .earnings-table-container .table-header {
            background-color: var(--primary-color);
        }
        
        .deductions-table-container .table-header {
            background-color: var(--warning-color);
        }
        
        .net-pay-table-container .table-header {
            background-color: #3498db;
        }
        
        .net-pay-highlight {
            background-color: #e8f5e8;
            font-weight: bold;
            font-size: 1.2em;
            color: var(--secondary-color);
        }
        
        .line {
            height: 2px;
            background-color: #e0e0e0;
            margin: 30px 0;
            border-radius: 2px;
        }
        
        .notes-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin: 30px 0;
        }
        
        .notes-card h3 {
            color: var(--secondary-color);
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .notes-card ul {
            padding-left: 20px;
            color: var(--light-text);
        }
        
        .notes-card li {
            margin-bottom: 8px;
        }
        
        .action-button {
            text-align: center;
            margin: 30px 0;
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
        
        @media print {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            header, .action-button, footer {
                display: none;
            }
            
            .content {
                padding: 0;
                background-color: white;
            }
            
            .table-container, .employee-summary, .notes-card {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }
            
            .table-header {
                background-color: #f0f0f0 !important;
                color: #333 !important;
            }
            
            h1, h2 {
                color: #333;
            }
        }
        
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
            
            .table-container {
                overflow-x: auto;
            }
            
            .table-container table {
                min-width: 600px;
            }
        }
        
        @media (max-width: 480px) {
            .content {
                padding: 15px;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .employee-summary, .notes-card {
                padding: 15px;
            }
        }
        
        .warning-text {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .info-text {
            color: #3498db;
            font-weight: bold;
        }
        
        .overtime-text {
            color: #27ae60;
            font-weight: bold;
        }
        
        .overtime-rate {
            background-color: #e8f5e8;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
        
        .note-highlight {
            background-color: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
            margin: 10px 0;
        }
        
        .period-highlight {
            background-color: #e3f2fd;
            padding: 10px;
            border-radius: 5px;
            border-left: 4px solid #2196f3;
            margin: 10px 0;
            font-weight: bold;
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
            <h1>Pay Stub - <?php echo $current_month_name; ?> <?php echo date('Y'); ?></h1>
            
            <!-- Employee Summary -->
            <div class="employee-summary">
                <h3><i class="fas fa-user-circle"></i> Employee Summary</h3>
                <p><strong>Name:</strong> <span><?php echo htmlspecialchars($_SESSION['user']); ?></span></p>
                <p><strong>Employee ID:</strong> <span><?php echo htmlspecialchars($_SESSION['id']); ?></span></p>
                <div class="period-highlight">
                    <i class="fas fa-calendar-alt"></i> Pay Period: <?php echo $current_month_name . ' ' . $period_label . ', ' . date('Y'); ?>
                </div>
                <p><strong>Days Worked:</strong> <span><?php echo $days_present; ?> days</span></p>
                <p><strong>Total Hours:</strong> <span><?php echo number_format($total_worked_hours, 2); ?> hours</span></p>
                <p><strong>Regular Hours:</strong> <span><?php echo number_format($total_regular_hours, 2); ?> hours</span></p>
                <p><strong>Overtime Hours:</strong> <span class="overtime-text"><?php echo number_format($total_overtime_hours, 2); ?> hours</span></p>
                <p><strong>Late Days (>15min):</strong> <span class="warning-text"><?php echo $late_days; ?> days</span></p>
                <p><strong>Total Late Minutes:</strong> <span class="warning-text"><?php echo number_format($total_late_minutes, 0); ?> minutes</span></p>
            </div>

            <h2><i class="fas fa-chart-line"></i> Earnings</h2>
            <div class="table-container earnings-table-container">
                <table>
                    <tr>
                        <td class="table-header">HOURLY RATE</td>
                        <td class="table-header">REGULAR HOURS</td>
                        <td class="table-header">REGULAR EARNINGS</td>
                        <td class="table-header">OVERTIME HOURS</td>
                        <td class="table-header">OVERTIME RATE</td>
                        <td class="table-header">OVERTIME EARNINGS</td>
                        <td class="table-header">GROSS EARNINGS</td>
                    </tr>
                    <tr>
                        <td>₱<?php echo number_format($hourly_rate, 2); ?></td>
                        <td><?php echo number_format($total_regular_hours, 2); ?> hrs</td>
                        <td>₱<?php echo number_format($regular_earnings, 2); ?></td>
                        <td class="overtime-text"><?php echo number_format($total_overtime_hours, 2); ?> hrs</td>
                        <td class="overtime-rate">₱50.00/hr</td>
                        <td class="overtime-text">₱<?php echo number_format($total_overtime, 2); ?></td>
                        <td><strong>₱<?php echo number_format($gross_earnings, 2); ?></strong></td>
                    </tr>
                </table>
            </div>

            <div class="line"></div>

            <h2><i class="fas fa-minus-circle"></i> Deductions</h2>
            <div class="table-container deductions-table-container">
                <table>
                    <tr>
                        <td class="table-header">SSS<br><small>(Semi-monthly)</small></td>
                        <td class="table-header">PAG-IBIG<br><small>(Semi-monthly)</small></td>
                        <td class="table-header">PhilHealth<br><small>(Semi-monthly)</small></td>
                        <td class="table-header">LATE DEDUCTION<br><small>(3% per hour after 15min)</small></td>
                        <td class="table-header">OTHER DEDUCTIONS</td>
                        <td class="table-header">TOTAL DEDUCTIONS</td>
                    </tr>
                    <tr>
                        <td>₱<?php echo number_format($sss_deduction_period, 2); ?></td>
                        <td>₱<?php echo number_format($pag_ibig_deduction_period, 2); ?></td>
                        <td>₱<?php echo number_format($philhealth_deduction_period, 2); ?></td>
                        <td class="warning-text">₱<?php echo number_format($total_undertime, 2); ?></td>
                        <td>₱<?php echo number_format($other_deduction, 2); ?></td>
                        <td><strong>₱<?php echo number_format($total_deductions, 2); ?></strong></td>
                    </tr>
                </table>
            </div>

            <div class="line"></div>

            <h2><i class="fas fa-money-bill-wave"></i> Net Pay Summary</h2>
            <div class="table-container net-pay-table-container">
                <table>
                    <tr>
                        <td class="table-header">GROSS EARNINGS</td>
                        <td class="table-header">TOTAL DEDUCTIONS</td>
                        <td class="table-header">NET PAY</td>
                    </tr>
                    <tr>
                        <td>₱<?php echo number_format($gross_earnings, 2); ?></td>
                        <td>₱<?php echo number_format($total_deductions, 2); ?></td>
                        <td class="net-pay-highlight">
                            <strong>₱<?php echo number_format($net_pay, 2); ?></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Additional Information -->
            <div class="notes-card">
                <h3><i class="fas fa-info-circle"></i> Pay Stub Notes</h3>
                <div class="period-highlight">
                    <i class="fas fa-calendar-check"></i> <strong>PAY SCHEDULE:</strong> Semi-monthly on the 15th and end of month
                </div>
                <div class="note-highlight">
                    <strong>⚠️ IMPORTANT OVERTIME POLICY:</strong> Overtime is only paid when employee completes <strong>full additional hours</strong> beyond the regular 8 hours.
                </div>
                <ul>
                    <li>Basic Daily Rate: ₱<?php echo number_format($basic_pay, 2); ?></li>
                    <li>Hourly Rate: ₱<?php echo number_format($hourly_rate, 2); ?></li>
                    <li class="overtime-text">Overtime rate: <strong>₱50.00 per hour</strong> for each <strong>full hour</strong> worked beyond 8 hours</li>
                    <li class="overtime-text">Overtime Calculation: <strong>Full Overtime Hours × ₱50.00</strong></li>
                    <li class="overtime-text">Minimum overtime: Must work at least <strong>9 hours</strong> to qualify for 1 hour of overtime pay</li>
                    <li class="info-text"><strong>Statutory Deductions:</strong> SSS, Pag-IBIG, and PhilHealth are deducted semi-monthly (half the monthly amount per pay period)</li>
                    <li class="info-text">Monthly SSS: ₱<?php echo number_format($sss_deduction, 2); ?> | Per Period: ₱<?php echo number_format($sss_deduction_period, 2); ?></li>
                    <li class="info-text">Monthly Pag-IBIG: ₱<?php echo number_format($pag_ibig_deduction, 2); ?> | Per Period: ₱<?php echo number_format($pag_ibig_deduction_period, 2); ?></li>
                    <li class="info-text">Monthly PhilHealth: ₱<?php echo number_format($philhealth_deduction, 2); ?> | Per Period: ₱<?php echo number_format($philhealth_deduction_period, 2); ?></li>
                    <li class="warning-text">Late deduction: 15-minute grace period, then 3% of hourly rate for each late hour (or part thereof)</li>
                    <li>This pay stub is computer-generated and does not require a signature</li>
                    <li>For questions regarding your pay, please contact HR department</li>
                </ul>
            </div>

            <!-- Print Button -->
            <div class="action-button">
                <button onclick="window.print()" class="btn">
                    <i class="fas fa-print"></i> Print Pay Stub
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
            
            // Error handling for missing data
            <?php if ($days_present == 0): ?>
            console.warn('No attendance records found for this employee in the current period.');
            <?php endif; ?>
            
            // Validation for negative values
            <?php if ($net_pay < 0): ?>
            console.warn('Net pay is negative. Please review deductions.');
            document.addEventListener('DOMContentLoaded', function() {
                const netPayCell = document.querySelector('.net-pay-table-container td:last-child');
                if (netPayCell) {
                    netPayCell.style.backgroundColor = '#ffebee';
                    netPayCell.style.color = '#c62828';
                }
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>