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

        .spacer { flex: 1 1 auto; }

        /* Main area */
        .main-content {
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
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1000;
        }
        .modal-content {
            background: #fff;
            margin: 48px auto;
            width: min(920px, 92vw);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 14px 40px rgba(0,0,0,.18);
        }

        /* Close button styling */
        #closeEditModal, #closeModal {
            background-color: #ef4444;
            color: white;
            border: none;
            padding: .55rem .9rem;
            border-radius: 8px;
            cursor: pointer;
        }

        /* Save Changes button styling */
        #editUserForm button[type="submit"], #addUserForm button[type="submit"] {
            background-color: #10b981;
            color: white;
            border: none;
            padding: .55rem .9rem;
            border-radius: 8px;
            cursor: pointer;
        }

        .comment-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0,0,0,.06);
            width: 80%;
            max-width: 600px;
        }

        .comment-box h3 {
            margin-top: 0;
            color: var(--brand);
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        #commentText {
            width: 100%;
            min-height: 150px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 10px;
            resize: vertical;
        }

        .save-btn {
            background: var(--brand);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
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
           <li data-tip="Report">
  <a href="ReportMessages.php" style="color: orange; border-left: 2px solid orange; background: rgba(223, 128, 19, 0.15);">
    <span class="icon"><i class="fas fa-file-alt"></i></span>
    <span class="menu-text">Report</span>
  </a>
</li>

        </ul>
        <div class="spacer"></div>
        <ul class="footer-menu">
            <li data-tip="Setting"><a href="#setting"><span class="icon"><i class="fas fa-cog"></i></span><span class="menu-text">Settings</span></a></li>
            <li data-tip="Change Password"><a href="ChangePassword.php"><span class="icon"><i class="fas fa-lock"></i></span><span class="menu-text">Change Password</span></a></li>
            <li data-tip="Logout"><a href="logout.php"><span class="icon"><i class="fas fa-sign-out-alt"></i></span><span class="menu-text">Logout</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header id="header">
            <div class="employee-info">
                <img src="<?php echo isset($_SESSION['profile_pic']) && !empty($_SESSION['profile_pic']) ? $_SESSION['profile_pic'] : 'uploads/default-image.jpg'; ?>" alt="Employee Photo" class="employee-photo">
                <span>Employee: <strong><?php echo htmlspecialchars($_SESSION['user']); ?></strong></span>
                <span>ID: <strong><?php echo htmlspecialchars($_SESSION['id']); ?></strong></span>
            </div>
            <div class="time" id="time"></div>
        </header>

        <!-- Content Area -->
        <section class="content">
            <div class="comment-box">
                <h3>Your Comments</h3>
                <textarea id="commentText" placeholder="Type your comment here..."></textarea>
                <button class="save-btn" onclick="saveComment()">Save Comment</button>
            </div>
        </section>

        <!-- Footer -->
        <footer class="footer">
            COPYRIGHT © PAYROLL MANAGEMENT SYSTEM
        </footer>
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

        // Initialize on load
        window.addEventListener('load', function() {
            updateTogglePosition();
            
            // Update time display
            function updateTime() {
                const el = document.getElementById('time');
                if (!el) return;
                el.textContent = new Date().toLocaleString();
            }
            updateTime();
            setInterval(updateTime, 1000);
        });

        function saveComment() {
            const comment = document.getElementById('commentText').value;
            if (comment.trim() === '') {
                alert('Please enter a comment before saving.');
                return;
            }
            
            // Here you would typically send the comment to the server
            // For now, we'll just show an alert
            alert('Comment saved successfully!');
            document.getElementById('commentText').value = '';
        }
    </script>
</body>
</html>