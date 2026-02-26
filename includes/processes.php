<?php
/**
 * Sales Management System - Backend Processes
 * 
 * Member Contributions:
 * - GacusanaJohnMark: CREATE (Insert new sales & inventory)
 * - HabunganMark: READ (Retrieve data for display)
 * - BajalaLawrence: UPDATE (Modify existing records & inventory deduction)
 * - HabonDanMark: DELETE (Remove sales records & restore stock)
 */

session_start();
include '../db/conn.php';

// ===== LOGIN / LOGOUT OPERATIONS =====

// Define owner password (change this to your desired password)
define('OWNER_PASSWORD', 'admin123');

// Handle user login
if (isset($_POST['user_login'])) {
    $user_role = isset($_POST['user_role']) ? $_POST['user_role'] : '';
    
    if ($user_role === 'owner') {
        // Validate owner password
        $owner_password = isset($_POST['owner_password']) ? $_POST['owner_password'] : '';
        
        if ($owner_password === OWNER_PASSWORD) {
            $_SESSION['user_role'] = 'owner';
            header("Location: ../index.php");
        } else {
            header("Location: ../login.php?error=invalid_password");
        }
    } else if ($user_role === 'customer') {
        $_SESSION['user_role'] = 'customer';
        header("Location: ../index.php");
    } else {
        header("Location: ../login.php?error=invalid_role");
    }
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ../login.php?logout=true");
    exit();
}

// ===== CREATE OPERATIONS (GacusanaJohnMark) =====

// Add new inventory
if (isset($_POST['add_inventory'])) {
    $cornick = mysqli_real_escape_string($conn, $_POST['inv_cornick']);
    $stock = intval($_POST['inv_stock']);
    $price = floatval($_POST['inv_price']);

    $insertquery = "INSERT INTO inventory (cornick, stock, price) 
                    VALUES ('$cornick', '$stock', '$price')";

    if (mysqli_query($conn, $insertquery)) {
        header("Location: ../index.php?insert=success");
    } else {
        header("Location: ../index.php?insert=failed");
    }
    exit();
}

// Insert new sale and deduct stock automatically
if (isset($_POST['insert_sales'])) {
    $cornick_id = intval($_POST['cornick']);
    $quantity = intval($_POST['quantity']);
    $names = mysqli_real_escape_string($conn, $_POST['names']);
    $numbers = mysqli_real_escape_string($conn, $_POST['numbers']);
    $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
    $address = isset($_POST['address']) ? mysqli_real_escape_string($conn, $_POST['address']) : '';
    $total_amount = floatval($_POST['total_amount']);

    // Validate cornick ID is selected
    if (!$cornick_id) {
        header("Location: ../index.php?insert=failed");
        exit();
    }

    // Get cornick details from inventory
    $cornick_query = "SELECT cornick, price, stock FROM inventory WHERE id = $cornick_id";
    $cornick_result = mysqli_query($conn, $cornick_query);
    $cornick_row = mysqli_fetch_assoc($cornick_result);

    // Check if cornick exists and has sufficient stock
    if (!$cornick_row || $cornick_row['stock'] < $quantity) {
        header("Location: ../index.php?insert=failed");
        exit();
    }

    $cornick = $cornick_row['cornick'];
    $price = $cornick_row['price'];

    // Check if customer already exists
    $customer_check = "SELECT id, total_purchases FROM customers WHERE phone = '$numbers'";
    $check_result = mysqli_query($conn, $customer_check);

    if (mysqli_num_rows($check_result) > 0) {
        // Update existing customer
        $customer = mysqli_fetch_assoc($check_result);
        $customer_id = $customer['id'];
        $new_total = $customer['total_purchases'] + $total_amount;
        
        $update_customer = "UPDATE customers SET total_purchases = $new_total WHERE id = $customer_id";
        mysqli_query($conn, $update_customer);
    } else {
        // Create new customer
        $insert_customer = "INSERT INTO customers (name, phone, email, address, total_purchases) 
                           VALUES ('$names', '$numbers', '$email', '$address', $total_amount)";
        mysqli_query($conn, $insert_customer);
    }

    // Insert sale record
    $insertquery = "INSERT INTO sales_system (cornick, price, names, numbers, email, quantity, total_amount) 
                    VALUES ('$cornick', '$price', '$names', '$numbers', '$email', '$quantity', '$total_amount')";

    if (mysqli_query($conn, $insertquery)) {
        // Deduct stock from inventory automatically
        $new_stock = $cornick_row['stock'] - $quantity;
        $update_inventory = "UPDATE inventory SET stock = $new_stock WHERE id = $cornick_id";
        mysqli_query($conn, $update_inventory);

        header("Location: ../index.php?insert=success");
    } else {
        header("Location: ../index.php?insert=failed");
    }
    exit();
}

