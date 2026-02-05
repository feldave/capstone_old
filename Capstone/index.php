<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management System - Login</title>
    <style>
        /* Reset default styling */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        /* Style the header */
        header {
            background-color: green;
            color: white;
            padding: 25px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1, header a {
            font-size: 20px;
            text-decoration: none;
            color: white;
        }

        /* Center the login form */
        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 80vh;
        }

        /* Style the login box */
        .login-box {
            width: 320px;
            padding: 25px;
            background-color: #f4f4f4;
            border-radius: 15px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
            border: 3.5px solid black;
        }

        .login-box h2 {
            margin-bottom: 50px;
            font-size: 24px;
            color: #333;
            text-align: center;
        }

        /* Style the input fields */
        .login-box label {
            display: block;
            text-align: left;
            font-size: 16px;
            color: #333;
            margin-bottom: 5px;
        }

        .login-box input[type="text"],
        .login-box input[type="password"] {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px 0;
            border: 2.5px solid black; 
            border-radius: 5px;
        }

        /* Style the login button and forgot password section */
        .login-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 10px;
        }

        .login-box button {
            padding: 10px 20px;
            background-color: green;
            border: none;
            color: white;
            font-weight: bold;
            cursor: pointer;
            border-radius: 5px;
            flex-shrink: 0;
        }

        .login-box button:hover {
            background-color: #004d00;
        }

        /* Style the forgot password link */
        .login-box .forgot-password {
            color: black;
            text-decoration: none;
            font-size: 14px;
            margin-left: 10px;
        }

        .login-box .forgot-password:hover {
            text-decoration: underline;
        }

        /* Alert message styling */
        .alert {
            color: red;
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header>
        <h1>Payroll Management System</h1>
        <a href="#">Contact Us</a>
    </header>

    <!-- Login Container -->
    <div class="container">
        <div class="login-box">
            <h2>Login</h2>
            <?php
            // Static login credentials
            $adminUsername = "admin";
            $adminPassword = "admin123";
            $employeeUsername = "employee";
            $employeePassword = "employee123";

            // Check for form submission
            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                $username = $_POST['username'];
                $password = $_POST['password'];

                // Validate credentials
                if (($username === $adminUsername && $password === $adminPassword) || 
                    ($username === $employeeUsername && $password === $employeePassword)) {
                    echo "<p>Login successful! Welcome, " . htmlspecialchars($username) . ".</p>";
                    // Redirect to another page or load content based on role here
                } else {
                    echo '<p class="alert">Invalid username or password.</p>';
                }
            }
            ?>
            <form action="" method="post">
                <label>Username:</label>
                <input type="text" name="username" required>

                <label>Password:</label>
                <input type="password" name="password" required>

                <!-- Flex container for login button and forgot password link -->
                <div class="login-actions">
                    <button type="submit">Login</button>
                    <a href="#" class="forgot-password">Forgot Password?</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
