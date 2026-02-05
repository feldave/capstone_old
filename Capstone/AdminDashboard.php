<?php
include('config.php');
session_start();

// Enhanced session validation
if (!isset($_SESSION['user'])) {
    header("Location: login.html");
    exit();
}

// Regenerate session ID to prevent fixation
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

// Count active employees with prepared statement
$totalActiveEmployees = 0;
$activeEmployees = [];
$deletedEmployees = [];

try {
    $activeCountQuery = "SELECT COUNT(*) as total_active FROM employees WHERE is_deleted = 0";
    $activeCountStmt = $mysqli->prepare($activeCountQuery);
    $activeCountStmt->execute();
    $activeCountResult = $activeCountStmt->get_result();
    $activeCountRow = $activeCountResult->fetch_assoc();
    $totalActiveEmployees = $activeCountRow['total_active'] ?? 0;

    // Fetch active employees with prepared statement
    $activeQuery = "SELECT * FROM employees WHERE is_deleted = 0";
    $activeStmt = $mysqli->prepare($activeQuery);
    $activeStmt->execute();
    $activeResult = $activeStmt->get_result();
    $activeEmployees = $activeResult->fetch_all(MYSQLI_ASSOC);

    // Fetch recently deleted employees with prepared statement
    $deletedQuery = "SELECT * FROM employees WHERE is_deleted = 1";
    $deletedStmt = $mysqli->prepare($deletedQuery);
    $deletedStmt->execute();
    $deletedResult = $deletedStmt->get_result();
    $deletedEmployees = $deletedResult->fetch_all(MYSQLI_ASSOC);

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    // Continue execution with default values
}

