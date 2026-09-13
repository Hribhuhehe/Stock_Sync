<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';


// 1. Already signed in as a manager or admin? Go to the dashboard.
if (is_logged_in() && is_manager()) {
   header("Location: admin-dashboard.php");
   exit();
}


// 2. Handle the login form
$error = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {
   $email    = trim($_POST['email'] ?? '');
   $password = $_POST['password'] ?? '';


   if ($email === '' || $password === '') {
       $error = "Please enter both your email and password.";
   } else {
       $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
       $stmt->bind_param("s", $email);
       $stmt->execute();
       $user = $stmt->get_result()->fetch_assoc();
       $stmt->close();


       if ($user && password_verify($password, $user['password'])) {


           // The management portal is for admins and Store Managers.
           if ($user['role'] !== 'admin' && $user['role'] !== 'manager') {
               $error = "This account does not have management access. Floor Staff should use the staff portal.";
           } else {
               login_user($user);
               log_activity('User login', $user['email'] . ' signed in');
               header('Location: admin-dashboard.php');
               exit();
           }


       } else {
           $error = "Invalid email or password.";
       }
   }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StockSync Admin Login</title>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">


<style>


*{
   margin:0;
   padding:0;
   box-sizing:border-box;
   font-family:'Segoe UI',sans-serif;
}


body{
   min-height:100vh;
   display:flex;
   justify-content:center;
   align-items:center;
   background:#1a1f2b;
   padding:20px;
}


/* Background Shapes */


body::before{
   content:'';
