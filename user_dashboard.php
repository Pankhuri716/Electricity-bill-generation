<?php
session_start();
include "db.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.html");
    exit();
}

$service_number = $_SESSION['user'];

/* ===== 1. Latest bill (most recently generated) ===== */
$latest_query = "
    SELECT b.*, u.name AS username, u.address, u.phone, u.pin, 
           m.previous_reading, m.current_reading
    FROM bills b
    JOIN users u ON b.service_number = u.service_number
    JOIN meter_readings m ON b.meter_reading_id = m.id
    WHERE b.service_number = '$service_number'
    ORDER BY b.bill_date DESC, b.id DESC
    LIMIT 1
";
$latest = mysqli_query($conn, $latest_query);
$bill = mysqli_fetch_assoc($latest);

/* ===== 2. Previous unpaid charges (excluding latest bill) ===== */
$previous_pending_query = "
    SELECT IFNULL(SUM(total),0) AS pending_total
    FROM bills
    WHERE service_number = '$service_number'
    AND status='UNPAID'
    AND id != ".$bill['id']."
";
$previous_pending = mysqli_query($conn, $previous_pending_query);
$pending_row = mysqli_fetch_assoc($previous_pending);
$pending_charges = $pending_row['pending_total'];

/* ===== 3. Total payable ===== */
$total_payable = ($bill['basic_charge'] + ($bill['units'] * $bill['rate']) + $pending_charges);

/* ===== 4. Bill history ===== */
$history = mysqli_query($conn, "
    SELECT bill_number, bill_date, total, status
    FROM bills
    WHERE service_number = '$service_number'
    ORDER BY bill_date DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Bills</title>
    <link rel="stylesheet" href="/electricity_bill/style.css?v=50">
    <style>
        /* Pay button styling */
        .pay-button {
            background-color: #4CAF50; /* Green */
            color: white;
            padding: 10px 20px;       /* Medium size */
            font-size: 16px;          /* Medium font */
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .pay-button:hover {
            background-color: #45a049;
        }

        .bill-container {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            max-width: 800px;
            margin: 20px auto;
        }

        .bill-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bill-section {
            margin: 15px 0;
        }

        .bill-amount p {
            display: flex;
            justify-content: space-between;
            margin: 6px 0;
        }

        .bill-amount .total {
            font-weight: bold;
            font-size: 18px;
        }

        .status-paid {
            color: green;
            font-weight: bold;
        }

        .status-unpaid {
            color: red;
            font-weight: bold;
        }

        table {
            width: 90%;
            margin: 20px auto;
            border-collapse: collapse;
            background: #fff;
        }

        th {
            background: #1976d2;
            color: white;
            padding: 10px;
        }

        td {
            text-align: center;
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }

        tr:hover {
            background: #f1f8ff;
        }
    </style>
</head>
<body>

<div class="dashboard-container">

<h1>My Electricity Bills</h1>
<p class="welcome">Consumer Portal</p>

<?php if(isset($_SESSION['msg'])) { ?>
    <p style="text-align:center;color:green;font-weight:bold;">
        <?= $_SESSION['msg']; unset($_SESSION['msg']); ?>
    </p>
<?php } ?>

<?php if($bill){ ?>

<!-- ===== LATEST BILL ===== -->
<div class="bill-container">

    <div class="bill-header">
        <div>
            <h1>STATE ELECTRICITY BOARD</h1>
            <p>Electricity Supply Department</p>
        </div>
        <div class="bill-no">
            <p><strong>Bill No:</strong> <?= $bill['bill_number'] ?></p>
            <p><strong>Date:</strong> <?= $bill['bill_date'] ?></p>
        </div>
    </div>

    <hr>

    <!-- ===== CONSUMER DETAILS ===== -->
    <div class="bill-section">
        <h3>Consumer Details</h3>
        <p><strong>Name:</strong> <?= $bill['username'] ?></p>
        <p><strong>Address:</strong> <?= $bill['address'] ?></p>
        <p><strong>Contact:</strong> <?= $bill['phone'] ?></p>
        <p><strong>PIN Code:</strong> <?= $bill['pin'] ?></p>
        <p><strong>Service No:</strong> <?= $bill['service_number'] ?></p>
        <p><strong>Status:</strong> 
            <span class="<?= $bill['status']=='PAID'?'status-paid':'status-unpaid' ?>">
                <?= $bill['status'] ?>
            </span>
        </p>
    </div>

    <!-- ===== METER DETAILS ===== -->
    <div class="bill-section">
        <h3>Meter Reading</h3>
        <p>Previous Reading: <?= $bill['previous_reading'] ?></p>
        <p>Current Reading: <?= $bill['current_reading'] ?></p>
        <p>Units Consumed: <?= $bill['units'] ?></p>
    </div>

    <!-- ===== BILL AMOUNT ===== -->
    <div class="bill-amount">
        <p>Basic Charge <span>₹<?= $bill['basic_charge'] ?></span></p>
        <p>Energy Charge <span>₹<?= $bill['units'] * $bill['rate'] ?></span></p>

        <?php if($pending_charges > 0){ ?>
            <p>Previous Pending Charges <span>₹<?= $pending_charges ?></span></p>
        <?php } ?>

        <hr>
        <p class="total">TOTAL PAYABLE <span>₹<?= $total_payable ?></span></p>
    </div>

    <!-- ===== DUE DATES ===== -->
    <div class="bill-dates">
        <p><strong>Due Date:</strong> <?= $bill['due_date'] ?></p>
        <p><strong>With Fine:</strong> <?= $bill['due_date_fine'] ?></p>
    </div>

    <!-- ===== PAY BUTTON ===== -->
    <?php if($bill['status']=="UNPAID" || $pending_charges > 0){ ?>
        <form method="post" action="pay_bill.php">
            <input type="hidden" name="bill_number" value="<?= $bill['bill_number'] ?>">
            <button class="pay-button">Pay Bill</button>
        </form>
    <?php } else { ?>
        <p style="text-align:center;margin-top:15px;color:green;">
            ✔ Payment Completed
        </p>
    <?php } ?>

</div>

<?php } ?>

<!-- ===== BILL HISTORY ===== -->
<div class="table-box" style="margin-top:40px;">
<h3 style="margin-bottom:15px;color:#1f3c88;">Past Bills</h3>

<table>
<tr>
    <th>Bill No</th>
    <th>Bill Date</th>
    <th>Amount</th>
    <th>Status</th>
</tr>

<?php while($h=mysqli_fetch_assoc($history)){ ?>
<tr>
    <td><?= $h['bill_number'] ?></td>
    <td><?= $h['bill_date'] ?></td>
    <td>₹<?= $h['total'] ?></td>
    <td class="<?= $h['status']=='PAID'?'status-paid':'status-unpaid' ?>">
        <?= $h['status'] ?>
    </td>
</tr>
<?php } ?>

</table>
</div>

</div>

</body>
</html>
