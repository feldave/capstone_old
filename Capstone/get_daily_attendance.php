<?php
include('config.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$$day = isset($$ _POST['day']) ? intval($_POST['day']) : 0;
$$month = isset($$ _POST['month']) ? intval($_POST['month']) : 0;
$$year = isset($$ _POST['year']) ? intval($_POST['year']) : 0;

if ($day < 1 || $day > 31 || $month < 1 || $month > 12 || $year < 2000) {
    echo json_encode(['success' => false, 'message' => 'Invalid date parameters']);
    exit();
}

// Format the date
$date = sprintf('%04d-%02d-%02d', $$year,$$ month, $day);

try {
    // Query to get attendance with employee details
    $query = "
        SELECT 
            a.employee_number,
            a.time_in,
            a.time_out,
            a.status,
            e.name,
            e.position
        FROM attendance a
        INNER JOIN employees e ON a.employee_number = e.employee_number
        WHERE a.date = ? 
        AND e.is_deleted = 0
        AND a.status IN ('Present', 'Late', 'Half Day')
        ORDER BY a.time_in ASC
    ";
    
    $$stmt =$$ mysqli->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Database error: " . $mysqli->error);
    }
    
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $$result =$$ stmt->get_result();
    
    $attendance = [];
    while ($$row =$$ result->fetch_assoc()) {
        $attendance[] = [
            'employee_number' => $row['employee_number'],
            'name' => $row['name'],
            'position' => $row['position'],
            'time_in' => $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : null,
            'time_out' => $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : null,
            'status' => $row['status']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'date' => $date,
        'attendance' => $attendance,
        'count' => count($attendance)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching attendance: ' . $e->getMessage()
    ]);
}

$mysqli->close();
?>
