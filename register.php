<?php
session_start();
include('db.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_type = $_POST['user_type'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate user type
    $allowed_user_types = ['admin', 'user'];
    if (!in_array($user_type, $allowed_user_types)) {
        echo "<script>alert('Invalid user type!'); window.location.href='register.php';</script>";
        exit();
    }

    // Check if passwords match
    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!'); window.location.href='register.php';</script>";
        exit();
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if email is already taken
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);

    if ($stmt->rowCount() > 0) {
        echo "<script>alert('Email is already taken!'); window.location.href='register.php';</script>";
        exit();
    }

    // Insert user into database
    $stmt = $conn->prepare("INSERT INTO users (user_type, full_name, email, phone, password) VALUES (:user_type, :full_name, :email, :phone, :password)");
    $stmt->execute([
        'user_type' => $user_type,
        'full_name' => $full_name,
        'email' => $email,
        'phone' => $phone,
        'password' => $hashed_password
    ]);

    echo "<script>alert('Registration successful! You can now login.'); window.location.href='login.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration - LocalBuzzz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" integrity="sha384-k6RqeWeci5ZR/Lv4MR0sA0FfDOM4I6Jv4zF5H/Zek11ntG2XpXqJHj/Zsy9mMyL" crossorigin="anonymous">
    <style>
        /* General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ff6f61, #ffcc00, #0071fb); /* Gradient background with three colors */
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh; /* Full viewport height */
            padding: 20px; /* Padding for smaller screens */
            text-align: center; /* Center text */
        }

        /* Title Styles */
        h1 {
            color: #fff;
            margin-top: 80px;
            margin-bottom:20px;
            font-size: 3rem; /* Increase title size */
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7); /* Text shadow */
        }
        h2{
            color: orangered;
            margin-bottom: 20px;
            font-size: 0.5rem; /* Increase title size */
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7); /* Text shadow */
        }

        /* Registration Form Styles */
        .registration-form-container {
            max-width: 450px;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.9); /* Slight transparency */
            border-radius: 15px; /* Rounded corners */
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5); /* Deeper shadow effect */
            transition: transform 0.3s; /* Transition for scale effect */
        }

        .registration-form-container:hover {
            transform: scale(1.02); /* Slightly scale up on hover */
        }

        .registration-form-container h2 {
            margin-bottom: 20px;
            color: #0071fb; /* Heading color */
            font-size: 2rem; /* Larger font size */
            text-transform: uppercase; /* Uppercase for emphasis */
            letter-spacing: 1px; /* Spacing between letters */
        }

        /* Form Styles */
        .registration-form {
            display: flex;
            flex-direction: column;
        }
        .form-group select {
            width: 60%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            outline: none;
            color:#555;
            font-size: 1rem;
            background-color: white;
            transition: border-color 0.3s, box-shadow 0.3s;
            appearance: none; /* Remove default system styling */
            cursor: pointer;
        }

        .form-group select:focus {
            border-color: #0071fb;
            box-shadow: 0 0 5px rgba(0, 113, 251, 0.5);
        }

        .form-group select:hover {
            background-color: #f9f9f9;
        }

        .form-group {
            margin-bottom: 20px; /* Spacing */
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #555; /* Softer label color */
        }

        .form-group input {
            padding: 12px; /* Padding for inputs */
            border: 1px solid #ccc;
            border-radius: 5px;
            outline: none;
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s; /* Transition on focus */
        }

        .form-group input:focus {
            border-color: #0071fb; /* Change border color on focus */
            box-shadow: 0 0 5px rgba(0, 113, 251, 0.5); /* Add shadow on focus */
        }

 

        .submit-btn {
            padding: 12px;
            background: linear-gradient(to right, #ff6f61, #ffcc00); /* Gradient button */
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.2rem; /* Button font size */
            transition: background 0.3s, transform 0.3s; /* Transition on hover */
        }

        .submit-btn:hover {
            background: linear-gradient(to right, #ffcc00, #ff6f61); /* Reverse gradient on hover */
            transform: translateY(-2px); /* Lift effect on hover */
        }

        /* Footer */
        footer {
            padding: 20px;
            text-align: center;
            background-color: rgba(0, 0, 0, 0.7); /* Dark footer */
            color: white;
            position: relative;
            bottom: 0;
            width: 100%;
            margin-top: 30px;
        }

        /* Responsive Styles */
        @media (max-width: 480px) {
            .registration-form-container {
                width: 90%; /* Make form full width on small screens */
                padding: 20px; /* Reduce padding */
            }
            h1 {
                font-size: 2.5rem; /* Adjust title size for smaller screens */
            }
        }
    </style>
</head>

<body>
  <script>
        function validateForm() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;

            if (password !== confirmPassword) {
                alert("Passwords do not match.");
                return false;
            }
            return true;
        }
 </script>
    <div class="content">
        <h1>LocalBuzzz</h1>
        <div class="registration-form-container">
                    <h2>Create an Account</h2>
                    <form class="registration-form" action="register.php" method="POST" onsubmit="return validateForm()">
                    <div class="form-group" style="display: none;">
    <select id="user-type" name="user_type" required>
        <option value="user" selected>User</option>
    </select>
</div>


                        <div class="form-group">
                            <input type="text" id="full-name" name="full_name" required placeholder="Enter your full name">
                        </div>
                        <div class="form-group">
                            <input type="email" id="email" name="email" required placeholder="Enter your email">
                        </div>
                        <div class="form-group">
                            <input type="tel" id="phone" name="phone" required placeholder="Enter phone number" pattern="[0-9]{10}" title="Please enter a 10-digit phone number">
                        </div>
                        <div class="form-group">
                            <input type="password" id="password" name="password" required placeholder="Enter your password" minlength="6">
                        </div>
                        <div class="form-group">
                            <input type="password" id="confirm-password" name="confirm_password" required placeholder="Confirm your password">
                        </div>
                        <button type="submit" class="submit-btn">Register</button>
                        <p style="margin-top: 15px;">Already have an account? <a href="login.php" style="color: #3498db;">Login here</a></p>
                    </form>
        </div>
    </div>


    <footer>
        <p>2024 LocalBuzzz. All rights reserved.</p>
    </footer>

  
   
</body>
</html>
