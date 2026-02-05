<?php
include('config.php');
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

// Count active employees
$activeCountResult = $mysqli->query("SELECT COUNT(*) as total_active FROM employees WHERE is_deleted = 0");
$activeCountRow = $activeCountResult->fetch_assoc();
$totalActiveEmployees = $activeCountRow['total_active'];

// Fetch active employees
$activeResult = $mysqli->query("SELECT * FROM employees WHERE is_deleted = 0");

// Fetch recently deleted employees
$deletedResult = $mysqli->query("SELECT * FROM employees WHERE is_deleted = 1");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
 body.sidebar-collapsed .notification-badge {
            opacity: 0;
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

        .sidebar-header {
            z-index: 4;
            position: relative;
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .9rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.06);
        }
        .sidebar-title { font-size: .95rem; margin: 0; white-space: nowrap; transition: opacity .2s ease; }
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

        /* Modal styling */
        #editUserModal, #addUserModal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5); /* Black with opacity */
        }

        /* Modal Content */
        .modal-content {
            background-color: #fff;
            margin: 10% auto; /* 10% from the top and centered */
            padding: 20px;
            border: 1px solid #888;
            width: 400px; /* Could be more or less, depending on screen size */
            border-radius: 8px;
        }

        /* Close button styling */
        #closeEditModal, #closeModal {
            background-color: red;
            color: white;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            margin-top: 10px;
            border-radius: 5px;
        }

        /* Save Changes button styling */
        #editUserForm button[type="submit"], #addUserForm button[type="submit"] {
            background-color: green;
            color: white;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 5px;
        }

        /* Styling for Change Password Form */
        .container {
            display: flex;
            flex-direction: column;
            align-items: center;
            background-color: #f9f9f9;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            margin: 20px auto;
        }

        .container h2 {
            font-size: 24px;
            color: green;
            margin-bottom: 20px;
            border-bottom: 2px solid green;
            padding-bottom: 10px;
            text-transform: uppercase;
        }

        .container label {
            font-size: 14px;
            color: #333;
            font-weight: bold;
            display: block;
            margin: 15px 0 5px;
        }

        .container input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .container input[type="password"]:focus {
            border-color: green;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 128, 0, 0.3);
        }

        .button-container {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .enter-btn, .cancel-btn {
            background-color: green;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .enter-btn:hover, .cancel-btn:hover {
            background-color: #005700;
        }

        .cancel-btn {
            background-color: red;
        }

        .cancel-btn:hover {
            background-color: #cc0000;
        }

        footer.footer { 
            background: var(--brand); 
            color: #fff; 
            text-align: center; 
            padding: .7rem 1rem; 
        }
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
            <li data-tip="Home"><a href="AdminDashboard.php"><span class="icon"><i class="fas fa-home"></i></span><span class="menu-text">Home</span></a></li>
             <li data-tip="Employees">
                <a href="Admin.php" class="<?php echo $currentPage === 'Admin.php' ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-users"></i></span>
                    <span class="menu-text">Employees</span>
                    <span class="notification-badge"><?php echo $totalActiveEmployees; ?></span>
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
            <div class="container">
                <h2>Change Password</h2>
                <form action="change_password.php" method="POST">
                    <label for="old-password">Old Password:</label>
                    <input type="password" id="old-password" name="old-password" required>

                    <label for="new-password">New Password:</label>
                    <input type="password" id="new-password" name="new-password" required>

                    <label for="confirm-password">Confirm Password:</label>
                    <input type="password" id="confirm-password" name="confirm-password" required>

                    <div class="button-container">
                        <button type="submit" class="enter-btn">Enter</button>
                        <button type="button" class="cancel-btn" onclick="window.location.href='home.html';">Cancel</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Footer -->
        <footer class="footer">
            COPYRIGHT © PAYROLL MANAGEMENT SYSTEM
        </footer>
    </main>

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
        })();

        // Initialize on load
        window.addEventListener('load', function() {
            // Time display
            function updateTime() {
                const el = document.getElementById('time');
                if (!el) return;
                el.textContent = new Date().toLocaleString();
            }
            updateTime();
            setInterval(updateTime, 1000);
        });

        // Calculate age based on date of birth
        function calculateAge() {
            const dob = document.getElementById('dob').value;
            const dobDate = new Date(dob);
            const today = new Date();
            let age = today.getFullYear() - dobDate.getFullYear();
            const month = today.getMonth() - dobDate.getMonth();
            if (month < 0 || (month === 0 && today.getDate() < dobDate.getDate())) {
                age--;
            }
            document.getElementById('age').value = age;
        }
    </script>
</body>
</html>