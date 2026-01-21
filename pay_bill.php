<?php
session_start();
include "db.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.html");
    exit();
}

if (!isset($_POST['bill_number'])) {
    die("Invalid Request");
}

$bill_number = $_POST['bill_number'];

/* Mark bill as paid */
mysqli_query($conn, "
    UPDATE bills
    SET status='PAID'
    WHERE bill_number='$bill_number'
");

/* Redirect back */
header("Location: user_dashboard.php");
exit();
?>
