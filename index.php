<?php

session_start();

if (isset($_SESSION["user_id"])) {

    header("Location: dashboard.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Pharmacy Sales Management System
    </title>

    <link rel="stylesheet"
          href="css/style.css">

</head>

<body>

<div class="hero">

    <div class="hero-content">

        <h1>
            Pharmacy Sales Management System
        </h1>

        <p>
            Manage medicines, customers, sales,
            stock and invoices.
        </p>

        <div class="buttons">

            <a href="auth/login.php"
               class="btn">
                Login
            </a>

            <a href="auth/register.php"
               class="btn secondary">
                Register
            </a>

        </div>

    </div>

</div>

</body>

</html>