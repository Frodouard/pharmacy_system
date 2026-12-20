<?php

session_start();

include "config/database.php";

if (!isset($_SESSION["user_id"])) {

    header(
        "Location: auth/login.php"
    );

    exit();
}

$total_medicines =
    $conn->query(
        "SELECT COUNT(*) AS total
         FROM medicines"
    )->fetch_assoc()["total"];

$total_customers =
    $conn->query(
        "SELECT COUNT(*) AS total
         FROM customers"
    )->fetch_assoc()["total"];

$total_sales =
    $conn->query(
        "SELECT COUNT(*) AS total
         FROM sales
         WHERE status = 'COMPLETED'"
    )->fetch_assoc()["total"];

$total_revenue =
    $conn->query(
        "SELECT COALESCE(
            SUM(total_amount), 0
         ) AS total
         FROM sales
         WHERE status = 'COMPLETED'"
    )->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Pharmacy Dashboard
    </title>

    <link rel="stylesheet"
          href="css/style.css">

</head>

<body>

<nav>

    <h2>
        Pharmacy System
    </h2>

    <a href="dashboard.php">
        Dashboard
    </a>

    <a href="medicines/add.php">
        Add Medicine
    </a>

    <a href="medicines/list.php">
        Medicines
    </a>

    <a href="customers/add.php">
        Customer
    </a>

    <a href="sales/add.php">
        New Sale
    </a>

    <a href="sales/list.php">
        Sales
    </a>

    <a href="sales/search.php">
        Search
    </a>

    <a href="auth/logout.php">
        Logout
    </a>

</nav>

<main class="dashboard">

    <h1>
        Welcome,
        <?= htmlspecialchars(
            $_SESSION["full_name"]
        ) ?>
    </h1>

    <div class="cards">

        <div class="card">

            <h3>
                Medicines
            </h3>

            <p>
                <?= $total_medicines ?>
            </p>

        </div>

        <div class="card">

            <h3>
                Customers
            </h3>

            <p>
                <?= $total_customers ?>
            </p>

        </div>

        <div class="card">

            <h3>
                Completed Sales
            </h3>

            <p>
                <?= $total_sales ?>
            </p>

        </div>

        <div class="card">

            <h3>
                Total Revenue
            </h3>

            <p>
                <?= number_format(
                    $total_revenue,
                    2
                ) ?>
                RWF
            </p>

        </div>

    </div>

</main>

</body>

</html>