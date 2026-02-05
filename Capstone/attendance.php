<?php
include('config.php');
session_start();

// Process attendance submission
$message = '';
$message_type = ''; // success or error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle regular form submission (manual entry)
    if (isset($_POST['employee_number'])) {
        $employee_number = trim($_POST['employee_number']);
        
        if (!empty($employee_number)) {
            processAttendance($employee_number);
        } else {
            $message = "Please enter your employee number.";
            $message_type = "error";
        }
        
        // If this is an AJAX request, return JSON response
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode([
                'message' => $message,
                'message_type' => $message_type,
                'employee_name' => isset($employee['name']) ? $employee['name'] : '',
                'action' => isset($attendance) && empty($attendance['time_out']) ? 'time_out' : 'time_in',
                'recorded_time' => isset($current_time) ? $current_time : ''
            ]);
            exit;
        }
    }
}

function processAttendance($employee_number) {
    global $mysqli, $message, $message_type, $current_time;
    
    // Check if employee exists and is active
    $query = "SELECT * FROM employees WHERE employee_number = ? AND status = 'Active' AND is_deleted = 0";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('s', $employee_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();
        
        // Use client-provided time instead of server time
        $current_time = isset($_POST['client_time']) ? $_POST['client_time'] : date('H:i:s');
        $current_date = date('Y-m-d'); // Still use server date to prevent manipulation
        
        // Check if already timed in today
        $check_query = "SELECT * FROM attendance WHERE employee_number = ? AND date = ?";
        $check_stmt = $mysqli->prepare($check_query);
        $check_stmt->bind_param('ss', $employee_number, $current_date);
        $check_stmt->execute();
        $attendance_result = $check_stmt->get_result();
        
        if ($attendance_result->num_rows > 0) {
            // Already timed in, check if timed out
            $attendance = $attendance_result->fetch_assoc();
            
            if (empty($attendance['time_out'])) {
                // Time out
                $update_query = "UPDATE attendance SET time_out = ? WHERE employee_number = ? AND date = ?";
                $update_stmt = $mysqli->prepare($update_query);
                $update_stmt->bind_param('sss', $current_time, $employee_number, $current_date);
                
                if ($update_stmt->execute()) {
                    $message = "Time out recorded successfully for " . htmlspecialchars($employee['name']);
                    $message_type = "success";
                } else {
                    $message = "Error recording time out. Please try again.";
                    $message_type = "error";
                }
            } else {
                // Already timed in and out today
                $message = "You have already completed your attendance for today.";
                $message_type = "error";
            }
        } else {
            // Time in
            $insert_query = "INSERT INTO attendance (employee_number, date, time_in, status) VALUES (?, ?, ?, 'Present')";
            $insert_stmt = $mysqli->prepare($insert_query);
            $insert_stmt->bind_param('sss', $employee_number, $current_date, $current_time);
            
            if ($insert_stmt->execute()) {
                $message = "Time in recorded successfully for " . htmlspecialchars($employee['name']);
                $message_type = "success";
            } else {
                $message = "Error recording time in. Please try again.";
                $message_type = "error";
            }
        }
    } else {
        $message = "Invalid employee number or inactive account.";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Attendance System</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    :root {
      --brand: #df8013ff;
      --bg: #f6f7fb;
      --card: #ffffff;
      --text: #2d2d2d;
      --muted: #6b7280;
      --success: #10b981;
      --error: #ef4444;
      --warning: #f59e0b;
    }

    body {
      margin: 0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color: var(--text);
      background: var(--bg);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    .container {
      max-width: 500px;
      margin: 2rem auto;
      padding: 0 1rem;
    }

    .card {
      background: var(--card);
      border-radius: 12px;
      box-shadow: 0 6px 18px rgba(0,0,0,.06);
      padding: 2rem;
      text-align: center;
      transition: all 0.3s ease;
    }

    .logo {
      width: 80px;
      height: 80px;
      margin: 0 auto 1rem;
      display: block;
    }

    h1 {
      color: var(--brand);
      margin-bottom: 1.5rem;
    }

    .form-group {
      margin-bottom: 1.5rem;
      text-align: left;
    }

    label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
    }

    input[type="text"] {
      width: 100%;
      padding: 0.75rem;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 1.1rem;
      text-align: center;
      box-sizing: border-box;
      transition: border-color 0.3s;
    }

    input[type="text"]:focus {
      outline: none;
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(223, 128, 19, 0.2);
    }

    .btn {
      background: var(--brand);
      color: white;
      border: none;
      padding: 0.75rem 1.5rem;
      border-radius: 8px;
      font-size: 1.1rem;
      cursor: pointer;
      width: 100%;
      transition: background 0.2s;
    }

    .btn:hover {
      background: #c96f0f;
    }

    .btn:disabled {
      background: #ccc;
      cursor: not-allowed;
    }

    .message {
      padding: 0.75rem;
      border-radius: 8px;
      margin-bottom: 1rem;
      font-weight: 500;
      transition: all 0.3s ease;
      opacity: 0;
      height: 0;
      overflow: hidden;
    }

    .message.show {
      opacity: 1;
      height: auto;
      margin-bottom: 1rem;
    }

    .success {
      background: rgba(16, 185, 129, 0.1);
      color: var(--success);
      border: 1px solid var(--success);
    }

    .error {
      background: rgba(239, 68, 68, 0.1);
      color: var(--error);
      border: 1px solid var(--error);
    }

    .warning {
      background: rgba(245, 158, 11, 0.1);
      color: var(--warning);
      border: 1px solid var(--warning);
    }

    .datetime {
      margin-top: 1.5rem;
      color: var(--muted);
      font-size: 1.2rem;
    }

    footer.footer {
      background: var(--brand);
      color: #fff;
      text-align: center;
      padding: 1rem;
      margin-top: auto;
    }

    .status-indicator {
      margin-top: 1rem;
      padding: 0.5rem;
      border-radius: 6px;
      font-weight: bold;
    }

    .last-action {
      margin-top: 1rem;
      font-size: 0.9rem;
      color: var(--muted);
    }

    @media (max-width: 600px) {
      .container {
        margin: 1rem auto;
      }
      
      .card {
        padding: 1.5rem;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="card">
      <img src="/Capstone/Icons/logo.png" alt="Company Logo" class="logo">
      <h1>Attendance System</h1>
      
      <div id="message" class="message"></div>
      
      <!-- Attendance Form -->
      <form id="attendance-form" method="POST" action="">
        <div class="form-group">
          <label for="employee_number">Enter Your Employee Number</label>
          <input type="text" id="employee_number" name="employee_number" required autocomplete="off" autofocus>
          <input type="hidden" id="client_time" name="client_time" value="">
        </div>
        
        <button type="submit" class="btn" id="submit-btn">Submit Attendance</button>
      </form>
      
      <div id="status-indicator" class="status-indicator" style="display: none;"></div>
      
      <div class="datetime">
        <?php echo date('l, F j, Y'); ?><br>
        <span id="current-time"><?php echo date('h:i:s A'); ?></span>
      </div>
      
      <div id="last-action" class="last-action" style="display: none;"></div>
    </div>
  </div>
  
  <footer class="footer">
    COPYRIGHT © PAYROLL MANAGEMENT SYSTEM
  </footer>

  <script>
    // Initialize the application
    document.addEventListener('DOMContentLoaded', function() {
      // Update current time every second
      function updateTime() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        document.getElementById('current-time').textContent = timeStr;
      }
      
      setInterval(updateTime, 1000);
      
      // Manual form submission
      document.getElementById('attendance-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const employeeNumber = document.getElementById('employee_number').value;
        const submitBtn = document.getElementById('submit-btn');
        const messageDiv = document.getElementById('message');
        const statusIndicator = document.getElementById('status-indicator');
        const lastAction = document.getElementById('last-action');
        
        // Set the current client time
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const clientTime = `${hours}:${minutes}:${seconds}`;
        
        document.getElementById('client_time').value = clientTime;
        
        // Disable button during submission
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing...';
        
        // Show processing status
        statusIndicator.style.display = 'block';
        statusIndicator.textContent = 'Processing your attendance...';
        statusIndicator.style.background = 'rgba(223, 128, 19, 0.1)';
        statusIndicator.style.color = 'var(--brand)';
        
        // Create FormData object
        const formData = new FormData();
        formData.append('employee_number', employeeNumber);
        formData.append('client_time', clientTime);
        
        // Send AJAX request
        fetch('', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(response => response.json())
        .then(data => {
          // Update message
          messageDiv.textContent = data.message;
          messageDiv.className = `message ${data.message_type} show`;
          
          // Update status indicator based on response
          if (data.message_type === 'success') {
            statusIndicator.textContent = `Success! ${data.message}`;
            statusIndicator.style.background = 'rgba(16, 185, 129, 0.1)';
            statusIndicator.style.color = 'var(--success)';
            
            // Show last action with the recorded time
            lastAction.style.display = 'block';
            
            // Format the time for display (convert 24h to 12h format)
            const timeParts = data.recorded_time.split(':');
            let hours = parseInt(timeParts[0]);
            const minutes = timeParts[1];
            const seconds = timeParts[2];
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            const formattedTime = hours + ':' + minutes + ':' + seconds + ' ' + ampm;
            
            lastAction.textContent = `${data.employee_name} - ${data.action === 'time_in' ? 'Time In' : 'Time Out'} at ${formattedTime}`;
            
            // Clear input field after successful submission
            document.getElementById('employee_number').value = '';
          } else {
            statusIndicator.textContent = `Error: ${data.message}`;
            statusIndicator.style.background = 'rgba(239, 68, 68, 0.1)';
            statusIndicator.style.color = 'var(--error)';
          }
          
          // Hide message after 5 seconds
          setTimeout(() => {
            messageDiv.className = 'message';
          }, 5000);
          
          // Hide status indicator after 3 seconds
          setTimeout(() => {
            statusIndicator.style.display = 'none';
          }, 3000);
        })
        .catch(error => {
          messageDiv.textContent = 'An error occurred. Please try again.';
          messageDiv.className = 'message error show';
          
          statusIndicator.textContent = 'Network error. Please try again.';
          statusIndicator.style.background = 'rgba(239, 68, 68, 0.1)';
          statusIndicator.style.color = 'var(--error)';
          
          setTimeout(() => {
            statusIndicator.style.display = 'none';
          }, 3000);
        })
        .finally(() => {
          // Re-enable button
          submitBtn.disabled = false;
          submitBtn.textContent = 'Submit Attendance';
          
          // Refocus on input field
          document.getElementById('employee_number').focus();
        });
      });
    });
  </script>
</body>
</html>