<?php
session_start();
require_once 'config.php';

if (isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];

    $checkUser = $conn->query("SELECT * FROM users WHERE email='$email' OR username='$username'");
    if ($checkUser->num_rows > 0) {
        $_SESSION['register_error'] = "Email or Username already exists.";
        $_SESSION['active_form'] = 'register'; // keep modal open
    } else {
        $conn->query("INSERT INTO users (name, username, email, password, role) VALUES ('$name','$username','$email','$password','$role')");
        $_SESSION['toast_message'] = "Registration successful!";
        $_SESSION['toast_type'] = "success";
       
    }

    header("Location: index.php");
    exit();
}

if (isset($_POST['login'])) {
    $login_input = trim($_POST['login_input']);
    $password    = $_POST['password'];

    $result = $conn->query("SELECT * FROM users WHERE email='$login_input'");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['name']  = $user['name'];
            $_SESSION['email'] = $user['email'];
           

            if ($user['role'] === 'admin') {
                header("Location: admin/admin_page.php");
            } else {
                header("Location: user/user_page.php");
            }
            exit();
        }
    }

    $_SESSION['login_error'] = "Incorrect email, username, or password.";
    $_SESSION['active_form'] = 'login'; // keep modal open
    $_SESSION['toast_message'] = "Invalid credentials!";
    $_SESSION['toast_type'] = "error";
    header("Location: index.php");
    exit();
}
?>
