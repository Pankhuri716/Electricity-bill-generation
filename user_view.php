<?php
include "db.php";
if(isset($_POST['view'])){
$q=mysqli_query($conn,"SELECT * FROM bills WHERE service_number='$_POST[service]'");
while($b=mysqli_fetch_assoc($q)){
echo "Bill: ".$b['bill_number']." | Amount: ".$b['total'].
" | Status: ".$b['status']."<br>";
}
}
?>

<form method="post">
<h2>View Bills</h2>
<input name="service" placeholder="Service Number" required>
<button name="view">View Bills</button>
</form>
