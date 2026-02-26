<?php
session_start();
include 'db/conn.php';

// Check if user is logged in and is owner
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'owner') {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['item_id']);
$select = "SELECT * FROM sales_system WHERE id = $id";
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
    <title>Update Sale Record</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="container">
        <h1>✏️ Update Sale Record</h1>
        <form action="includes/processes.php" method="POST">

            <div class="form-group">
                <label for="cornick">Cornick Flavor and Size:</label>
                <select name="cornick" id="cornick" required onchange="updatePrice()">
                    <option value="">-- Select a cornick --</option>
                    <?php
                    $cornick_products = "SELECT id, cornick, price, stock FROM inventory";
                    $cornick_result = mysqli_query($conn, $cornick_products);
                    while ($cornick_row = mysqli_fetch_assoc($cornick_result)) {
                        $selected = ($cornick_row['cornick'] == $row['cornick']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $cornick_row['cornick'] ?>" data-price="<?php echo $cornick_row['price'] ?>" <?php echo $selected ?>>
                            <?php echo htmlspecialchars($cornick_row['cornick']) ?>
                        </option>
                    <?php
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity:</label>
                <input type="number" name="quantity" id="quantity" value="<?php echo $row['quantity'] ?>" min="1" required onchange="calculateTotal()">
            </div>

            <div class="form-group">
                <label for="price">Price per Unit:</label>
                <input type="number" name="price" id="price" value="<?php echo $row['price'] ?>" step="0.01" required>
            </div>

            <div class="form-group">
                <label for="total">Total Amount:</label>
                <input type="number" name="total_amount" id="total" value="<?php echo $row['total_amount'] ?>" step="0.01" required>
            </div>

            <h3 style="margin-top: 20px; color: #555;">Customer Information</h3>

            <div class="form-group">
                <label for="names">Customer Name:</label>
                <input type="text" name="names" id="names" value="<?php echo htmlspecialchars($row['names']) ?>" required>
            </div>

            <div class="form-group">
                <label for="numbers">Phone Number:</label>
                <input type="text" name="numbers" id="numbers" value="<?php echo htmlspecialchars($row['numbers']) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address:</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($row['email']) ?>" placeholder="Enter email address">
            </div>

            <div class="form-group">
                <label for="address">Address:</label>
                <textarea name="address" id="address" placeholder="Enter customer address" rows="3"></textarea>
            </div>

            <input type="hidden" name="id" value="<?php echo $row['id'] ?>">

            <button type="submit" name="update_sales">Update Sale</button>
            <a href="index.php" class="back-link">← Back to Sales List</a>

        </form>
    </div>

    <script>
        function updatePrice() {
            const select = document.getElementById('motor');
            const priceInput = document.getElementById('price');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value) {
                priceInput.value = selectedOption.getAttribute('data-price');
                calculateTotal();
            }
        }

        function calculateTotal() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const price = parseFloat(document.getElementById('price').value) || 0;
            const total = quantity * price;
            document.getElementById('total').value = total.toFixed(2);
        }
    </script>
</body>

</html>