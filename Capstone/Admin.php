<?php
include('config.php');
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

// Handle AJAX request for attendance data
if (isset($_POST['ajax']) && $_POST['ajax'] == 'get_attendance') {
    $employee_number = $_POST['employee_number'];
    $year = $_POST['year'];
    $month = $_POST['month'];
    $day = $_POST['day'];
    
    $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
    
    $query = "SELECT time_in, time_out, status FROM attendance WHERE employee_number = ? AND date = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('ss', $employee_number, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        echo json_encode($data);
    } else {
        echo json_encode(null);
    }
    exit();
}

// Handle AJAX request for saving attendance edits
if (isset($_POST['ajax']) && $_POST['ajax'] == 'save_attendance_edit') {
    header('Content-Type: application/json');
    
    try {
        $employee_number = isset($_POST['employee_number']) ? $_POST['employee_number'] : '';
        $date = isset($_POST['date']) ? $_POST['date'] : '';
        $time_in = !empty($_POST['time_in']) ? $_POST['time_in'] : null;
        $time_out = !empty($_POST['time_out']) ? $_POST['time_out'] : null;
        $status = !empty($_POST['status']) ? $_POST['status'] : 'Present';
        
        // Validate inputs
        if (empty($employee_number) || empty($date)) {
            echo json_encode(['success' => false, 'message' => 'Employee number and date are required']);
            exit();
        }
        
        // Check if record exists
        $check_query = "SELECT * FROM attendance WHERE employee_number = ? AND date = ?";
        $check_stmt = $mysqli->prepare($check_query);
        $check_stmt->bind_param('ss', $employee_number, $date);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            // Update existing record
            $update_query = "UPDATE attendance SET time_in = ?, time_out = ?, status = ? WHERE employee_number = ? AND date = ?";
            $update_stmt = $mysqli->prepare($update_query);
            $update_stmt->bind_param('sssss', $time_in, $time_out, $status, $employee_number, $date);
            $success = $update_stmt->execute();
            $action = 'updated';
        } else {
            // Insert new record
            $insert_query = "INSERT INTO attendance (employee_number, date, time_in, time_out, status) VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $mysqli->prepare($insert_query);
            $insert_stmt->bind_param('sssss', $employee_number, $date, $time_in, $time_out, $status);
            $success = $insert_stmt->execute();
            $action = 'created';
        }
        
        if ($success) {
            echo json_encode([
                'success' => true, 
                'message' => "Attendance record $action successfully",
                'data' => [
                    'employee_number' => $employee_number,
                    'date' => $date,
                    'time_in' => $time_in,
                    'time_out' => $time_out,
                    'status' => $status
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => "Error $action attendance record: " . $mysqli->error
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'An error occurred: ' . $e->getMessage()
        ]);
    }
    exit();
}

// Handle AJAX request for employee summary with overtime and late deductions
if (isset($_POST['ajax']) && $_POST['ajax'] === 'get_employee_summary') {
    header('Content-Type: application/json');

    try {
        $employee_number = $_POST['employee_number'] ?? '';
        $year = $_POST['year'] ?? date('Y');
        $month = $_POST['month'] ?? date('n');

        if (empty($employee_number)) {
            echo json_encode(['success' => false, 'message' => 'Employee number is required']);
            exit();
        }

        // Get employee basic information
        $employee_query = "
            SELECT name, position, basic_pay, sss, pag_ibig, philhealth, other_deduction 
            FROM employees 
            WHERE employee_number = ?
        ";
        $employee_stmt = $mysqli->prepare($employee_query);
        $employee_stmt->bind_param('s', $employee_number);
        $employee_stmt->execute();
        $employee_result = $employee_stmt->get_result();

        if (!$employee_result || $employee_result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Employee not found']);
            exit();
        }

        $employee_data = $employee_result->fetch_assoc();

        // Calculate pay periods (1st-15th and 16th-last day)
        $last_day = date('t', strtotime("$year-$month-01"));
        $pay_periods = [
            [
                'period' => 'First Half (1st-15th)',
                'start_date' => "$year-$month-01",
                'end_date'   => "$year-$month-15",
                'cutoff_date' => "$year-$month-15"
            ],
            [
                'period' => "Second Half (16th-$last_day)",
                'start_date' => "$year-$month-16",
                'end_date'   => "$year-$month-$last_day",
                'cutoff_date' => "$year-$month-$last_day"
            ]
        ];

        // Get attendance data
        $attendance_query = "
            SELECT date, status, time_in, time_out 
            FROM attendance 
            WHERE employee_number = ? 
              AND YEAR(date) = ? 
              AND MONTH(date) = ?
        ";
        $attendance_stmt = $mysqli->prepare($attendance_query);
        $attendance_stmt->bind_param('sii', $employee_number, $year, $month);
        $attendance_stmt->execute();
        $attendance_result = $attendance_stmt->get_result();

        $attendance_data = [];
        while ($row = $attendance_result->fetch_assoc()) {
            $attendance_data[$row['date']] = $row;
        }

        // Compute summaries
        $summaries = [];
        foreach ($pay_periods as $period) {
            $summaries[] = calculatePaySummary($employee_data, $attendance_data, $period, $year, $month);
        }

        // Monthly totals
        $monthly_totals = calculateMonthlyTotals($summaries);

        echo json_encode([
            'success' => true,
            'employee' => $employee_data,
            'summaries' => $summaries,
            'monthly_totals' => $monthly_totals,
            'month_year' => date('F Y', strtotime("$year-$month-01"))
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred: ' . $e->getMessage()
        ]);
    }

    exit();
}

// Function to calculate monthly totals
function calculateMonthlyTotals($summaries) {
    $total_working_days = 0;
    $total_present_days = 0;
    $total_basic_pay = 0;
    $total_overtime = 0;
    $total_late_deductions = 0;
    $total_adjusted_pay = 0;
    $total_deductions = 0;
    $total_net_pay = 0;
    
    foreach ($summaries as $summary) {
        $total_working_days += $summary['working_days'];
        $total_present_days += $summary['present_days'];
        $total_basic_pay += floatval(str_replace(',', '', $summary['actual_basic_pay']));
        $total_overtime += floatval(str_replace(',', '', $summary['overtime_pay']));
        $total_late_deductions += floatval(str_replace(',', '', $summary['late_deductions']));
        $total_adjusted_pay += floatval(str_replace(',', '', $summary['adjusted_basic_pay']));
        $total_deductions += floatval(str_replace(',', '', $summary['total_deductions']));
        $total_net_pay += floatval(str_replace(',', '', $summary['net_pay']));
    }
    
    return [
        'total_working_days' => $total_working_days,
        'total_present_days' => $total_present_days,
        'total_basic_pay' => number_format($total_basic_pay, 2),
        'total_overtime' => number_format($total_overtime, 2),
        'total_late_deductions' => number_format($total_late_deductions, 2),
        'total_adjusted_pay' => number_format($total_adjusted_pay, 2),
        'total_deductions' => number_format($total_deductions, 2),
        'total_net_pay' => number_format($total_net_pay, 2)
    ];
}

// Function to calculate overtime and late deductions
function calculateTimeAdjustments($time_in, $time_out, $daily_basic_pay) {
    $overtime_pay = 0;
    $late_deduction = 0;
    
    // Expected working hours (9:00 AM to 6:00 PM with 1 hour break)
    $expected_time_in = '09:00:00';
    $expected_time_out = '18:00:00';
    $grace_period = 15; // 15 minutes grace period
    
    if ($time_in && $time_out) {
        // Convert times to DateTime objects
        $time_in_obj = DateTime::createFromFormat('H:i:s', $time_in);
        $time_out_obj = DateTime::createFromFormat('H:i:s', $time_out);
        $expected_in_obj = DateTime::createFromFormat('H:i:s', $expected_time_in);
        $expected_out_obj = DateTime::createFromFormat('H:i:s', $expected_time_out);
        
        if ($time_in_obj && $time_out_obj) {
            // Calculate late deduction (3% per hour after 15min grace period)
            $late_threshold = clone $expected_in_obj;
            $late_threshold->modify("+{$grace_period} minutes");
            
            if ($time_in_obj > $late_threshold) {
                $late_interval = $time_in_obj->diff($late_threshold);
                $late_minutes = ($late_interval->h * 60) + $late_interval->i;
                $late_hours = ceil($late_minutes / 60); // Round up to nearest hour
                $late_deduction = $late_hours * (0.03 * $daily_basic_pay);
            }
            
            // Calculate overtime (50 pesos per hour beyond 8 hours of work)
            $work_duration = $time_out_obj->diff($time_in_obj);
            $total_work_hours = $work_duration->h + ($work_duration->i / 60);
            
            // Subtract 1 hour for break
            $net_work_hours = $total_work_hours - 1;
            
            if ($net_work_hours > 8) {
                $overtime_hours = $net_work_hours - 8;
                $overtime_pay = ceil($overtime_hours) * 50; // 50 pesos per hour, round up
            }
        }
    }
    
    return [
        'overtime_pay' => $overtime_pay,
        'late_deduction' => $late_deduction
    ];
}

// Function to calculate pay summary for a period with overtime and late deductions
function calculatePaySummary($employee_data, $attendance_data, $period, $year, $month) {
    $daily_basic_pay = floatval($employee_data['basic_pay']); // Now this is daily salary
    $sss = floatval($employee_data['sss']);
    $pag_ibig = floatval($employee_data['pag_ibig']);
    $philhealth = floatval($employee_data['philhealth']);
    $other_deduction = floatval($employee_data['other_deduction']);
    
    // Calculate working days and present days in the period (excluding weekends)
    $start_date = new DateTime($period['start_date']);
    $end_date = new DateTime($period['end_date']);
    $working_days = 0;
    $present_days = 0;
    $total_overtime = 0;
    $total_late_deductions = 0;
    
    $current_date = clone $start_date;
    while ($current_date <= $end_date) {
        // Skip weekends (Saturday = 6, Sunday = 7)
        if ($current_date->format('N') < 6) {
            $working_days++;
            $date_str = $current_date->format('Y-m-d');
            if (isset($attendance_data[$date_str]) && in_array($attendance_data[$date_str]['status'], ['Present', 'Late', 'Half Day'])) {
                $present_days++;
                
                // Calculate overtime and late deductions for this day
                $time_data = $attendance_data[$date_str];
                if (!empty($time_data['time_in']) && !empty($time_data['time_out'])) {
                    $adjustments = calculateTimeAdjustments($time_data['time_in'], $time_data['time_out'], $daily_basic_pay);
                    $total_overtime += $adjustments['overtime_pay'];
                    $total_late_deductions += $adjustments['late_deduction'];
                }
            }
        }
        $current_date->modify('+1 day');
    }
    
    // Calculate actual pay based on attendance (daily salary × present days)
    $actual_basic_pay = $daily_basic_pay * $present_days;
    
    // Add overtime pay and subtract late deductions
    $adjusted_basic_pay = $actual_basic_pay + $total_overtime - $total_late_deductions;
    
    // Calculate total deductions (split monthly deductions by 2 for each pay period)
    $total_deductions = ($sss + $pag_ibig + $philhealth + $other_deduction) / 2;
    
    // Calculate net pay
    $net_pay = $adjusted_basic_pay - $total_deductions;
    
    return [
        'period' => $period['period'],
        'cutoff_date' => $period['cutoff_date'],
        'working_days' => $working_days,
        'present_days' => $present_days,
        'daily_basic_pay' => number_format($daily_basic_pay, 2),
        'actual_basic_pay' => number_format($actual_basic_pay, 2),
        'overtime_pay' => number_format($total_overtime, 2),
        'late_deductions' => number_format($total_late_deductions, 2),
        'adjusted_basic_pay' => number_format($adjusted_basic_pay, 2),
        'sss' => number_format($sss / 2, 2),
        'pag_ibig' => number_format($pag_ibig / 2, 2),
        'philhealth' => number_format($philhealth / 2, 2),
        'other_deduction' => number_format($other_deduction / 2, 2),
        'total_deductions' => number_format($total_deductions, 2),
        'net_pay' => number_format($net_pay, 2)
    ];
}

// Get search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Pagination settings
$limit = 10; // rows per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Build WHERE clause for search and filter
$whereConditions = ["is_deleted = 0"];
$searchParams = [];

if (!empty($search)) {
    $whereConditions[] = "(employee_number LIKE ? OR name LIKE ? OR position LIKE ?)";
    $searchTerm = "%$search%";
    $searchParams = [$searchTerm, $searchTerm, $searchTerm];
}

if ($filter !== 'all') {
    $whereConditions[] = "status = ?";
    $searchParams[] = ucfirst($filter);
}

$whereClause = implode(" AND ", $whereConditions);

// Count total rows with search/filter
$countQuery = "SELECT COUNT(*) AS total FROM employees WHERE $whereClause";
$countStmt = $mysqli->prepare($countQuery);
if (!empty($searchParams)) {
    $types = str_repeat('s', count($searchParams));
    $countStmt->bind_param($types, ...$searchParams);
}
$countStmt->execute();
$totalResult = $countStmt->get_result();
$totalRow = $totalResult ? $totalResult->fetch_assoc() : ['total' => 0];
$totalEmployees = (int)$totalRow['total'];
$totalPages = max(1, (int)ceil($totalEmployees / $limit));

// Fetch filtered and paginated results
$dataQuery = "SELECT * FROM employees WHERE $whereClause ORDER BY employee_number LIMIT ? OFFSET ?";
$dataStmt = $mysqli->prepare($dataQuery);

// Prepare parameters for data query
$allParams = array_merge($searchParams, [$limit, $offset]);
$types = str_repeat('s', count($searchParams)) . 'ii';
$dataStmt->bind_param($types, ...$allParams);
$dataStmt->execute();
$activeResult = $dataStmt->get_result();

// Deleted employees (with search if applicable)
$deletedWhere = "is_deleted = 1";
$deletedParams = [];
if (!empty($search)) {
    $deletedWhere .= " AND (employee_number LIKE ? OR name LIKE ? OR position LIKE ?)";
    $deletedParams = [$searchTerm, $searchTerm, $searchTerm];
}

$deletedQuery = "SELECT * FROM employees WHERE $deletedWhere ORDER BY employee_number";
$deletedStmt = $mysqli->prepare($deletedQuery);
if (!empty($deletedParams)) {
    $deletedStmt->bind_param('sss', ...$deletedParams);
}
$deletedStmt->execute();
$deletedResult = $deletedStmt->get_result();

// Build query string for pagination links
function buildQueryString($excludeKeys = []) {
    global $search, $filter;
    $params = [];
    
    if (!empty($search) && !in_array('search', $excludeKeys)) {
        $params['search'] = $search;
    }
    if ($filter !== 'all' && !in_array('filter', $excludeKeys)) {
        $params['filter'] = $filter;
    }
    
    return !empty($params) ? '&' . http_build_query($params) : '';
}

// Function to get attendance data for an employee
function getAttendanceData($employee_number, $day, $month, $year) {
    global $mysqli;
    
    $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
    
    $query = "SELECT time_in, time_out, status FROM attendance WHERE employee_number = ? AND date = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('ss', $employee_number, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Employees Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    :root {
      --sidebar-expanded: 260px;
      --sidebar-collapsed: 64px;
      --brand: #df8013ff;
      --bg: #f6f7fb;
      --card: #ffffff;
      --text: #2d2d2d;
      --muted: #6b7280;
    }

    /* Layout */
    html, body { height: 100%; }
    body {
      margin: 0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color: var(--text);
      background: var(--bg);
      display: grid;
      grid-template-columns: var(--sidebar-expanded) 1fr;
      grid-template-rows: 100vh;
      transition: grid-template-columns .28s ease;
    }
    body.sidebar-collapsed { grid-template-columns: var(--sidebar-collapsed) 1fr; }

    /* Notification Bubble Styles */
    .notification-container {
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 10000;
      pointer-events: none;
    }

    .notification-bubble {
      background: #fff;
      border-radius: 12px;
      padding: 16px 20px;
      margin-bottom: 12px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
      border-left: 4px solid #10b981;
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 300px;
      max-width: 400px;
      transform: translateX(100%);
      opacity: 0;
      transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
      pointer-events: auto;
      position: relative;
    }

    .notification-bubble.show {
      transform: translateX(0);
      opacity: 1;
    }

    .notification-bubble.success {
      border-left-color: #10b981;
    }

    .notification-bubble.error {
      border-left-color: #ef4444;
    }

    .notification-bubble.warning {
      border-left-color: #f59e0b;
    }

    .notification-bubble.info {
      border-left-color: #3b82f6;
    }

    .notification-icon {
      width: 24px;
      height: 24px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 12px;
      flex-shrink: 0;
    }

    .notification-bubble.success .notification-icon {
      background: #10b981;
    }

    .notification-bubble.error .notification-icon {
      background: #ef4444;
    }

    .notification-bubble.warning .notification-icon {
      background: #f59e0b;
    }

    .notification-bubble.info .notification-icon {
      background: #3b82f6;
    }

    .notification-content {
      flex: 1;
    }

    .notification-title {
      font-weight: 600;
      font-size: 14px;
      margin-bottom: 2px;
      color: #1f2937;
    }

    .notification-message {
      font-size: 13px;
      color: #6b7280;
      line-height: 1.4;
    }

    .notification-close {
      position: absolute;
      top: 8px;
      right: 8px;
      background: none;
      border: none;
      color: #9ca3af;
      cursor: pointer;
      font-size: 16px;
      width: 20px;
      height: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      transition: all 0.2s ease;
    }

    .notification-close:hover {
      background: #f3f4f6;
      color: #6b7280;
    }

    .notification-progress {
      position: absolute;
      bottom: 0;
      left: 0;
      height: 3px;
      background: linear-gradient(90deg, #10b981, #059669);
      border-radius: 0 0 12px 12px;
      transition: width linear;
    }

    .notification-bubble.success .notification-progress {
      background: linear-gradient(90deg, #10b981, #059669);
    }

    .notification-bubble.error .notification-progress {
      background: linear-gradient(90deg, #ef4444, #dc2626);
    }

    .notification-bubble.warning .notification-progress {
      background: linear-gradient(90deg, #f59e0b, #d97706);
    }

    .notification-bubble.info .notification-progress {
      background: linear-gradient(90deg, #3b82f6, #2563eb);
    }

    /* Sidebar */
    .sidebar {
      position: relative;
      background: #1f2937;
      color: #e5e7eb;
      display: flex;
      flex-direction: column;
      min-width: 0;
      overflow: hidden;
      transition: width .28s ease;
      width: var(--sidebar-expanded);
    }
    body.sidebar-collapsed .sidebar { width: var(--sidebar-collapsed); }

    .sidebar-logo {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    transition: all 0.28s ease;
    }

    body.sidebar-collapsed .sidebar-logo {
    margin: 0 auto; /* Center logo when collapsed */
    }

    .sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    z-index: 4;
    position: relative;
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .9rem 1rem;
    border-bottom: 1px solid rgba(255,255,255,.06);
    }
    .sidebar-title { font-size: .85rem; margin: 0; white-space: nowrap; transition: opacity .2s ease; }
    body.sidebar-collapsed .sidebar-title { opacity: 0; }

    #sidebarToggle {
      position: fixed;
      top: 50%;
      left: var(--sidebar-expanded);
      width: 28px;
      height: 28px;
      margin-left: -14px;
      background: #374151;
      color: white;
      border-radius: 50%;
      border: 2px solid rgba(255,255,255,0.9);
      display: grid;
      place-items: center;
      cursor: pointer;
      z-index: 1000;
      box-shadow: 0 2px 10px rgba(0,0,0,0.2);
      transform: translateY(-50%) rotate(0deg);
      transition: all 0.28s ease;
    }
    body.sidebar-collapsed #sidebarToggle {
      left: var(--sidebar-collapsed);
      transform: translateY(-50%) rotate(180deg);
    }

    .menu, .footer-menu { list-style: none; padding: 0; margin: 0; }
    .menu a, .footer-menu a {
      display: flex; align-items: center; gap: .8rem;
      padding: .8rem 1rem; color: #e5e7eb; text-decoration: none;
      border-left: 2px solid transparent;
      transition: background .2s ease, border-color .2s ease;
      white-space: nowrap;
    }
    .menu a:hover, .footer-menu a:hover { background: rgba(255,255,255,.06); }

    .menu .icon, .footer-menu .icon { width: 20px; text-align: center; }
    .menu .menu-text, .footer-menu .menu-text { transition: opacity .2s ease; }
    body.sidebar-collapsed .menu .menu-text,
    body.sidebar-collapsed .footer-menu .menu-text { opacity: 0; }

    /* Tooltips */
    .menu li, .footer-menu li { position: relative; }
    .menu li[data-tip]::after, .footer-menu li[data-tip]::after {
      content: attr(data-tip);
      position: absolute;
      left: calc(100% + 6px);
      top: 50%; transform: translateY(-50%);
      background: rgba(17,24,39,.92);
      color: #fff;
      padding: 4px 8px;
      font-size: 12px; border-radius: 6px; white-space: nowrap;
      opacity: 0; pointer-events: none; transition: opacity .15s ease;
    }
    body.sidebar-collapsed .menu li:hover::after,
    body.sidebar-collapsed .footer-menu li:hover::after { opacity: 1; }

    .spacer { flex: 1 1 auto; }

    /* Main area */
    .main {
      display: grid;
      grid-template-rows: auto 1fr auto;
      min-width: 0;
      min-height: 100vh;
    }

    header#header {
      position: sticky; top: 0;
      background: var(--brand);
      color: #fff;
      padding: .6rem 1rem;
      display: flex; align-items: center; justify-content: space-between; gap: .75rem;
      z-index: 2;
    }
    .employee-info { display: flex; align-items: center; gap: .75rem; }
    .employee-photo { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,.5); }
    .time { font-variant-numeric: tabular-nums; }

    .content { padding: 1rem; overflow: auto; }

    .card { background: var(--card); border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,.06); padding: 1rem; }

    .table-container { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; background: #fff; }
    thead th { text-align: left; padding: .75rem; background: #f3f4f6; font-weight: 600; font-size: .95rem; }
    tbody td { padding: .65rem .75rem; border-top: 1px solid #eef2f7; font-size: .93rem; }

    .status-active { color: #059669; font-weight: 700; }
    .status-inactive { color: #dc2626; font-weight: 700; }

    .actions button { padding: .4rem .6rem; border-radius: 6px; border: 1px solid #e5e7eb; cursor: pointer; background: #fff; }
    .actions button:hover { background: #f9fafb; }

    .toolbar { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
    .primary-btn { background: #10b981; color: #fff; border: none; padding: .55rem .9rem; border-radius: 8px; cursor: pointer; }
    .primary-btn:hover { filter: brightness(0.95); }

    /* Enhanced Search Form */
    .search-form { 
      display: flex; 
      gap: 8px; 
      align-items: center;
      background: #fff;
      padding: 8px;
      border-radius: 8px;
      border: 1px solid #e5e7eb;
      box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .search-form input, .search-form select { 
      border: 1px solid #ddd; 
      border-radius: 4px; 
      padding: 6px 8px; 
    }
    .search-form input[type="text"] { 
      min-width: 200px; 
      flex: 1;
    }
    .search-btn { 
      background: #3b82f6; 
      color: white; 
      border: none; 
      padding: 6px 12px; 
      border-radius: 4px; 
      cursor: pointer; 
    }
    .search-btn:hover { background: #2563eb; }
    .clear-btn { 
      background: #6b7280; 
      color: white; 
      border: none; 
      padding: 6px 12px; 
      border-radius: 4px; 
      cursor: pointer; 
    }
    .clear-btn:hover { background: #4b5563; }

    /* Results info */
    .results-info {
      color: var(--muted);
      font-size: 0.9rem;
      margin-bottom: 0.5rem;
    }

    /* Pagination */
    .pager { display: flex; gap: .5rem; justify-content: center; margin: 1rem 0; }
    .pager a, .pager span { padding: .5rem .75rem; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: var(--text); }
    .pager a:hover { background: #f3f4f6; }
    .pager .current { background: var(--brand); color: white; border-color: var(--brand); }

    footer.footer { background: var(--brand); color: #fff; text-align: center; padding: .7rem 1rem; }

    /* Modals */
    #editUserModal, #addUserModal, #employeeSummaryModal {
      display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 1000;
    }
    .modal-content { background: #fff; margin: 48px auto; width: min(920px, 92vw); border-radius: 12px; padding: 24px; box-shadow: 0 14px 40px rgba(0,0,0,.18); }

    /* Form styles */
    .form-input, .form-field, select, input[type="time"], input[type="number"], input[type="text"], input[type="date"], input[type="password"] {
      width: 100%; padding: .55rem .6rem; border: 1px solid #e5e7eb; border-radius: 8px; font-size: .95rem;
    }
    fieldset { border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; }
    legend { padding: 0 8px; font-weight: 700; color: #374151; }

    .danger { background: #ef4444; color: #fff; border: none; padding: .55rem .9rem; border-radius: 8px; cursor: pointer; }
    .success { background: #10b981; color: #fff; border: none; padding: .55rem .9rem; border-radius: 8px; cursor: pointer; }

    /* Enhanced styles for attendance data */
    .day-row {
      border-bottom: 2px solid #dee2e6;
    }
    
    .manual-entry {
      background: #f8f9fa;
      border-bottom: 1px solid #e9ecef;
    }
    
    .auto-entry {
      background: #e8f5e8;
      font-style: italic;
      color: #2d5a2d;
    }
    
    .auto-entry td {
      font-size: 0.85rem;
      padding: 4px 8px;
    }
    
    .attendance-label {
      font-weight: 600;
      color: #495057;
    }
    
    .auto-attendance-label {
      font-weight: 500;
      color: #28a745;
    }
    
    .no-attendance {
      color: #6c757d;
      font-style: italic;
    }

    /* Month/Year selector */
    .date-selector {
      display: flex;
      gap: 10px;
      align-items: center;
      margin-bottom: 16px;
      padding: 12px;
      background: #f8f9fa;
      border-radius: 8px;
    }
    
    .date-selector select {
      padding: 6px 12px;
      border: 1px solid #ddd;
      border-radius: 4px;
      background: white;
    }

    /* New styles for attendance records */
    .attendance-record {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 12px;
      margin-bottom: 12px;
    }
    
    .attendance-date {
      font-weight: 600;
      color: #495057;
    }
    
    .attendance-time {
      display: flex;
      gap: 16px;
      margin-top: 8px;
    }
    
    .time-in, .time-out {
      display: flex;
      flex-direction: column;
    }
    
    .time-label {
      font-size: 0.85rem;
      color: #6c757d;
    }
    
    .time-value {
      font-weight: 500;
      color: #2d5a2d;
    }
    
    /* Edit row styles */
    .edit-row {
      display: none;
      background-color: #f8f9fa;
    }
    
    .edit-control {
      padding: 4px;
      border: 1px solid #ddd;
      border-radius: 4px;
      width: 100%;
    }
    
    .btn-small {
      padding: 4px 8px;
      font-size: 0.85rem;
      border-radius: 4px;
      cursor: pointer;
      border: none;
    }
    
    .btn-success {
      background-color: #28a745;
      color: white;
    }
    
    .btn-danger {
      background-color: #dc3545;
      color: white;
    }
    
    .btn-primary {
      background-color: #007bff;
      color: white;
    }

    /* Employee Summary Modal Styles */
    #employeeSummaryModal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.7);
        z-index: 1001;
        overflow-y: auto;
        padding: 20px 0;
    }

    .summary-modal-content {
        background: #fff;
        margin: 20px auto;
        width: min(95%, 1200px);
        border-radius: 12px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        position: relative;
        max-height: 95vh;
        overflow-y: auto;
    }

    .summary-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem 2rem;
        border-bottom: 2px solid #e5e7eb;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px 12px 0 0;
    }

    .summary-modal-title {
        font-size: 1.5rem;
        font-weight: 700;
        margin: 0;
        color: white;
    }

    .summary-modal-close {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }

    .summary-modal-close:hover {
        background: rgba(255,255,255,0.3);
        transform: rotate(90deg);
    }

    .summary-modal-body {
        padding: 2rem;
    }

    .summary-controls {
        display: flex;
        gap: 12px;
        align-items: center;
        margin-bottom: 2rem;
        padding: 1rem;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    
    .summary-select {
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        background: white;
        font-size: 14px;
        min-width: 120px;
    }
    
    .summary-btn {
        padding: 8px 16px;
        background: #3b82f6;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .summary-btn:hover {
        background: #2563eb;
    }

    .summary-btn.print {
        background: #059669;
    }

    .summary-btn.print:hover {
        background: #047857;
    }

    .employee-info-card {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border: 1px solid #bae6fd;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .employee-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }

    .info-item {
        display: flex;
        flex-direction: column;
    }

    .info-label {
        font-size: 0.85rem;
        color: #475569;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .info-value {
        font-size: 1rem;
        color: #1e293b;
        font-weight: 500;
    }
    
    .summary-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .summary-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1.5rem;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .summary-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    
    .period-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .summary-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    .summary-item {
        display: flex;
        flex-direction: column;
    }
    
    .summary-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }
    
    .summary-value {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
    }
    
    .summary-amount {
        font-size: 1rem;
        font-weight: 600;
    }
    
    .amount-positive {
        color: #059669;
    }
    
    .amount-negative {
        color: #dc2626;
    }
    
    .amount-neutral {
        color: #374151;
    }
    
    /* New styles for overtime and late deductions */
    .summary-item.overtime .summary-amount {
        color: #059669;
    }
    
    .summary-item.late-deduction .summary-amount {
        color: #dc2626;
    }
    
    .summary-item.adjusted-pay .summary-amount {
        color: #7c3aed;
        font-weight: 700;
    }
    
    .net-pay-section {
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        border: 2px solid #10b981;
        border-radius: 8px;
        padding: 1.25rem;
        text-align: center;
        margin-top: 1rem;
    }
    
    .net-pay-label {
        font-size: 0.9rem;
        color: #065f46;
        margin-bottom: 0.5rem;
        font-weight: 600;
    }
    
    .net-pay-amount {
        font-size: 1.75rem;
        font-weight: 800;
        color: #065f46;
    }
    
    .no-summary {
        text-align: center;
        color: #6b7280;
        font-style: italic;
        padding: 3rem;
        background: #f9fafb;
        border-radius: 8px;
        border: 2px dashed #d1d5db;
        grid-column: 1 / -1;
    }

    .monthly-summary {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border: 2px solid #0ea5e9;
        border-radius: 10px;
        padding: 1.5rem;
        grid-column: 1 / -1;
    }

    .monthly-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        text-align: center;
    }

    .monthly-item {
        display: flex;
        flex-direction: column;
    }

    .monthly-label {
        font-size: 0.9rem;
        color: #475569;
        margin-bottom: 0.5rem;
        font-weight: 600;
    }

    .monthly-value {
        font-size: 1.5rem;
        font-weight: 700;
    }

    .monthly-net {
        color: #059669;
    }

    .monthly-deductions {
        color: #dc2626;
    }

    .monthly-periods {
        color: #7c3aed;
    }

    /* Loading animation */
    .loading-spinner {
        display: inline-block;
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3498db;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    /* Responsive design */
    @media (max-width: 768px) {
        .summary-modal-content {
            margin: 10px;
            width: calc(100% - 20px);
        }

        .summary-modal-header {
            padding: 1rem;
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }

        .summary-controls {
            flex-direction: column;
            align-items: stretch;
        }

        .summary-grid {
            grid-template-columns: 1fr;
        }

        .summary-details {
            grid-template-columns: 1fr;
        }

        .employee-info-grid {
            grid-template-columns: 1fr;
        }

        .monthly-summary-grid {
            grid-template-columns: 1fr;
        }
    }
  </style>
</head>
<body>
  <!-- Notification Container -->
  <div class="notification-container" id="notificationContainer"></div>

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
  <div style="display: flex; align-items: center; gap: 10px;">
    <img src="/Capstone/Icons/logo.png" alt="Logo" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
    <h2 class="sidebar-title">Payroll Management System </h2>
  </div>
  <button id="sidebarToggle" aria-label="Toggle sidebar">
    <i class="fas fa-chevron-left"></i>
  </button>
</div>
    <ul class="menu">
      <li data-tip="Home"><a href="AdminDashboard.php"><span class="icon"><i class="fas fa-home"></i></span><span class="menu-text">Home</span></a></li>
      <li data-tip="Employees">
  <a href="Admin.php" style="color: orange; border-left: 2px solid orange; background: rgba(223, 128, 19, 0.15);">
    <span class="icon"><i class="fas fa-users"></i></span>
    <span class="menu-text">Employees</span>
  </a>
</li>
      
      <li data-tip="Report"><a href="ReportMessages.php"><span class="icon"><i class="fas fa-file-alt"></i></span><span class="menu-text">Report</span></a></li>
    </ul>
    <div class="spacer"></div>
    <ul class="footer-menu">
      <li data-tip="Setting"><a href="#setting"><span class="icon"><i class="fas fa-cog"></i></span><span class="menu-text">Settings</span></a></li>
      <li data-tip="Change Password"><a href="ChangePassword.php"><span class="icon"><i class="fas fa-lock"></i></span><span class="menu-text">Change Password</span></a></li>
      <li data-tip="Logout"><a href="logout.php"><span class="icon"><i class="fas fa-sign-out-alt"></i></span><span class="menu-text">Logout</span></a></li>
    </ul>
  </aside>

  <!-- Main grid area -->
  <main class="main">
    <!-- Header -->
    <header id="header">
      <div class="employee-info">
        <img src="<?php echo isset($_SESSION['profile_pic']) && !empty($_SESSION['profile_pic']) ? $_SESSION['profile_pic'] : 'uploads/default-image.jpg'; ?>" alt="Employee Photo" class="employee-photo">
        <span>Employee: <strong><?php echo htmlspecialchars($_SESSION['user']); ?></strong></span>
        <span>ID: <strong><?php echo htmlspecialchars($_SESSION['id']); ?></strong></span>
      </div>
      <div class="time" id="time"></div>
    </header>

    <!-- Content -->
    <section class="content">
      <div class="toolbar-container">
        <div class="toolbar" style="margin-bottom: .75rem;">
          <h1 style="margin: 0; font-size: 1.2rem;">List of Employees</h1>
          <div style="flex:1"></div>
          
          <!-- Enhanced Search Form -->
          <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Search by ID, name, or position..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="filter">
              <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Status</option>
              <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active Only</option>
              <option value="inactive" <?php echo $filter === 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
            </select>
            <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
            <?php if (!empty($search) || $filter !== 'all'): ?>
            <a href="Admin.php" class="clear-btn"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
          </form>
          
          <button id="addUserButton" class="primary-btn"><i class="fa fa-plus"></i> Add User</button>
        </div>

        <!-- Results Information -->
        <?php if (!empty($search) || $filter !== 'all'): ?>
        <div class="results-info">
          <?php 
          $searchText = !empty($search) ? "containing &quot;$search&quot;" : '';
          $filterText = $filter !== 'all' ? ($filter === 'active' ? 'active employees' : 'inactive employees') : '';
          $combinedText = trim($searchText . ($searchText && $filterText ? ' in ' : '') . $filterText);
          echo "Showing $totalEmployees " . ($totalEmployees === 1 ? 'result' : 'results') . (!empty($combinedText) ? ' ' . $combinedText : '');
          ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Active Employees -->
      <div class="card table-container">
        <h2 style="margin: 0 0 .6rem 0; font-size: 1rem; color: var(--muted);">
          <?php echo (!empty($search) || $filter !== 'all') ? 'Result(s)' : 'List Employees'; ?>
        </h2>
        <table>
          <thead>
            <tr>
              <th>Employee Number</th>
              <th>Name</th>
              <th>Position</th>
              <th>Status</th>
              <th>Daily Basic Pay</th>
              <th>SSS</th>
              <th>Pag-Ibig</th>
              <th>PhilHealth</th>
              <th>Other Deduction</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if ($activeResult && $activeResult->num_rows > 0): ?>
            <?php while ($row = $activeResult->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['employee_number']); ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['position']); ?></td>
                <td class="<?php echo strtolower($row['status']) === 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo htmlspecialchars($row['status']); ?></td>
                <td>₱<?php echo number_format(floatval($row['basic_pay']), 2); ?></td>
                <td>₱<?php echo number_format(floatval($row['sss']), 2); ?></td>
                <td>₱<?php echo number_format(floatval($row['pag_ibig']), 2); ?></td>
                <td>₱<?php echo number_format(floatval($row['philhealth']), 2); ?></td>
                <td>₱<?php echo number_format(floatval($row['other_deduction']), 2); ?></td>
                <td class="actions">
                    <button class="edit-btn" style="margin-bottom: 15px; color: green;" data-id="<?php echo htmlspecialchars($row['employee_number']); ?>">Edit</button>
                    <button class="delete-btn" style="color: red;" data-id="<?php echo htmlspecialchars($row['employee_number']); ?>">Delete</button>
                    <button class="summary-btn" style="color: blue; margin-top: 5px;" data-id="<?php echo htmlspecialchars($row['employee_number']); ?>" data-name="<?php echo htmlspecialchars($row['name']); ?>">Summary</button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
              <tr><td colspan="10" style="text-align:center; color: var(--muted);">
                                <?php echo (!empty($search) || $filter !== 'all') ? 'No employees found matching your search criteria.' : 'No active employees'; ?>
              </td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Enhanced Pagination -->
      <?php if ($totalPages > 1): ?>
      <div class="pager">
        <?php if ($page > 1): ?>
          <a href="?page=<?php echo $page - 1 . buildQueryString(); ?>">⬅ Previous</a>
        <?php endif; ?>
        
        <?php
        // Show page numbers
        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        
        if ($startPage > 1): ?>
          <a href="?page=1<?php echo buildQueryString(); ?>">1</a>
          <?php if ($startPage > 2): ?>
            <span>...</span>
          <?php endif; ?>
        <?php endif; ?>
        
        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
          <a href="?page=<?php echo $i . buildQueryString(); ?>" 
             class="<?php echo $i === $page ? 'current' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($endPage < $totalPages): ?>
          <?php if ($endPage < $totalPages - 1): ?>
            <span>...</span>
          <?php endif; ?>
          <a href="?page=<?php echo $totalPages . buildQueryString(); ?>"><?php echo $totalPages; ?></a>
        <?php endif; ?>
        
        <?php if ($page < $totalPages): ?>
          <a href="?page=<?php echo $page + 1 . buildQueryString(); ?>">Next ➡</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Deleted Employees (only show if no search/filter is active) -->
      <?php if (empty($search) && $filter === 'all'): ?>
      <div class="card table-container" style="margin-top: 1rem;">
        <h2 style="margin: 0 0 .6rem 0; font-size: 1rem; color: var(--muted);">Recently Deleted Employees</h2>
        <table>
          <thead>
            <tr>
              <th>Employee Number</th>
              <th>Name</th>
              <th>Position</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if ($deletedResult && $deletedResult->num_rows > 0): ?>
            <?php while ($row = $deletedResult->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['employee_number']); ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['position']); ?></td>
                <td class="<?php echo strtolower($row['status']) === 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo htmlspecialchars($row['status']); ?></td>
                <td class="actions">
                  <button class="restore-btn" data-id="<?php echo htmlspecialchars($row['employee_number']); ?>">Restore</button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
              <tr><td colspan="5" style="text-align:center; color: var(--muted);">No deleted employees</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php elseif (!empty($search)): ?>
      <!-- Show deleted employees in search results -->
      <?php if ($deletedResult && $deletedResult->num_rows > 0): ?>
      <div class="card table-container" style="margin-top: 1rem;">
        <h2 style="margin: 0 0 .6rem 0; font-size: 1rem; color: var(--muted);">Deleted Employees (Matching Search)</h2>
        <table>
          <thead>
            <tr>
              <th>Employee Number</th>
              <th>Name</th>
              <th>Position</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php mysqli_data_seek($deletedResult, 0); // Reset result pointer ?>
            <?php while ($row = $deletedResult->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['employee_number']); ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['position']); ?></td>
                <td class="<?php echo strtolower($row['status']) === 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo htmlspecialchars($row['status']); ?></td>
                <td class="actions">
                  <button class="restore-btn" data-id="<?php echo htmlspecialchars($row['employee_number']); ?>">Restore</button>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </section>

    <!-- Footer -->
    <footer class="footer">
      COPYRIGHT © PAYROLL MANAGEMENT SYSTEM
    </footer>
  </main>

  <!-- Add User Modal -->
<div id="addUserModal">
    <div class="modal-content">
        <h2 style="text-align:center; margin: 0 0 12px;">Add New Employee</h2>
        <form action="Add_User_Admin.php" method="POST" id="addUserForm" style="display:flex; flex-direction: column; gap: 12px;">
            <input type="hidden" id="employee_number" name="employee_number" value="" required>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <!-- Left Column: Basic Information -->
                <div>
                    <div>
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" required class="form-field">
                    </div>
                    <div>
                        <label for="position">Position</label>
                        <input type="text" id="position" name="position" required class="form-field">
                    </div>
                    <div>
                        <label for="status">Status</label>
                        <select id="status" name="status" required class="form-field">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required class="form-field">
                    </div>
                    <div>
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required class="form-field">
                    </div>
                    <div>
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" required onchange="calculateAge()" class="form-field">
                    </div>
                    <div>
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" readonly class="form-field">
                    </div>
                </div>

                <!-- Right Column: Financial Details -->
                <div>
                    <div>
                        <label for="basic_pay">Daily Basic Pay</label>
                        <input type="number" id="basic_pay" name="basic_pay" step="0.01" required class="form-field">
                    </div>
                    <div>
                        <label for="sss">SSS (Monthly)</label>
                        <input type="number" id="sss" name="sss" step="0.01" class="form-field">
                    </div>
                    <div>
                        <label for="pag_ibig">Pag-Ibig (Monthly)</label>
                        <input type="number" id="pag_ibig" name="pag_ibig" step="0.01" class="form-field">
                    </div>
                    <div>
                        <label for="philhealth">PhilHealth (Monthly)</label>
                        <input type="number" id="philhealth" name="philhealth" step="0.01" class="form-field">
                    </div>
                    <div>
                        <label for="other_deduction">Other Deduction (Monthly)</label>
                        <input type="number" id="other_deduction" name="other_deduction" step="0.01" class="form-field">
                    </div>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap: .5rem; margin-top: 6px;">
                <button type="submit" class="success">Add Employee</button>
                <button type="button" id="closeModal" class="danger">Cancel</button>
            </div>
        </form>
    </div>
</div>

  <!-- Edit User Modal -->
<div id="editUserModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto; padding: 20px 0;">
  <div class="modal-content" style="background: #fff; margin: 20px auto; width: min(920px, 92vw); border-radius: 12px; box-shadow: 0 14px 40px rgba(0,0,0,0.18); position: relative;">
    <h2 style="text-align:center; margin: 0 0 12px; padding-top: 24px;">Edit Employee Information</h2>
    <button type="button" id="exitEditTop" aria-label="Close edit modal" style="position:absolute; top: 18px; right: 22px; background: transparent; border: none; font-size: 18px; cursor: pointer;">✖</button>

    <form action="editEmployee.php" method="POST" id="editUserForm" style="display:flex; flex-direction: column; gap: 12px; padding: 0 24px 24px;">
      <input type="hidden" id="edit_employee_number" name="employee_number">

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        <fieldset style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; margin: 0;">
          <legend style="padding: 0 8px; font-weight: 700; color: #374151;">Basic Information</legend>
          <div style="display: flex; flex-direction: column; gap: 12px;">
            <div>
              <label for="edit_name" style="display: block; margin-bottom: 4px; font-weight: 500;">Name</label>
              <input type="text" id="edit_name" name="name" required class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div>
              <label for="edit_position" style="display: block; margin-bottom: 4px; font-weight: 500;">Position</label>
              <input type="text" id="edit_position" name="position" required class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div>
              <label for="edit_status" style="display: block; margin-bottom: 4px; font-weight: 500;">Status</label>
              <select id="edit_status" name="status" required class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
              </select>
            </div>
          </div>
        </fieldset>

        <fieldset style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; margin: 0;">
          <legend style="padding: 0 8px; font-weight: 700; color: #374151;">Financial Details</legend>
          <div style="display: flex; flex-direction: column; gap: 12px;">
            <div>
              <label for="edit_basic_pay" style="display: block; margin-bottom: 4px; font-weight: 500;">Daily Basic Pay</label>
              <input type="number" id="edit_basic_pay" name="basic_pay" step="0.01" class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div>
              <label for="edit_sss" style="display: block; margin-bottom: 4px; font-weight: 500;">SSS (Monthly)</label>
              <input type="number" id="edit_sss" name="sss" step="0.01" class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div>
              <label for="edit_pag_ibig" style="display: block; margin-bottom: 4px; font-weight: 500;">Pag-Ibig (Monthly)</label>
              <input type="number" id="edit_pag_ibig" name="pag_ibig" step="0.01" class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div>
              <label for="edit_philhealth" style="display: block; margin-bottom: 4px; font-weight: 500;">PhilHealth (Monthly)</label>
              <input type="number" id="edit_philhealth" name="philhealth" step="0.01" class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div>
              <label for="edit_other_deduction" style="display: block; margin-bottom: 4px; font-weight: 500;">Other Deduction (Monthly)</label>
              <input type="number" id="edit_other_deduction" name="other_deduction" step="0.01" class="form-input" style="width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
            </div>
          </div>
        </fieldset>
      </div>

      <fieldset style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; margin: 0;">
        <legend style="padding: 0 8px; font-weight: 700; color: #374151;">Daily Time Logs</legend>
        
        <!-- Date Selector -->
        <div class="date-selector">
          <label for="log_month" style="font-weight: 500;">Select Month/Year:</label>
          <select id="log_month" name="log_month" onchange="updateTimeLogsDisplay()">
            <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
              <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
            </option>
            <?php endfor; ?>
          </select>
          
          <select id="log_year" name="log_year" onchange="updateTimeLogsDisplay()">
            <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
            <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>><?php echo $y; ?></option>
            <?php endfor; ?>
          </select>
        </div>

        <div style="max-height: 400px; overflow-y: auto; padding: 8px; background: #f8f9fa; border-radius: 8px;">
          <table style="width: 100%; border-collapse: collapse;" id="timeLogsTable">
            <thead>
              <tr style="background: #e9ecef; position: sticky; top: 0;">
                <th style="padding: 8px; text-align: left;">Day</th>
                <th style="padding: 8px; text-align: left;">Status</th>
                <th style="padding: 8px; text-align: left;">Time In</th>
                <th style="padding: 8px; text-align: left;">Time Out</th>
                <th style="padding: 8px; text-align: left;">Actions</th>
              </tr>
            </thead>
            <tbody id="timeLogsBody">
              <!-- Will be populated by JavaScript -->
            </tbody>
          </table>
        </div>
      </fieldset>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 16px;">
        <button type="submit" class="success" style="padding: 8px 16px; font-size: 14px; background: #10b981; color: #fff; border: none; border-radius: 8px; cursor: pointer;">
          <i class="fas fa-save"></i> Save Changes
        </button>
        <button type="button" id="closeEditModal" class="danger" style="padding: 8px 16px; font-size: 14px; background: #ef4444; color: #fff; border: none; border-radius: 8px; cursor: pointer;">
          <i class="fas fa-times"></i> Cancel
        </button>
      </div>
    </form>
  </div>
</div>

  <!-- Employee Summary Modal -->
  <div id="employeeSummaryModal">
    <div class="summary-modal-content">
      <div class="summary-modal-header">
        <h2 class="summary-modal-title" id="summaryModalTitle">Employee Salary Summary</h2>
        <button class="summary-modal-close" id="closeSummaryModal">
          <i class="fas fa-times"></i>
        </button>
      </div>
      
      <div class="summary-modal-body">
        <div class="summary-controls">
          <select id="summaryMonth" class="summary-select">
            <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
              <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
            </option>
            <?php endfor; ?>
          </select>
          <select id="summaryYear" class="summary-select">
            <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
            <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>><?php echo $y; ?></option>
            <?php endfor; ?>
          </select>
          <button class="summary-btn" onclick="loadEmployeeSummary()">
            <i class="fas fa-sync-alt"></i> Refresh
          </button>
          <button class="summary-btn print" onclick="printSummary()">
            <i class="fas fa-print"></i> Print Summary
          </button>
        </div>
        
        <div id="employeeInfoCard" class="employee-info-card">
          <!-- Employee information will be loaded here -->
        </div>
        
        <div id="summaryContent">
          <!-- Summary content will be loaded here -->
        </div>
      </div>
    </div>
  </div>

  <script>
// Global variables for employee summary
let currentSummaryEmployee = null;

// ===== Employee Summary Modal Functions =====
function showEmployeeSummary(employeeNumber, employeeName) {
    currentSummaryEmployee = employeeNumber;
    
    // Update the modal title
    document.getElementById('summaryModalTitle').textContent = `Salary Summary - ${employeeName}`;
    
    // Show the modal
    document.getElementById('employeeSummaryModal').style.display = 'block';
    
    // Load the initial summary
    loadEmployeeSummary();
}

function hideEmployeeSummary() {
    document.getElementById('employeeSummaryModal').style.display = 'none';
    currentSummaryEmployee = null;
}

function loadEmployeeSummary() {
    if (!currentSummaryEmployee) {
        notifications.error('No employee selected for summary.', 'Error');
        return;
    }
    
    const month = document.getElementById('summaryMonth').value;
    const year = document.getElementById('summaryYear').value;
    
    // Show loading state
    document.getElementById('summaryContent').innerHTML = `
        <div style="text-align: center; padding: 3rem;">
            <div class="loading-spinner" style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f4; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
            <p style="margin-top: 1rem; color: #6b7280; font-size: 1.1rem;">Loading employee summary...</p>
        </div>
    `;
    
    // Make AJAX request to get employee summary
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `ajax=get_employee_summary&employee_number=${encodeURIComponent(currentSummaryEmployee)}&year=${year}&month=${month}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayEmployeeSummary(data);
        } else {
            document.getElementById('summaryContent').innerHTML = `
                <div class="no-summary">
                    <i class="fas fa-exclamation-circle" style="font-size: 3rem; color: #9ca3af; margin-bottom: 1rem;"></i>
                    <h3 style="color: #6b7280; margin-bottom: 0.5rem;">Unable to Load Summary</h3>
                    <p>${data.message || 'An error occurred while loading the employee summary.'}</p>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error loading employee summary:', error);
        document.getElementById('summaryContent').innerHTML = `
            <div class="no-summary">
                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: 1rem;"></i>
                <h3 style="color: #6b7280; margin-bottom: 0.5rem;">Network Error</h3>
                <p>Unable to load employee summary. Please check your connection and try again.</p>
            </div>
        `;
    });
}

function displayEmployeeSummary(data) {
    const employee = data.employee;
    const summaries = data.summaries;
    const monthly_totals = data.monthly_totals;
    const monthYear = data.month_year;
    
    // Display employee information
    document.getElementById('employeeInfoCard').innerHTML = `
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 15px;">
            <img src="uploads/default-image.jpg" 
                 alt="${employee.name}" 
                 style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #0ea5e9; box-shadow: 0 4px 10px rgba(0,0,0,0.1);"
                 onerror="this.src='uploads/default-image.jpg'">
            <div style="flex: 1;">
                <h3 style="margin: 0 0 8px 0; font-size: 1.5rem; color: #1e293b;">${employee.name}</h3>
                <p style="margin: 0; color: #64748b; font-size: 1rem;">${employee.position}</p>
            </div>
        </div>
        <div class="employee-info-grid">
            <div class="info-item">
                <span class="info-label">Daily Basic Pay:</span>
                <span class="info-value">₱${parseFloat(employee.basic_pay).toFixed(2)}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Period:</span>
                <span class="info-value">${monthYear}</span>
            </div>
        </div>
    `;
    
    // Display pay period summaries with overtime and late deductions
    let summaryHTML = '';
    
    if (summaries.length > 0) {
        summaryHTML = `<div class="summary-grid">`;
        
        summaries.forEach(summary => {
            summaryHTML += `
                <div class="summary-card">
                    <div class="period-title">
                        ${summary.period} (Cut-off: ${new Date(summary.cutoff_date).toLocaleDateString()})
                    </div>
                    <div class="summary-details">
                        <div class="summary-item">
                            <span class="summary-label">Working Days:</span>
                            <span class="summary-value">${summary.working_days}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Present Days:</span>
                            <span class="summary-value">${summary.present_days}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Daily Rate:</span>
                            <span class="summary-amount amount-neutral">₱${summary.daily_basic_pay}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Basic Pay:</span>
                            <span class="summary-amount amount-positive">₱${summary.actual_basic_pay}</span>
                        </div>
                        <div class="summary-item overtime">
                            <span class="summary-label">Overtime Pay:</span>
                            <span class="summary-amount">+₱${summary.overtime_pay}</span>
                        </div>
                        <div class="summary-item late-deduction">
                            <span class="summary-label">Late Deductions:</span>
                            <span class="summary-amount">-₱${summary.late_deductions}</span>
                        </div>
                        <div class="summary-item adjusted-pay">
                            <span class="summary-label">Adjusted Basic Pay:</span>
                            <span class="summary-amount">₱${summary.adjusted_basic_pay}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">SSS Deduction:</span>
                            <span class="summary-amount amount-negative">-₱${summary.sss}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Pag-Ibig Deduction:</span>
                            <span class="summary-amount amount-negative">-₱${summary.pag_ibig}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">PhilHealth Deduction:</span>
                            <span class="summary-amount amount-negative">-₱${summary.philhealth}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Other Deductions:</span>
                            <span class="summary-amount amount-negative">-₱${summary.other_deduction}</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Total Deductions:</span>
                            <span class="summary-amount amount-negative">-₱${summary.total_deductions}</span>
                        </div>
                    </div>
                    <div class="net-pay-section">
                        <div class="net-pay-label">NET PAY FOR ${summary.period.toUpperCase()}</div>
                        <div class="net-pay-amount">₱${summary.net_pay}</div>
                    </div>
                </div>
            `;
        });
        
        summaryHTML += `</div>`;
        
        // Add monthly summary
        summaryHTML += `
            <div class="monthly-summary">
                <div class="period-title" style="color: #0ea5e9; border-bottom-color: #0ea5e9;">Monthly Summary - ${monthYear}</div>
                <div class="monthly-summary-grid">
                    <div class="monthly-item">
                        <div class="monthly-label">Total Working Days</div>
                        <div class="monthly-value">${monthly_totals.total_working_days}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Total Present Days</div>
                        <div class="monthly-value">${monthly_totals.total_present_days}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Total Basic Pay</div>
                        <div class="monthly-value amount-neutral">₱${monthly_totals.total_basic_pay}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Total Overtime</div>
                        <div class="monthly-value amount-positive">+₱${monthly_totals.total_overtime}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Total Late Deductions</div>
                        <div class="monthly-value amount-negative">-₱${monthly_totals.total_late_deductions}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Adjusted Pay</div>
                        <div class="monthly-value monthly-net">₱${monthly_totals.total_adjusted_pay}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Total Deductions</div>
                        <div class="monthly-value monthly-deductions">₱${monthly_totals.total_deductions}</div>
                    </div>
                    <div class="monthly-item">
                        <div class="monthly-label">Total Net Pay</div>
                        <div class="monthly-value monthly-net">₱${monthly_totals.total_net_pay}</div>
                    </div>
                </div>
            </div>
        `;
    } else {
        summaryHTML = `
            <div class="no-summary">
                <i class="fas fa-file-invoice-dollar" style="font-size: 4rem; color: #9ca3af; margin-bottom: 1rem;"></i>
                <h3 style="color: #6b7280; margin-bottom: 0.5rem; font-size: 1.5rem;">No Payroll Data Available</h3>
                <p style="font-size: 1.1rem;">No payroll summary data found for the selected period.</p>
            </div>
        `;
    }
    
    document.getElementById('summaryContent').innerHTML = summaryHTML;
}

function printSummary() {
    const printWindow = window.open('', '_blank');
    const employeeName = document.getElementById('summaryModalTitle').textContent.replace('Salary Summary - ', '');
    const monthYear = document.querySelector('.monthly-summary .period-title') ? 
        document.querySelector('.monthly-summary .period-title').textContent.replace('Monthly Summary - ', '') : 
        new Date().toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
    
    // Get the summary content HTML
    const summaryContent = document.getElementById('summaryContent').innerHTML;
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Employee Salary Summary - ${employeeName}</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 20px; 
                    color: #333;
                    line-height: 1.4;
                }
                .print-header { 
                    text-align: center; 
                    margin-bottom: 30px; 
                    border-bottom: 3px solid #333; 
                    padding-bottom: 15px;
                }
                .print-title { 
                    font-size: 28px; 
                    font-weight: bold; 
                    margin-bottom: 10px; 
                    color: #1f2937;
                }
                .print-subtitle { 
                    font-size: 18px; 
                    color: #6b7280;
                    margin-bottom: 5px;
                }
                .employee-info { 
                    margin-bottom: 25px; 
                    padding: 20px; 
                    background: #f8fafc; 
                    border-radius: 8px;
                    border-left: 4px solid #3b82f6;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 15px;
                }
                .info-item {
                    margin-bottom: 8px;
                }
                .info-label {
                    font-weight: bold;
                    color: #475569;
                    font-size: 14px;
                }
                .summary-grid { 
                    display: grid; 
                    grid-template-columns: 1fr 1fr; 
                    gap: 20px; 
                    margin-bottom: 25px;
                }
                .summary-card { 
                    border: 2px solid #e2e8f0; 
                    padding: 20px; 
                    border-radius: 8px;
                    background: #fff;
                }
                .period-title { 
                    font-weight: bold; 
                    margin-bottom: 15px; 
                    border-bottom: 2px solid #e5e7eb; 
                    padding-bottom: 10px;
                    font-size: 18px;
                    color: #1f2937;
                }
                .summary-details { 
                    display: grid; 
                    grid-template-columns: 1fr 1fr; 
                    gap: 12px;
                    margin-bottom: 15px;
                }
                .summary-item { 
                    margin-bottom: 8px;
                }
                .summary-label { 
                    font-size: 13px; 
                    color: #6b7280;
                    margin-bottom: 3px;
                }
                .summary-value { 
                    font-weight: bold;
                    font-size: 14px;
                }
                .summary-amount { 
                    font-weight: bold;
                    font-size: 14px;
                }
                .amount-positive { color: #059669; }
                .amount-negative { color: #dc2626; }
                .amount-neutral { color: #374151; }
                .overtime .summary-amount { color: #059669; }
                .late-deduction .summary-amount { color: #dc2626; }
                .adjusted-pay .summary-amount { color: #7c3aed; font-weight: 700; }
                .net-pay-section { 
                    background: #ecfdf5; 
                    padding: 15px; 
                    border-radius: 6px; 
                    text-align: center; 
                    margin-top: 15px;
                    border: 1px solid #10b981;
                }
                .net-pay-label { 
                    font-size: 14px; 
                    color: #065f46; 
                    margin-bottom: 8px;
                    font-weight: bold;
                }
                .net-pay-amount { 
                    font-size: 20px; 
                    font-weight: bold; 
                    color: #065f46;
                }
                .monthly-summary { 
                    background: #f0f9ff; 
                    border: 2px solid #0ea5e9; 
                    border-radius: 8px; 
                    padding: 20px;
                    margin-top: 20px;
                }
                .monthly-summary-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 20px;
                    text-align: center;
                }
                .monthly-item {
                    display: flex;
                    flex-direction: column;
                }
                .monthly-label {
                    font-size: 14px;
                    color: #475569;
                    margin-bottom: 8px;
                    font-weight: bold;
                }
                .monthly-value {
                    font-size: 18px;
                    font-weight: bold;
                }
                .monthly-net { color: #059669; }
                .monthly-deductions { color: #dc2626; }
                .monthly-periods { color: #7c3aed; }
                @media print {
                    body { margin: 0; padding: 15px; }
                    .summary-grid { break-inside: avoid; }
                    .summary-card { break-inside: avoid; }
                    .print-header { margin-bottom: 20px; }
                }
                @page {
                    size: portrait;
                    margin: 1cm;
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <div class="print-title">Employee Salary Summary</div>
                <div class="print-subtitle">${employeeName}</div>
                <div class="print-subtitle">${monthYear}</div>
                <div class="print-subtitle">Generated on: ${new Date().toLocaleDateString()}</div>
            </div>
            
            ${document.getElementById('employeeInfoCard').outerHTML}
            ${summaryContent}
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// ===== Notification System =====
class NotificationSystem {
  constructor() {
    this.container = document.getElementById('notificationContainer');
    this.notifications = [];
  }

  show(message, type = 'success', title = '', duration = 5000) {
    const notification = this.createNotification(message, type, title, duration);
    this.container.appendChild(notification);
    this.notifications.push(notification);

    // Trigger animation
    setTimeout(() => {
      notification.classList.add('show');
    }, 100);

    // Auto remove
    if (duration > 0) {
      setTimeout(() => {
        this.remove(notification);
      }, duration);
    }

    return notification;
  }

  createNotification(message, type, title, duration) {
    const notification = document.createElement('div');
    notification.className = `notification-bubble ${type}`;

    const icons = {
      success: 'fas fa-check',
      error: 'fas fa-times',
      warning: 'fas fa-exclamation',
      info: 'fas fa-info'
    };

    const titles = {
      success: title || 'Success',
      error: title || 'Error',
      warning: title || 'Warning',
      info: title || 'Information'
    };

    notification.innerHTML = `
      <div class="notification-icon">
        <i class="${icons[type]}"></i>
      </div>
      <div class="notification-content">
        <div class="notification-title">${titles[type]}</div>
        <div class="notification-message">${message}</div>
      </div>
      <button class="notification-close" onclick="notifications.remove(this.parentElement)">
        <i class="fas fa-times"></i>
      </button>
      ${duration > 0 ? `<div class="notification-progress" style="width: 100%; animation: shrink ${duration}ms linear forwards;"></div>` : ''}
    `;

    return notification;
  }

  remove(notification) {
    if (!notification || !notification.parentElement) return;

    notification.style.transform = 'translateX(100%)';
    notification.style.opacity = '0';

    setTimeout(() => {
      if (notification.parentElement) {
        notification.parentElement.removeChild(notification);
      }
      const index = this.notifications.indexOf(notification);
      if (index > -1) {
        this.notifications.splice(index, 1);
      }
    }, 300);
  }

  success(message, title = '') {
    return this.show(message, 'success', title);
  }

  error(message, title = '') {
    return this.show(message, 'error', title);
  }

  warning(message, title = '') {
    return this.show(message, 'warning', title);
  }

  info(message, title = '') {
    return this.show(message, 'info', title);
  }
}

// Add CSS animation for progress bar
const style = document.createElement('style');
style.textContent = `
  @keyframes shrink {
    from { width: 100%; }
    to { width: 0%; }
  }
  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
`;
document.head.appendChild(style);

// Initialize notification system
const notifications = new NotificationSystem();

// ===== Sidebar toggle and persistent state =====
(function() {
  const body = document.body;
  const toggleBtn = document.getElementById('sidebarToggle');
  
  // Restore state from localStorage
  const saved = localStorage.getItem('sidebarCollapsed');
  if (saved === 'true') { 
    body.classList.add('sidebar-collapsed'); 
  }

  // Position the toggle button initially
  updateTogglePosition();

  // Handle toggle button click
  toggleBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    body.classList.toggle('sidebar-collapsed');
    localStorage.setItem('sidebarCollapsed', body.classList.contains('sidebar-collapsed'));
    updateTogglePosition();
  });

  // Update button position when window resizes
  window.addEventListener('resize', updateTogglePosition);
})();

// Function to position the toggle button correctly
function updateTogglePosition() {
  const toggle = document.getElementById('sidebarToggle');
  if (!toggle) return;
  
  const isCollapsed = document.body.classList.contains('sidebar-collapsed');
  const sidebarWidth = isCollapsed ? 
    parseInt(getComputedStyle(document.documentElement)
      .getPropertyValue('--sidebar-collapsed')) : 
    parseInt(getComputedStyle(document.documentElement)
      .getPropertyValue('--sidebar-expanded'));
  
  toggle.style.left = `${sidebarWidth - 14}px`; // Adjust for half the button width
}

// Global variable to store current employee number for attendance lookup
let currentEmployeeNumber = '';

// Function to get attendance data via AJAX
function getAttendanceData(employeeNumber, year, month, day) {
  // Use the same page to handle the AJAX request
  return fetch('', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `ajax=get_attendance&employee_number=${encodeURIComponent(employeeNumber)}&year=${year}&month=${month}&day=${day}`
  })
  .then(response => response.json())
  .then(data => {
    return data && typeof data === 'object' ? data : null;
  })
  .catch(() => null);
}

// Function to save attendance edits
function saveAttendanceEdit(employeeNumber, date, timeIn, timeOut, status) {
  // Show loading notification
  const loadingNotification = notifications.info('Saving attendance record...', 'Please wait');
  
  // Validate inputs
  if (status === 'Present' && (!timeIn || !timeOut)) {
    notifications.warning('For "Present" status, both Time In and Time Out are required.', 'Validation');
    return;
  }
  
  // Prepare the data
  const formData = new FormData();
  formData.append('ajax', 'save_attendance_edit');
  formData.append('employee_number', employeeNumber);
  formData.append('date', date);
  formData.append('time_in', timeIn);
  formData.append('time_out', timeOut);
  formData.append('status', status);
  
  // Extract day from date for UI update
  const day = parseInt(date.split('-')[2]);
  
  // Send the request
  fetch('Admin.php', {
    method: 'POST',
    body: formData
  })
  .then(response => {
    if (!response.ok) {
      throw new Error('Network response was not ok');
    }
    return response.json();
  })
  .then(data => {
    // Remove loading notification
    if (loadingNotification) {
      notifications.remove(loadingNotification);
    }
    
    if (data.success) {
      notifications.success('Attendance record updated successfully!', 'Success');
      
      // Hide the edit row
      const editRow = document.getElementById(`edit-row-${day}`);
      if (editRow) {
        editRow.style.display = 'none';
      }
      
      // Show and update the view row
      const viewRow = document.getElementById(`view-row-${day}`);
      if (viewRow) {
        viewRow.style.display = 'table-row';
        
        // Update the displayed values
        const statusCell = viewRow.cells[1];
        const timeInCell = viewRow.cells[2];
        const timeOutCell = viewRow.cells[3];
        
        if (statusCell) {
          statusCell.innerHTML = `<span style="color: #28a745; font-weight: 500;">${status}</span>`;
        }
        
        if (timeInCell) {
          timeInCell.innerHTML = timeIn ? 
            `<span style="color: #28a745;">${timeIn}</span>` : 
            '<span class="no-attendance">--:--</span>';
        }
        
        if (timeOutCell) {
          timeOutCell.innerHTML = timeOut ? 
            `<span style="color: #28a745;">${timeOut}</span>` : 
            '<span class="no-attendance">--:--</span>';
        }
        
        // Update the edit button's data attribute
        const editButton = viewRow.querySelector('button');
        if (editButton) {
          const updatedData = {
            status: status,
            time_in: timeIn,
            time_out: timeOut
          };
          editButton.setAttribute('data-attendance', JSON.stringify(updatedData));
        }
      }
    } else {
      notifications.error(data.message || 'Error updating attendance record.', 'Error');
    }
  })
  .catch(error => {
    // Remove loading notification
    if (loadingNotification) {
      notifications.remove(loadingNotification);
    }
    
    console.error('Error:', error);
    notifications.error('An error occurred while updating the record. Please try again.', 'Server Error');
  });
}

// Function to handle edit button click
function editDayAttendance(button) {
  const day = button.getAttribute('data-day');
  let currentData = null;
  
  try {
    currentData = JSON.parse(button.getAttribute('data-attendance'));
  } catch (e) {
    console.error("Error parsing attendance data:", e);
  }
  
  // Hide the view row
  document.getElementById(`view-row-${day}`).style.display = 'none';
  
  // Show the edit row
  const editRow = document.getElementById(`edit-row-${day}`);
  editRow.style.display = 'table-row';
  
  // Populate the inputs with current values
  if (currentData) {
    if (document.getElementById(`edit-time-in-${day}`)) {
      document.getElementById(`edit-time-in-${day}`).value = currentData.time_in || '';
    }
    if (document.getElementById(`edit-time-out-${day}`)) {
      document.getElementById(`edit-time-out-${day}`).value = currentData.time_out || '';
    }
    if (document.getElementById(`edit-status-${day}`)) {
      document.getElementById(`edit-status-${day}`).value = currentData.status || 'Present';
    }
  }
}

// Function to cancel editing
function cancelEdit(day) {
  try {
    // Hide the edit row
    const editRow = document.getElementById(`edit-row-${day}`);
    if (editRow) {
      editRow.style.display = 'none';
    } else {
      console.warn(`Edit row for day ${day} not found`);
    }
    
    // Show the view row
    const viewRow = document.getElementById(`view-row-${day}`);
    if (viewRow) {
      viewRow.style.display = 'table-row';
    } else {
      console.warn(`View row for day ${day} not found`);
    }
    
    // Optional: Show a notification
    notifications.info('Edit cancelled', 'No changes were made');
  } catch (error) {
    console.error('Error in cancelEdit:', error);
    notifications.error('An error occurred while cancelling the edit.', 'Error');
  }
}

// Function to update the time logs display with edit capabilities
async function updateTimeLogsDisplay() {
  const month = document.getElementById('log_month').value;
  const year = document.getElementById('log_year').value;
  const tbody = document.getElementById('timeLogsBody');
  
  if (!currentEmployeeNumber) {
    populateEmptyTimeLogsForm(month, year);
    return;
  }
  
  const daysInMonth = new Date(year, month, 0).getDate();
  let html = '';
  
  for (let day = 1; day <= daysInMonth; day++) {
    const date = `${year}-${month.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
    const attendanceData = await getAttendanceData(currentEmployeeNumber, year, month, day);
    
    // View row (display only)
    html += `
      <tr id="view-row-${day}" class="day-row">
        <td style="padding: 8px; vertical-align: top; font-weight: 600; background: #f1f3f4;">${day}</td>
        <td style="padding: 8px;">
          ${attendanceData ? `<span style="color: #28a745; font-weight: 500;">${attendanceData.status || 'Present'}</span>` : '<span class="no-attendance">No data</span>'}
        </td>
        <td style="padding: 8px;">
          ${attendanceData && attendanceData.time_in ? `<span style="color: #28a745;">${attendanceData.time_in}</span>` : '<span class="no-attendance">--:--</span>'}
        </td>
        <td style="padding: 8px;">
          ${attendanceData && attendanceData.time_out ? `<span style="color: #28a745;">${attendanceData.time_out}</span>` : '<span class="no-attendance">--:--</span>'}
        </td>
        <td style="padding: 8px;">
          <button class="btn-small btn-primary" data-day="${day}" data-attendance='${JSON.stringify(attendanceData || null)}' onclick="editDayAttendance(this)">
            <i class="fas fa-edit"></i> Edit
          </button>
        </td>
      </tr>
    `;
    
    // Edit row (hidden by default)
    html += `
      <tr id="edit-row-${day}" style="display: none;" class="manual-entry">
        <td style="padding: 8px; vertical-align: top; font-weight: 600; background: #f1f3f4;">${day}</td>
        <td style="padding: 8px;">
          <select id="edit-status-${day}" class="edit-control">
            <option value="Present">Present</option>
            <option value="Absent">Absent</option>
            <option value="Late">Late</option>
            <option value="Half Day">Half Day</option>
            <option value="Leave">Leave</option>
          </select>
        </td>
        <td style="padding: 8px;">
          <input type="time" id="edit-time-in-${day}" class="edit-control">
        </td>
        <td style="padding: 8px;">
          <input type="time" id="edit-time-out-${day}" class="edit-control">
        </td>
        <td style="padding: 8px;">
          <button class="btn-small btn-success" onclick="saveAttendanceEdit('${currentEmployeeNumber}', '${date}', 
                  document.getElementById('edit-time-in-${day}').value,
                  document.getElementById('edit-time-out-${day}').value,
                  document.getElementById('edit-status-${day}').value)">
            <i class="fas fa-save"></i> Save
          </button>
          <button class="btn-small btn-danger" onclick="cancelEdit(${day})">
            <i class="fas fa-times"></i> Cancel
          </button>
        </td>
      </tr>
    `;
  }
  
  tbody.innerHTML = html;
  
  // If we have attendance data, pre-select the status values
  for (let day = 1; day <= daysInMonth; day++) {
    const date = `${year}-${month.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
    const attendanceData = await getAttendanceData(currentEmployeeNumber, year, month, day);
    
    if (attendanceData && document.getElementById(`edit-status-${day}`)) {
      document.getElementById(`edit-status-${day}`).value = attendanceData.status || 'Present';
    }
    if (attendanceData && attendanceData.time_in && document.getElementById(`edit-time-in-${day}`)) {
      document.getElementById(`edit-time-in-${day}`).value = attendanceData.time_in;
    }
    if (attendanceData && attendanceData.time_out && document.getElementById(`edit-time-out-${day}`)) {
      document.getElementById(`edit-time-out-${day}`).value = attendanceData.time_out;
    }
  }
}

// Function to populate empty form when no employee is selected
function populateEmptyTimeLogsForm(month, year) {
  const tbody = document.getElementById('timeLogsBody');
  const daysInMonth = new Date(year, month, 0).getDate();
  
  let html = '';
  
  for (let day = 1; day <= daysInMonth; day++) {
    html += `
      <tr class="day-row">
        <td style="padding: 8px; vertical-align: top; font-weight: 600; background: #f1f3f4;">${day}</td>
        <td style="padding: 8px;"><span class="no-attendance">No employee selected</span></td>
        <td style="padding: 8px;"><span class="no-attendance">--:--</span></td>
        <td style="padding: 8px;"><span class="no-attendance">--:--</span></td>
        <td style="padding: 8px;"><span class="no-attendance">--</span></td>
      </tr>
    `;
  }
  
  tbody.innerHTML = html;
}

// Initialize on load
window.addEventListener('load', function() {
  updateTogglePosition();
  
  // ===== General UI / Helpers =====
  (function() {
    function updateTime() {
      const el = document.getElementById('time');
      if (!el) return;
      el.textContent = new Date().toLocaleString();
    }
    updateTime();
    setInterval(updateTime, 1000);
  })();

  // Initialize time logs display
  updateTimeLogsDisplay();

  // ===== Modal Event Listeners =====
  // Close summary modal when clicking close button
  document.getElementById('closeSummaryModal').addEventListener('click', hideEmployeeSummary);
  
  // Close summary modal when clicking outside
  document.getElementById('employeeSummaryModal').addEventListener('click', function(e) {
    if (e.target === this) {
      hideEmployeeSummary();
    }
  });

  // Close summary modal with Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      hideEmployeeSummary();
    }
  });

  // ===== Add User Modal Flow =====
  (function(){
    const addBtn = document.getElementById('addUserButton');
    const addModal = document.getElementById('addUserModal');
    const addForm = document.getElementById('addUserForm');
    const closeAdd = document.getElementById('closeModal');

    function validatePassword() {
      const password = document.getElementById('password').value;
      const criteria = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
      if (!criteria.test(password)) {
        notifications.error('Password must be at least 8 characters, include uppercase, lowercase, number, and special character.', 'Invalid Password');
        return false;
      }
      return true;
    }

    window.calculateAge = function() {
      const dob = document.getElementById('dob').value;
      if (!dob) return;
      const d = new Date(dob);
      const t = new Date();
      let age = t.getFullYear() - d.getFullYear();
      const m = t.getMonth() - d.getMonth();
      if (m < 0 || (m === 0 && t.getDate() < d.getDate())) age--;
      document.getElementById('age').value = age;
    }

    if (addBtn) addBtn.addEventListener('click', () => {
      fetch('getNextEmployeeNumber.php')
        .then(r => r.text())
        .then(num => {
          document.getElementById('employee_number').value = num;
          addModal.style.display = 'block';
        })
        .catch(() => notifications.error('Error fetching next employee number.', 'Connection Error'));
    });

    if (closeAdd) closeAdd.addEventListener('click', () => {
      addModal.style.display = 'none';
      addForm.reset();
    });

    if (addForm) addForm.addEventListener('submit', function(e) {
      e.preventDefault();
      if (!validatePassword()) return;
      const data = new FormData(addForm);
      fetch('Add_User_Admin.php', { method: 'POST', body: data })
        .then(r => r.text())
        .then(msg => { 
          notifications.success('Employee added successfully!', 'Success');
          addModal.style.display = 'none'; 
          addForm.reset(); 
          setTimeout(() => location.reload(), 1500);
        })
        .catch(() => notifications.error('Error adding employee.', 'Server Error'));
    });

    window.addEventListener('click', (e) => {
      if (e.target === addModal) { addModal.style.display = 'none'; addForm.reset(); }
    });
  })();

  // ===== Edit / Delete / Restore Flow =====
  (function(){
    const editModal = document.getElementById('editUserModal');
    const editForm = document.getElementById('editUserForm');
    const closeEdit = document.getElementById('closeEditModal');
    const exitTop = document.getElementById('exitEditTop');

    document.querySelectorAll('.edit-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        currentEmployeeNumber = id; // Store for attendance lookup
        
        fetch('getEmployeeData.php?employee_id=' + encodeURIComponent(id))
          .then(r => r.json())
          .then(d => {
            document.getElementById('edit_employee_number').value = d.employee_number || '';
            document.getElementById('edit_name').value = d.name || '';
            document.getElementById('edit_position').value = d.position || '';
            document.getElementById('edit_status').value = d.status || 'Active';
            if (d.basic_pay) document.getElementById('edit_basic_pay').value = d.basic_pay;
            if (d.sss) document.getElementById('edit_sss').value = d.sss;
            if (d.pag_ibig) document.getElementById('edit_pag_ibig').value = d.pag_ibig;
            if (d.philhealth) document.getElementById('edit_philhealth').value = d.philhealth;
            if (d.other_deduction) document.getElementById('edit_other_deduction').value = d.other_deduction;
            
            // Update time logs with attendance data
            updateTimeLogsDisplay();
            
            editModal.style.display = 'block';
          })
          .catch(() => notifications.error('Error fetching employee data.', 'Server Error'));
      });
    });

    // Add event listeners for summary buttons
    document.querySelectorAll('.summary-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const name = btn.getAttribute('data-name');
        showEmployeeSummary(id, name);
      });
    });

    if (closeEdit) closeEdit.addEventListener('click', () => { 
      editModal.style.display = 'none'; 
      editForm.reset(); 
      currentEmployeeNumber = '';
    });
    
    if (exitTop) exitTop.addEventListener('click', () => { 
      editModal.style.display = 'none'; 
      editForm.reset(); 
      currentEmployeeNumber = '';
    });

    if (editForm) editForm.addEventListener('submit', function(e) {
      e.preventDefault();
      
      // Show loading notification
      const loadingNotification = notifications.info('Saving employee data...', 'Please wait');
      
      const data = new FormData(editForm);
      
      fetch('editEmployee.php', { 
        method: 'POST', 
        body: data 
      })
      .then(response => {
        if (!response.ok) {
          throw new Error('Network response was not ok: ' + response.statusText);
        }
        return response.text();
      })
      .then(responseText => { 
        // Remove loading notification
        if (loadingNotification) {
          notifications.remove(loadingNotification);
        }
        
        notifications.success('Employee updated successfully!', 'Success');
        editModal.style.display = 'none'; 
        currentEmployeeNumber = '';
        
        // Reload the page after a short delay
        setTimeout(() => location.reload(), 1500); 
      })
      .catch(error => {
        // Remove loading notification
        if (loadingNotification) {
          notifications.remove(loadingNotification);
        }
        
        console.error("Error submitting form:", error);
        notifications.error('Error updating employee: ' + error.message, 'Server Error');
      });
    });

    document.querySelectorAll('.delete-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const name = btn.closest('tr').querySelector('td:nth-child(2)').textContent;
        
        if (confirm(`Are you sure you want to delete employee "${name}"? This action can be undone by restoring the employee.`)) {
          fetch('deleteEmployee.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'employee_id=' + encodeURIComponent(id)
          })
          .then(r => r.text())
          .then(() => { 
            notifications.success(`Employee "${name}" has been deleted successfully.`, 'Employee Deleted');
            setTimeout(() => location.reload(), 1500); 
          })
          .catch(() => notifications.error('Error deleting employee.', 'Server Error'));
        }
      });
    });

    document.querySelectorAll('.restore-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const name = btn.closest('tr').querySelector('td:nth-child(2)').textContent;
        
        if (confirm(`Are you sure you want to restore employee "${name}"?`)) {
          fetch('restoreEmployee.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'employee_id=' + encodeURIComponent(id)
          })
          .then(r => r.text())
          .then(() => { 
            notifications.success(`Employee "${name}" has been restored successfully.`, 'Employee Restored');
            setTimeout(() => location.reload(), 1500); 
          })
          .catch(() => notifications.error('Error restoring employee.', 'Server Error'));
        }
      });
    });

    window.addEventListener('click', (e) => {
      if (e.target === editModal) { 
        editModal.style.display = 'none'; 
        editForm.reset(); 
        currentEmployeeNumber = '';
      }
    });
  })();

  // ===== Search and Filter Enhancement =====
  (function(){
    const searchInput = document.querySelector('input[name="search"]');
    const filterSelect = document.querySelector('select[name="filter"]');
    let searchTimeout;

    function performSearch() {
      const search = searchInput.value.trim();
      const filter = filterSelect.value;
      const url = new URL(window.location);
      
      if (search) {
        url.searchParams.set('search', search);
      } else {
        url.searchParams.delete('search');
      }
      
      if (filter !== 'all') {
        url.searchParams.set('filter', filter);
      } else {
        url.searchParams.delete('filter');
      }
      
      url.searchParams.delete('page'); // Reset to first page
      window.location.href = url.toString();
    }

    if (searchInput) {
      searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performSearch, 500); // Debounce search
      });
      
      searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
          clearTimeout(searchTimeout);
          performSearch();
        }
      });
    }

    if (filterSelect) {
      filterSelect.addEventListener('change', performSearch);
    }
  })();

  // ===== Enhanced Table Interactions =====
  (function(){
    // Add hover effects and click handlers for better UX
    document.querySelectorAll('tbody tr').forEach(row => {
      if (!row.querySelector('td[colspan]')) { // Skip "no data" rows
        row.addEventListener('mouseenter', function() {
          this.style.backgroundColor = '#f8f9fa';
        });
        
        row.addEventListener('mouseleave', function() {
          this.style.backgroundColor = '';
        });
      }
    });

    // Add keyboard navigation for accessibility
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        // Close any open modals
        const modals = document.querySelectorAll('[id$="Modal"]');
        modals.forEach(modal => {
          if (modal.style.display === 'block') {
            modal.style.display = 'none';
            const form = modal.querySelector('form');
            if (form) form.reset();
            currentEmployeeNumber = '';
          }
        });
      }
    });
  })();

  // ===== URL Parameter Handling =====
  (function(){
    const urlParams = new URLSearchParams(window.location.search);
    
    // Show success/error messages from URL parameters
    if (urlParams.get('success')) {
      const successMsg = urlParams.get('success');
      notifications.success(decodeURIComponent(successMsg), 'Operation Successful');
      
      // Clean URL
      urlParams.delete('success');
      const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
      window.history.replaceState({}, '', newUrl);
    }
    
    if (urlParams.get('error')) {
      const errorMsg = urlParams.get('error');
      notifications.error(decodeURIComponent(errorMsg), 'Operation Failed');
      
      // Clean URL
      urlParams.delete('error');
      const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
      window.history.replaceState({}, '', newUrl);
    }
  })();
});

// ===== Utility Functions =====
function formatCurrency(amount) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP'
  }).format(amount || 0);
}

function formatDate(dateString) {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
}

function formatTime(timeString) {
  if (!timeString) return '--:--';
  return new Date('2000-01-01 ' + timeString).toLocaleTimeString('en-PH', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: true
  });
}
</script>

</body>
</html>

<?php
// Close database connections
if (isset($result) && $result) $result->close();
if (isset($deletedResult) && $deletedResult) $deletedResult->close();
if (isset($countResult) && $countResult) $countResult->close();
if (isset($conn) && $conn) $conn->close();
?>