// Get current page for active menu highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .calendar li {
            position: relative;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .calendar li:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.15);
        }

        /* Attendance indicator badge */
        .calendar li[data-has-attendance="true"]::after {
            content: '';
            position: absolute;
            top: 4px;
            right: 4px;
            width: 8px;
            height: 8px;
            background: #10b981;
            border-radius: 50%;
            border: 2px solid white;
        }

        /* Modal animation */
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        #attendanceModal > div {
            animation: modalFadeIn 0.3s ease-out;
        }

        :root {
            --sidebar-expanded: 260px;
            --sidebar-collapsed: 64px;
            --brand: #df8013ff;
            --bg: #f6f7fb;
            --card: #ffffff;
            --text: #2d2d2d;
            --muted: #6b7280;
            --sidebar-bg: #1f2937;
            --sidebar-text: #e5e7eb;
            --sidebar-active: #f97316;
            --sidebar-hover: rgba(255,255,255,0.06);
            --notification-badge: #ef4444;
        }

        /* Layout */
        html, body { 
            height: 100%; 
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            overflow-x: hidden;
        }
        
        body {
            display: grid;
            grid-template-columns: var(--sidebar-expanded) 1fr;
            grid-template-rows: 100vh;
            transition: grid-template-columns .28s ease;
        }
        
        body.sidebar-collapsed {
            grid-template-columns: var(--sidebar-collapsed) 1fr;
        }

        /* Sidebar */
        .sidebar {
            position: relative;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
            transition: width .28s ease;
            width: var(--sidebar-expanded);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 100;
        }
        
        body.sidebar-collapsed .sidebar {
            width: var(--sidebar-collapsed);
        }

        .sidebar-header {
            z-index: 4;
            position: relative;
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .9rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.06);
        }
        
        .sidebar-title { 
            font-size: .85rem; 
            margin: 0; 
            white-space: nowrap; 
            transition: opacity .2s ease; 
        }
        
        body.sidebar-collapsed .sidebar-title { 
            opacity: 0; 
        }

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

        .menu, .footer-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .menu a, .footer-menu a {
            display: flex;
            align-items: center;
            gap: .8rem;
            padding: .8rem 1rem;
            color: var(--sidebar-text);
            text-decoration: none;
            border-left: 2px solid transparent;
            transition: all 0.2s ease;
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }
        
        .menu a:hover, .footer-menu a:hover {
            background: var(--sidebar-hover);
        }
        
        .menu a.active {
            color: var(--sidebar-active);
            border-left: 2px solid var(--sidebar-active);
            background: rgba(249, 115, 22, 0.1);
        }

        .menu .icon, .footer-menu .icon {
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }
        
        .menu .menu-text, .footer-menu .menu-text {
            transition: opacity .2s ease;
        }
        
        body.sidebar-collapsed .menu .menu-text,
        body.sidebar-collapsed .footer-menu .menu-text {
            opacity: 0;
        }

        /* Tooltips */
        .menu li, .footer-menu li {
            position: relative;
        }
        
        .menu li[data-tip]::after, .footer-menu li[data-tip]::after {
            content: attr(data-tip);
            position: absolute;
            left: calc(100% + 6px);
            top: 50%;
            transform: translateY(-50%);
            background: rgba(17,24,39,.92);
            color: #fff;
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 6px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.15s ease;
        }
        
        body.sidebar-collapsed .menu li:hover::after,
        body.sidebar-collapsed .footer-menu li:hover::after {
            opacity: 1;
        }

        .notification-badge {
            background: var(--notification-badge);
            color: white;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 0.7rem;
            margin-left: auto;
            transition: opacity 0.2s ease;
        }
        
        body.sidebar-collapsed .notification-badge {
            opacity: 0;
        }

        .spacer {
            flex: 1 1 auto;
        }

        /* Main area */
        .main {
            display: grid;
            grid-template-rows: auto 1fr auto;
            min-width: 0;
            min-height: 100vh;
            background: var(--bg);
        }

        header#header {
            position: sticky;
            top: 0;
            background: var(--brand);
            color: #fff;
            padding: .6rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            z-index: 2;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .employee-info {
            display: flex;
            align-items: center;
            gap: .75rem;
        }
        
        .employee-photo {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,.5);
        }
        
        .time {
            font-variant-numeric: tabular-nums;
        }

        .content {
            padding: 1rem;
            overflow: auto;
        }

        /* Calendar styles */
        .overall-employees {
            text-align: center;
            font-size: 20px;
            color: var(--brand);
            font-weight: bold;
            margin: 20px;
            text-transform: uppercase;
            background-color: #f8f1e8;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .form-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            border: 1px solid #e5e7eb;
            margin: 20px auto;
            border-radius: 12px;
            width: 80%;
            max-width: 600px;
            background-color: #fff;
            box-shadow: 0 6px 18px rgba(0,0,0,.06);
        }

        .form-container h3 {
            margin-bottom: 20px;
            color: var(--brand);
            font-size: 24px;
            text-transform: uppercase;
            border-bottom: 2px solid var(--brand);
            padding-bottom: 10px;
        }

        .calendar {
            list-style: none;
            padding: 0;
            font-size: 16px;
            width: 100%;
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }

        .calendar li {
            text-align: center;
            background-color: #f3f4f6;
            border-radius: 6px;
            padding: 8px 5px;
            transition: all 0.2s ease;
            min-height: 80px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: center;
            cursor: pointer;
        }

        .calendar li.weekend {
            color: #dc2626;
            background-color: #fee2e2;
        }

        .calendar li:hover {
            background-color: #e5e7eb;
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .calendar-day-number {
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .attendance-summary {
            font-size: 10px;
            text-align: center;
            margin-top: 4px;
            width: 100%;
        }

        footer.footer {
            background: var(--brand);
            color: #fff;
            text-align: center;
            padding: .7rem 1rem;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
        }

        /* Modal styles */
        .modal-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 2000;
            overflow-y: auto;
        }

        .modal-content {
            background: #fff;
            margin: 40px auto;
            width: min(800px, 90vw);
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 2px solid #e5e7eb;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                grid-template-columns: 80px 1fr;
            }
            
            body:not(.sidebar-collapsed) {
                position: relative;
            }
            
            body:not(.sidebar-collapsed)::before {
                content: '';
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 90;
            }
            
            .sidebar {
                position: fixed;
                height: 100vh;
                z-index: 100;
            }
            
            body.sidebar-collapsed .sidebar {
                width: 80px;
            }
            
            #sidebarToggle {
                display: none;
            }

            .calendar {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 480px) {
            .calendar {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .employee-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }
            
            .form-container {
                width: 95%;
                padding: 15px;
            }
        }

        /* Animation for menu items */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .menu li, .footer-menu li {
            animation: fadeIn 0.3s ease forwards;
            opacity: 0;
        }

        .menu li:nth-child(1) { animation-delay: 0.1s; }
        .menu li:nth-child(2) { animation-delay: 0.2s; }
        .menu li:nth-child(3) { animation-delay: 0.3s; }
        .menu li:nth-child(4) { animation-delay: 0.4s; }
        .footer-menu li:nth-child(1) { animation-delay: 0.5s; }
        .footer-menu li:nth-child(2) { animation-delay: 0.6s; }
        .footer-menu li:nth-child(3) { animation-delay: 0.7s; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="/Capstone/Icons/logo.png" alt="Logo" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
            <h2 class="sidebar-title">Payroll Management System</h2>
            <button id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fas fa-chevron-left"></i>
            </button>   
        </div>
        <ul class="menu">
            <li data-tip="Home">
                <a href="AdminDashboard.php" class="<?php echo $currentPage === 'AdminDashboard.php' ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-home"></i></span>
                    <span class="menu-text">Home</span>
                </a>
            </li>
            <li data-tip="Employees">
                <a href="Admin.php" class="<?php echo $currentPage === 'Admin.php' ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-users"></i></span>
                    <span class="menu-text">Employees</span>
                    <span class="notification-badge"><?php echo htmlspecialchars($totalActiveEmployees); ?></span>
                </a>
            </li>
            <li data-tip="Reports">
                <a href="ReportMessages.php" class="<?php echo $currentPage === 'ReportMessages.php' ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-file-alt"></i></span>
                    <span class="menu-text">Reports</span>
                </a>
            </li>
        </ul>
        <div class="spacer"></div>
        <ul class="footer-menu">
            <li data-tip="Settings">
                <a href="#setting">
                    <span class="icon"><i class="fas fa-cog"></i></span>
                    <span class="menu-text">Settings</span>
                </a>
            </li>
            <li data-tip="Change Password">
                <a href="ChangePassword.php">
                    <span class="icon"><i class="fas fa-lock"></i></span>
                    <span class="menu-text">Change Password</span>
                </a>
            </li>
            <li data-tip="Logout">
                <a href="logout.php">
                    <span class="icon"><i class="fas fa-sign-out-alt"></i></span>
                    <span class="menu-text">Logout</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main">
        <!-- Header -->
        <header id="header">
            <div class="employee-info">
                <img src="<?php echo isset($_SESSION['profile_pic']) ? htmlspecialchars($_SESSION['profile_pic']) : 'uploads/default-image.jpg'; ?>" 
                     alt="Employee Photo" class="employee-photo" onerror="this.src='uploads/default-image.jpg'">
                <span><?php echo htmlspecialchars($_SESSION['user'] ?? 'User'); ?></span>
                <span>ID: <?php echo htmlspecialchars($_SESSION['id'] ?? 'N/A'); ?></span>
            </div>
            <div class="time" id="time"></div>
        </header>

        <!-- Content -->
        <section class="content">
            <!-- Overall Employees -->
            <div class="overall-employees">
                <p>ACTIVE EMPLOYEES: <?php echo htmlspecialchars($totalActiveEmployees); ?></p>
                <p id="current-month">Month: Loading...</p>
            </div>

            <!-- Calendar Section -->
            <div class="form-container">
                <h3 id="calendar-title">Calendar</h3>
                <ul class="calendar" id="calendar-days">
                    <!-- Calendar days will be populated by JavaScript -->
                </ul>
            </div>
        </section>

        <!-- Footer -->
        <footer class="footer">
            COPYRIGHT © PAYROLL MANAGEMENT SYSTEM
        </footer>
    </main>

    <!-- Attendance Modal -->
    <div class="modal-backdrop" id="attendanceModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modal-title">Attendance Details</h2>
                <button class="modal-close" onclick="closeAttendanceModal()">×</button>
            </div>
            <div id="modal-body" style="padding: 24px;">
                <!-- Modal content will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <script>
    // ===== Sidebar toggle and persistent state =====
    (function() {
        const body = document.body;
        const toggleBtn = document.getElementById('sidebarToggle');
        
        // Restore state from localStorage
        const saved = localStorage.getItem('sidebarCollapsed');
        if (saved === 'true') { 
            body.classList.add('sidebar-collapsed'); 
        }

        updateTogglePosition();

        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', body.classList.contains('sidebar-collapsed'));
            updateTogglePosition();
        });

        window.addEventListener('resize', updateTogglePosition);
    })();

    function updateTogglePosition() {
        const toggle = document.getElementById('sidebarToggle');
        if (!toggle) return;
        
        const isCollapsed = document.body.classList.contains('sidebar-collapsed');
        const sidebarWidth = isCollapsed ? 
            parseInt(getComputedStyle(document.documentElement)
                .getPropertyValue('--sidebar-collapsed')) : 
            parseInt(getComputedStyle(document.documentElement)
                .getPropertyValue('--sidebar-expanded'));
        
        toggle.style.left = `${sidebarWidth - 14}px`;
    }

    // ===== Time Display =====
    function updateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        };
        const timeElement = document.getElementById('time');
        if (timeElement) {
            timeElement.textContent = now.toLocaleDateString('en-US', options);
        }
    }

    // ===== Calendar Generation with Attendance =====
    function generateCalendar() {
        const now = new Date();
        const monthNames = ["January", "February", "March", "April", "May", "June",
                            "July", "August", "September", "October", "November", "December"];
        
        const currentMonthElement = document.getElementById('current-month');
        const calendarTitleElement = document.getElementById('calendar-title');
        
        if (currentMonthElement) {
            currentMonthElement.textContent = `Month: ${monthNames[now.getMonth()]} ${now.getFullYear()}`;
        }
        if (calendarTitleElement) {
            calendarTitleElement.textContent = `${monthNames[now.getMonth()]} Calendar`;
        }
        
        const daysInMonth = new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
        const calendarEl = document.getElementById('calendar-days');
        if (!calendarEl) return;
        
        calendarEl.innerHTML = '';
        
        // Generate calendar days with attendance data
        for (let day = 1; day <= daysInMonth; day++) {
            const li = document.createElement('li');
            li.setAttribute('data-day', day);
            
            // Day number
            const dayNum = document.createElement('div');
            dayNum.className = 'calendar-day-number';
            dayNum.textContent = day;
            li.appendChild(dayNum);
            
            // Check if day is weekend
            const dayOfWeek = new Date(now.getFullYear(), now.getMonth(), day).getDay();
            if (dayOfWeek === 0 || dayOfWeek === 6) {
                li.classList.add('weekend');
            }
            
            // Highlight current day
            if (day === now.getDate() && new Date().getMonth() === now.getMonth() && new Date().getFullYear() === now.getFullYear()) {
                li.style.backgroundColor = '#df8013ff';
                li.style.color = 'white';
                dayNum.style.color = 'white';
            }
            
            // Add click event to show attendance details
            li.addEventListener('click', function() {
                showDayAttendance(day, now.getMonth() + 1, now.getFullYear());
            });
            
            calendarEl.appendChild(li);
            
            // Load attendance data for this day
            loadDayAttendance(day, now.getMonth() + 1, now.getFullYear(), li);
        }
    }
    
    // Load attendance data for a specific day
    function loadDayAttendance(day, month, year, liElement) {
        fetch('get_daily_attendance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `day=${day}&month=${month}&year=${year}`
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.attendance && data.attendance.length > 0) {
                // Create attendance summary
                const attendanceDiv = document.createElement('div');
                attendanceDiv.className = 'attendance-summary';
                
                // Count present employees
                const presentCount = data.attendance.length;
                attendanceDiv.innerHTML = `
                    <div style="font-weight: 600; color: #059669; margin-bottom: 2px;">
                        ${presentCount} Present
                    </div>
                `;
                
                liElement.appendChild(attendanceDiv);
                
                // Add visual indicator
                liElement.style.borderLeft = '3px solid #10b981';
            }
        })
        .catch(error => {
            console.error('Error loading attendance:', error);
        });
    }
    
    // Show detailed attendance for a specific day
    function showDayAttendance(day, month, year) {
        fetch('get_daily_attendance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `day=${day}&month=${month}&year=${year}`
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                displayAttendanceModal(day, month, year, data.attendance || []);
            } else {
                displayAttendanceModal(day, month, year, []);
            }
        })
        .catch(error => {
            console.error('Error loading attendance details:', error);
            displayAttendanceModal(day, month, year, []);
        });
    }
    
    // Display attendance in a modal
    function displayAttendanceModal(day, month, year, attendance) {
        const monthNames = ["January", "February", "March", "April", "May", "June",
                            "July", "August", "September", "October", "November", "December"];
        
        const modal = document.getElementById('attendanceModal');
        const modalTitle = document.getElementById('modal-title');
        const modalBody = document.getElementById('modal-body');
        
        if (!modal || !modalTitle || !modalBody) return;
        
        modalTitle.textContent = `Attendance - ${monthNames[month - 1]} ${day}, ${year}`;
        
        let modalHTML = '';
        
        if (attendance.length === 0) {
            modalHTML = `
                <div style="text-align: center; padding: 40px; color: #6b7280;">
                    <i class="fas fa-calendar-times" style="font-size: 48px; margin-bottom: 16px;"></i>
                    <p style="font-size: 18px; margin: 0;">No employees were present on this day.</p>
                </div>
            `;
        } else {
            modalHTML = `
                <div style="margin-bottom: 16px; padding: 12px; background: #f0f9ff; border-radius: 8px; border-left: 4px solid #0ea5e9;">
                    <strong style="font-size: 16px; color: #0c4a6e;">Total Present: ${attendance.length} employee(s)</strong>
                </div>
                <div style="display: grid; gap: 12px;">
            `;
            
            attendance.forEach(record => {
                const timeIn = record.time_in || 'Not recorded';
                const timeOut = record.time_out || 'Not recorded';
                const statusColor = record.status === 'Present' ? '#10b981' : 
                                   record.status === 'Late' ? '#f59e0b' : '#6b7280';
                
                modalHTML += `
                    <div style="padding: 16px; background: #f8fafc; border-radius: 8px; border-left: 4px solid ${statusColor};">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <div>
                                <div style="font-weight: 700; font-size: 16px; color: #1e293b; margin-bottom: 4px;">
                                    ${record.name || 'Unknown Employee'}
                                </div>
                                <div style="font-size: 13px; color: #64748b;">
                                    ${record.employee_number || 'N/A'} • ${record.position || 'N/A'}
                                </div>
                            </div>
                            <div style="background: ${statusColor}; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                ${record.status || 'Unknown'}
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #e2e8f0;">
                            <div>
                                <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Time In</div>
                                <div style="font-size: 15px; font-weight: 600; color: #059669;">
                                    <i class="fas fa-clock" style="margin-right: 6px;"></i>${timeIn}
                                </div>
                            </div>
                            <div>
                                <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Time Out</div>
                                <div style="font-size: 15px; font-weight: 600; color: #dc2626;">
                                    <i class="fas fa-clock" style="margin-right: 6px;"></i>${timeOut}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            modalHTML += `</div>`;
        }
        
        modalBody.innerHTML = modalHTML;
        modal.style.display = 'block';
        
        // Close modal when clicking outside
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeAttendanceModal();
            }
        });
    }
    
    // Close attendance modal
    function closeAttendanceModal() {
        const modal = document.getElementById('attendanceModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    // ===== Security: Inactivity Timeout =====
    let inactivityTimer;
    const resetInactivityTimer = () => {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(() => {
            window.location.href = 'logout.php?reason=inactivity';
        }, 30 * 60 * 1000); // 30 minutes
    };
    
    ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'].forEach(event => {
        document.addEventListener(event, resetInactivityTimer, { passive: true });
    });

    // Initialize on load
    window.addEventListener('load', function() {
        updateTogglePosition();
        updateTime();
        setInterval(updateTime, 1000);
        generateCalendar();
        resetInactivityTimer();
    });

    // Handle escape key to close modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAttendanceModal();
        }
    });
    </script>
</body>
</html>