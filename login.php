<?php
session_start();
include('db.php'); // Ensure db.php initializes PDO connection

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    try {
        // Prepare the SQL statement using PDO
        $stmt = $conn->prepare("SELECT id, email, full_name, user_type, password FROM users WHERE email = :email");
        $stmt->bindParam(":email", $email, PDO::PARAM_STR);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify password
        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];

            // Redirect based on user role
            if ($user['user_type'] === 'admin') {
                echo "<script>alert('Welcome Admin!'); window.location.href='dashboard.php';</script>";
            } else {
                echo "<script>alert('Welcome!'); window.location.href='home.php';</script>";
            }
            exit();
        } else {
            echo "<script>alert('Invalid email or password! Please try again.'); window.location.href='login.php';</script>";
            exit();
        }
    } catch (PDOException $e) {
        die("SQL error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LocalBuzzz</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #3498db, #8e44ad);
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            padding: 20px;
            text-align: center;
        }

        h1 {
            color: #ffffff;
            margin-bottom: 20px;
            font-size: 3rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7);
        }

        .login-form-container {
            max-width: 400px;
            padding: 30px;
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
            transition: transform 0.3s;
        }

        .login-form-container:hover {
            transform: scale(1.02);
        }

        .login-form-container h2 {
            margin-bottom: 20px;
            color: #3498db;
            font-size: 2rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .login-form {
            display: flex;
            flex-direction: column;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #3498db;
            border-radius: 5px;
            outline: none;
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-group input:focus {
            border-color: #8e44ad;
            box-shadow: 0 0 5px rgba(142, 68, 173, 0.5);
        }

        .submit-btn {
            padding: 12px;
            background: linear-gradient(to right, #3498db, #8e44ad);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.2rem;
            transition: background 0.3s, transform 0.3s;
        }

        .submit-btn:hover {
            background: linear-gradient(to right, #8e44ad, #3498db);
            transform: translateY(-2px);
        }

        footer {
            padding: 20px;
            text-align: center;
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
            position: relative;
            bottom: 0;
            width: 100%;
            margin-top: 20px;
        }

        @media (max-width: 480px) {
            .login-form-container {
                width: 90%;
                padding: 20px;
            }
            h1 {
                font-size: 2.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="content">
        <h1>LocalBuzzz</h1>
        <div class="login-form-container">
            <h2>Login</h2>
            
            <form class="login-form" action="login.php" method="POST">
                <div class="form-group">
                    <input type="email" id="email" name="email" required placeholder="Enter your email">
                </div>
                <div class="form-group">
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                </div>
                <button type="submit" class="submit-btn">Login</button>
                <p style="margin-top: 15px;">Don't have an account? <a href="register.php" style="color: #3498db;">Register here</a></p>
            </form>
        </div>
    </div>

    <footer>
        <p>2024 LocalBuzzz. All rights reserved.</p>
    </footer>
</body>
</html>
