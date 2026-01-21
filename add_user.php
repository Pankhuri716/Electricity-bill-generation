<?php
session_start();
include "db.php";

if(!isset($_SESSION['admin'])) {
    header("Location: login.html");
    exit();
}

if(isset($_POST['add'])){
    // Generate service number
    $service = "SRV".rand(10000,99999);

    // Insert user into database
    $insert = mysqli_query($conn, "
        INSERT INTO users (name, phone, address, pin, category, service_number) 
        VALUES ('".$_POST['name']."','".$_POST['phone']."','".$_POST['address']."',
                '".$_POST['pin']."','".$_POST['category']."','$service')
    ");

    if($insert){
        // Set session message
        $_SESSION['msg'] = "User added successfully! Service Number: $service";
        header("Location: admin_dashboard.php"); // Redirect to dashboard
        exit();
    } else {
        $_SESSION['msg'] = "Failed to add user. Please try again.";
        header("Location: admin_dashboard.php");
        exit();
    }
}
?>
<link rel="stylesheet" href="style.css">
<form method="post">
<h2>Add User</h2>
<input name="name" placeholder="Name" required>
<input name="phone" placeholder="Phone" required>
<input name="address" placeholder="Address" required>
<input name="pin" placeholder="PIN" required>
<select name="category" placeholder="Category">
    <option>household</option>
    <option>commercial</option>
    <option>industry</option>
</select>
<button name="add">Add</button>
</form>
