<?php
session_start();
include 'db/conn.php';

// Check if user is logged in and is owner
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'owner') {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['item_id']);
$select = "SELECT * FROM inventory WHERE id = $id";
$result = mysqli_query($conn, $select);
$row = mysqli_fetch_assoc($result);

// Check if record exists
if (!$row) {
    header("Location: index.php?error=record_not_found");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Inventory</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="container">
        <h1>📝 Update Inventory Item</h1>
        <form action="includes/processes.php" method="POST">

            <div class="form-group">
                <label for="inv_cornick">Cornick Flavor and Size:</label>
                <input type="text" name="inv_cornick" id="inv_cornick" value="<?php echo htmlspecialchars($row['cornick']) ?>" required>
            </div>

            <div class="form-group">
                <label for="inv_stock">Stock Quantity:</label>
                <input type="number" name="inv_stock" id="inv_stock" value="<?php echo $row['stock'] ?>" min="0" required>
            </div>

            <div class="form-group">
                <label for="inv_price">Price:</label>
                <input type="number" name="inv_price" id="inv_price" value="<?php echo $row['price'] ?>" step="0.01" min="0" required>
            </div>

            <input type="hidden" name="inv_id" value="<?php echo $row['id'] ?>">

            <button type="submit" name="update_inventory">Update Inventory</button>
            <a href="index.php" class="back-link">← Back to Inventory</a>

        </form>
    </div>
</body>

</html>
