<?php
session_start();
include 'db/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION['user_role'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambros Cornick Business</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="container">
        <div class="header-top">
            <h1>🌽 Ambros Cornick Business 🌽</h1>
            <div class="user-info">
                <span class="role-badge <?php echo $user_role; ?>">
                    <?php echo $user_role === 'owner' ? '👨‍💼 Owner / Manager' : '👤 Customer'; ?>
                </span>
                <a href="includes/processes.php?logout=1" class="logout-btn">Logout</a>
            </div>
        </div>

        <?php
        // Display alerts
        if (isset($_GET['insert'])) {
            $class = $_GET['insert'] == 'success' ? 'success' : 'error';
            $message = $_GET['insert'] == 'success' ? 'Sale recorded successfully!' : 'Failed to record sale.';
            echo "<div class='alert $class'>$message</div>";
        }
        if (isset($_GET['update'])) {
            $class = $_GET['update'] == 'success' ? 'success' : 'error';
            $message = $_GET['update'] == 'success' ? 'Sale updated successfully!' : 'Failed to update sale.';
            echo "<div class='alert $class'>$message</div>";
        }
        if (isset($_GET['delete'])) {
            $class = $_GET['delete'] == 'success' ? 'success' : 'error';
            $message = $_GET['delete'] == 'success' ? 'Sale deleted successfully!' : 'Failed to delete sale.';
            echo "<div class='alert $class'>$message</div>";
        }
        ?>

        <!-- INVENTORY MANAGEMENT SECTION - OWNER ONLY -->
        <?php if ($user_role === 'owner') { ?>
        <div class="section">
            <h2>📦 Inventory Management</h2>
            <form action="includes/processes.php" method="POST">
                <div class="form-group">
                    <label for="inv_cornick">Cornick Flavor and Size:</label>
                    <input type="text" name="inv_cornick" id="inv_cornick" placeholder="Enter cornick flavor and size" required>
                </div>
                <div class="form-group">
                    <label for="inv_stock">Stock Quantity:</label>
                    <input type="number" name="inv_stock" id="inv_stock" placeholder="Enter stock quantity" min="1" required>
                </div>
                <div class="form-group">
                    <label for="inv_price">Price:</label>
                    <input type="number" name="inv_price" id="inv_price" placeholder="Enter price" step="0.01" min="0" required>
                </div>
                <button type="submit" name="add_inventory">Add to Inventory</button>
            </form>

            <table>
                <tr>
                    <th>Cornick Flavor and Size</th>
                    <th>Stock</th>
                    <th>Price</th>
                    <th>Added Date</th>
                    <th>Actions</th>
                </tr>
                <?php
                $select = "SELECT * FROM inventory ORDER BY created_at DESC";
                $result = mysqli_query($conn, $select);
                while ($row = mysqli_fetch_assoc($result)) {
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['cornick']) ?></td>
                        <td><?php echo $row['stock'] ?></td>
                        <td>₱<?php echo number_format($row['price'], 2) ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])) ?></td>
                        <td>
                            <div class="action-links">
                                <a href="update_inventory.php?item_id=<?php echo $row['id'] ?>">Update</a>
                                <a href="includes/processes.php?process=delete_inventory&item_id=<?php echo $row['id'] ?>" class="delete" onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php
                }
                ?>
            </table>
        </div>
        <?php } ?>

        <!-- AVAILABLE PRODUCTS SECTION - CUSTOMERS VIEW -->
        <?php if ($user_role === 'customer') { ?>
        <div class="section">
            <h2>🛍️ Available Cornick Products</h2>
            <table>
                <tr>
                    <th>Cornick Flavor and Size</th>
                    <th>Price</th>
                    <th>Available Stock</th>
                </tr>
                <?php
                $select = "SELECT cornick, price, stock FROM inventory WHERE stock > 0 ORDER BY cornick ASC";
                $result = mysqli_query($conn, $select);
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['cornick']) ?></td>
                            <td>₱<?php echo number_format($row['price'], 2) ?></td>
                            <td><strong><?php echo $row['stock'] ?></strong> units</td>
                        </tr>
                    <?php
                    }
                } else {
                    echo "<tr><td colspan='3' style='text-align:center;'>No products available at the moment</td></tr>";
                }
                ?>
            </table>
        </div>
        <?php } ?>

        <!-- SALES SECTION - CUSTOMERS ONLY -->
        <?php if ($user_role === 'customer') { ?>
        <div class="section">
            <h2>🌽 Record New Sale</h2>
            <form action="includes/processes.php" method="POST">
                <div class="form-group">
                    <label for="cornick">Select Cornick:</label>
                    <select name="cornick" id="cornick" required onchange="updatePrice()">
                        <option value="">-- Select a cornick --</option>
                        <?php
                        $cornick_products = "SELECT id, cornick, price, stock FROM inventory WHERE stock > 0";
                        $cornick_result = mysqli_query($conn, $cornick_products);
                        while ($cornick_row = mysqli_fetch_assoc($cornick_result)) {
                        ?>
                            <option value="<?php echo $cornick_row['id'] ?>" data-price="<?php echo $cornick_row['price'] ?>" data-stock="<?php echo $cornick_row['stock'] ?>">
                                <?php echo htmlspecialchars($cornick_row['cornick']) ?> (Stock: <?php echo $cornick_row['stock'] ?>)
                            </option>
                        <?php
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity:</label>
                    <input type="number" name="quantity" id="quantity" placeholder="Enter quantity" min="1" value="1" required onchange="calculateTotal()">
                </div>

                <div class="form-group">
                    <label for="price">Price per Unit:</label>
                    <input type="number" name="price" id="price" placeholder="Price" step="0.01" readonly>
                </div>

                <div class="form-group">
                    <label for="total">Total Amount:</label>
                    <input type="number" name="total_amount" id="total" placeholder="Total Amount" step="0.01" readonly>
                </div>

                <h3 style="margin-top: 20px; color: #555;">Customer Information</h3>

                <div class="form-group">
                    <label for="names">Customer Name:</label>
                    <input type="text" name="names" id="names" placeholder="Enter customer name" required>
                </div>

                <div class="form-group">
                    <label for="numbers">Phone Number:</label>
                    <input type="text" name="numbers" id="numbers" placeholder="Enter phone number" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" name="email" id="email" placeholder="Enter email address">
                </div>

                <div class="form-group">
                    <label for="address">Address:</label>
                    <textarea name="address" id="address" placeholder="Enter customer address" rows="3"></textarea>
                </div>

                <button type="submit" name="insert_sales">Record Sale</button>
            </form>
        </div>

        <!-- CUSTOMER SALES HISTORY - CUSTOMERS ONLY -->
        <div class="section">
            <h2>📋 My Sales History</h2>
            <form method="GET" style="margin-bottom: 20px;">
                <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                    <input type="text" name="search_name" placeholder="Search by your name..." value="<?php echo isset($_GET['search_name']) ? htmlspecialchars($_GET['search_name']) : ''; ?>" style="flex: 1; padding: 10px; border: 2px solid #e0e0e0; border-radius: 6px;">
                    <button type="submit" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 6px; cursor: pointer;">Search</button>
                </div>
            </form>
            
            <table>
                <tr>
                    <th>Cornick</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total Amount</th>
                    <th>Phone</th>
                    <th>Sale Date</th>
                    <th>Actions</th>
                </tr>
                <?php
                $search_name = isset($_GET['search_name']) ? mysqli_real_escape_string($conn, $_GET['search_name']) : '';
                
                if ($search_name) {
                    $select = "SELECT * FROM sales_system WHERE names LIKE '%$search_name%' ORDER BY sale_date DESC";
                } else {
                    $select = "SELECT * FROM sales_system ORDER BY sale_date DESC LIMIT 50";
                }
                
                $result = mysqli_query($conn, $select);
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['cornick']) ?></td>
                            <td><?php echo $row['quantity'] ?></td>
                            <td>₱<?php echo number_format($row['price'], 2) ?></td>
                            <td>₱<?php echo number_format($row['total_amount'], 2) ?></td>
                            <td><?php echo htmlspecialchars($row['numbers']) ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($row['sale_date'])) ?></td>
                            <td>
                                <div class="action-links">
                                    <a href="update.php?item_id=<?php echo $row['id'] ?>">Update</a>
                                    <a href="includes/processes.php?process=delete&item_id=<?php echo $row['id'] ?>" class="delete" onclick="return confirm('Are you sure?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php
                    }
                } else {
                    if ($search_name) {
                        echo "<tr><td colspan='7' style='text-align:center;'>No sales records found for '{$search_name}'</td></tr>";
                    } else {
                        echo "<tr><td colspan='7' style='text-align:center;'>No sales records yet. Enter your name to search your sales.</td></tr>";
                    }
                }
                ?>
            </table>
        </div>
        <?php } ?>

        <!-- SALES HISTORY SECTION - OWNER ONLY -->
        <?php if ($user_role === 'owner') { ?>
        <div class="section">
            <h2>📋 Sales History</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Cornick</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total Amount</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Sale Date</th>
                    <th>Actions</th>
                </tr>
                <?php
                $select = "SELECT * FROM sales_system ORDER BY sale_date DESC";
                $result = mysqli_query($conn, $select);
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                        <tr>
                            <td><?php echo $row['id'] ?></td>
                            <td><?php echo htmlspecialchars($row['cornick']) ?></td>
                            <td><?php echo $row['quantity'] ?></td>
                            <td>₱<?php echo number_format($row['price'], 2) ?></td>
                            <td>₱<?php echo number_format($row['total_amount'], 2) ?></td>
                            <td><?php echo htmlspecialchars($row['names']) ?></td>
                            <td><?php echo htmlspecialchars($row['numbers']) ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($row['sale_date'])) ?></td>
                            <td>
                                <div class="action-links">
                                    <a href="update.php?item_id=<?php echo $row['id'] ?>">Update</a>
                                    <a href="includes/processes.php?process=delete&item_id=<?php echo $row['id'] ?>" class="delete" onclick="return confirm('Are you sure?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php
                    }
                } else {
                    echo "<tr><td colspan='9' style='text-align:center;'>No sales records yet</td></tr>";
                }
                ?>
            </table>
        </div>

        <!-- CUSTOMER RECORDS SECTION - OWNER ONLY -->
        <div class="section">
            <h2>👥 Customer Records</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Total Purchases</th>
                    <th>Registered Date</th>
                </tr>
                <?php
                $select = "SELECT * FROM customers ORDER BY created_at DESC";
                $result = mysqli_query($conn, $select);
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                        <tr>
                            <td><?php echo $row['id'] ?></td>
                            <td><?php echo htmlspecialchars($row['name']) ?></td>
                            <td><?php echo htmlspecialchars($row['phone']) ?></td>
                            <td><?php echo htmlspecialchars($row['email']) ?></td>
                            <td><?php echo htmlspecialchars($row['address']) ?></td>
                            <td>₱<?php echo number_format($row['total_purchases'], 2) ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php
                    }
                } else {
                    echo "<tr><td colspan='7' style='text-align:center;'>No customer records yet</td></tr>";
                }
                ?>
            </table>
        </div>
        <?php } ?>

    </div>

    <script>
        function updatePrice() {
            const select = document.getElementById('cornick');
            const priceInput = document.getElementById('price');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value) {
                priceInput.value = selectedOption.getAttribute('data-price');
                calculateTotal();
            } else {
                priceInput.value = '';
                document.getElementById('total').value = '';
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