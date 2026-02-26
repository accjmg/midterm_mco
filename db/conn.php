<?php
/**
 * Sales Management System Database Connection
 * 
 * Member Contributions:
 * - GacusanaJohnMark: CREATE (Database & Tables)
 * - HabunganMark: READ (Retrieve Sales & Inventory Data)
 * - BajalaLawrence: UPDATE (Modify Sales & Stock)
 * - HabonDanMark: DELETE (Remove Sales Records)
 */

$host = "localhost";
$user = "root";
$password = "";
$database = "cornick_business_management";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// SQL to create tables (run this once to setup database)
$sql_inventory = "CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    motor VARCHAR(100) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$sql_sales = "CREATE TABLE IF NOT EXISTS sales_system (
    id INT AUTO_INCREMENT PRIMARY KEY,
    motor VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    names VARCHAR(100) NOT NULL,
    numbers VARCHAR(15) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    total_amount DECIMAL(10, 2) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$sql_customers = "CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    total_purchases DECIMAL(10, 2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Execute table creation if they don't exist
mysqli_query($conn, $sql_inventory);
mysqli_query($conn, $sql_sales);
mysqli_query($conn, $sql_customers);

// Backwards-compatibility: ensure commonly-used columns exist (if DB was created earlier without them)
// These ALTER statements use IF NOT EXISTS which requires MySQL/MariaDB recent versions.
mysqli_query($conn, "ALTER TABLE customers ADD COLUMN IF NOT EXISTS total_purchases DECIMAL(10,2) DEFAULT 0");
mysqli_query($conn, "ALTER TABLE sales_system ADD COLUMN IF NOT EXISTS sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
mysqli_query($conn, "ALTER TABLE inventory ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
// Ensure `phone` column exists for older databases
mysqli_query($conn, "ALTER TABLE customers ADD COLUMN IF NOT EXISTS phone VARCHAR(15) DEFAULT ''");
// Ensure `name` column exists (some older versions used `names` elsewhere)
mysqli_query($conn, "ALTER TABLE customers ADD COLUMN IF NOT EXISTS name VARCHAR(100) DEFAULT ''");
// Ensure `quantity` exists on sales_system (fixes INSERT errors from older schemas)
mysqli_query($conn, "ALTER TABLE sales_system ADD COLUMN IF NOT EXISTS quantity INT NOT NULL DEFAULT 1");
// Ensure `total_amount` exists on sales_system
mysqli_query($conn, "ALTER TABLE sales_system ADD COLUMN IF NOT EXISTS total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00");
?>