// ===== UPDATE OPERATIONS (BajalaLawrence) =====

// Update existing sale
if (isset($_POST['update_sales'])) {
    $id = intval($_POST['id']);
    $cornick = mysqli_real_escape_string($conn, $_POST['cornick']);
    $price = floatval($_POST['price']);
    $names = mysqli_real_escape_string($conn, $_POST['names']);
    $numbers = mysqli_real_escape_string($conn, $_POST['numbers']);
    $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
    $address = isset($_POST['address']) ? mysqli_real_escape_string($conn, $_POST['address']) : '';
    $quantity = intval($_POST['quantity']);
    $total_amount = floatval($_POST['total_amount']);

    // Get old sale data BEFORE updating
    $old_sale = "SELECT quantity, total_amount FROM sales_system WHERE id = $id";
    $old_result = mysqli_query($conn, $old_sale);
    $old_row = mysqli_fetch_assoc($old_result);
    
    if (!$old_row) {
        header("Location: ../index.php?update=failed");
        exit();
    }
    
    $old_quantity = $old_row['quantity'];
    $old_total = $old_row['total_amount'];

    // Find the inventory item
    $find_inventory = "SELECT id FROM inventory WHERE cornick = '$cornick'";
    $inv_result = mysqli_query($conn, $find_inventory);
    $inv_row = mysqli_fetch_assoc($inv_result);
    
    if (!$inv_row) {
        header("Location: ../index.php?update=failed");
        exit();
    }
    $cornick_id = $inv_row['id'];

    // Adjust inventory: restore old quantity and deduct new quantity
    $stock_adjustment = $old_quantity - $quantity;
    $update_stock = "UPDATE inventory SET stock = stock + $stock_adjustment WHERE id = $cornick_id";
    mysqli_query($conn, $update_stock);

    // Update sale record
    $update = "UPDATE sales_system SET cornick = '$cornick', price = '$price', names = '$names', 
               numbers = '$numbers', email = '$email', quantity = '$quantity', total_amount = '$total_amount' 
               WHERE id = $id";

    if (mysqli_query($conn, $update)) {
        // Calculate difference with old total retrieved before update
        $difference = $total_amount - $old_total;
        
        // Update customer total purchases and other info
        $customer_update = "UPDATE customers SET total_purchases = total_purchases + $difference, name = '$names', email = '$email', address = '$address' WHERE phone = '$numbers'";
        mysqli_query($conn, $customer_update);
        
        header("Location: ../index.php?update=success");
    } else {
        header("Location: ../index.php?update=failed");
    }
    exit();
}

// Update inventory
if (isset($_POST['update_inventory'])) {
    $id = intval($_POST['inv_id']);
    $cornick = mysqli_real_escape_string($conn, $_POST['inv_cornick']);
    $stock = intval($_POST['inv_stock']);
    $price = floatval($_POST['inv_price']);

    $update = "UPDATE inventory SET cornick = '$cornick', stock = '$stock', price = '$price' WHERE id = $id";

    if (mysqli_query($conn, $update)) {
        header("Location: ../index.php?update=success");
    } else {
        header("Location: ../index.php?update=failed");
    }
    exit();
}

// ===== DELETE OPERATIONS (HabonDanMark) =====

// Delete sale and restore stock
if (isset($_GET['process']) && $_GET['process'] == "delete") {
    $item_id = intval($_GET['item_id']);

    // Get sale details to restore stock
    $sale_query = "SELECT cornick, quantity FROM sales_system WHERE id = $item_id";
    $sale_result = mysqli_query($conn, $sale_query);
    $sale_row = mysqli_fetch_assoc($sale_result);

    if ($sale_row) {
        $cornick_name = $sale_row['cornick'];
        $quantity = $sale_row['quantity'];

        // Restore inventory stock
        $restore_stock = "UPDATE inventory SET stock = stock + $quantity WHERE cornick = '$cornick_name'";
        mysqli_query($conn, $restore_stock);
    }

    // Delete sale record
    $delete = "DELETE FROM sales_system WHERE id = $item_id";
    $query = mysqli_query($conn, $delete);

    if ($query) {
        header("Location: ../index.php?delete=success");
    } else {
        header("Location: ../index.php?delete=failed");
    }
    exit();
}

// Delete inventory
if (isset($_GET['process']) && $_GET['process'] == "delete_inventory") {
    $item_id = intval($_GET['item_id']);

    $delete = "DELETE FROM inventory WHERE id = $item_id";
    $query = mysqli_query($conn, $delete);

    if ($query) {
        header("Location: ../index.php?delete=success");
    } else {
        header("Location: ../index.php?delete=failed");
    }
    exit();
}

?>