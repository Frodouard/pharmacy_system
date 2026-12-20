<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header(
        "Location: ../auth/login.php"
    );

    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name =
        isset($_POST["customer_name"])
        ? trim($_POST["customer_name"])
        : "";

    $phone =
        isset($_POST["phone"])
        ? trim($_POST["phone"])
        : "";

    $email =
        isset($_POST["email"])
        ? trim($_POST["email"])
        : "";

    $address =
        isset($_POST["address"])
        ? trim($_POST["address"])
        : "";

    if (
        $name === "" ||
        $phone === ""
    ) {

        $message =
            "Customer name and phone are required.";

    } elseif (
        $email !== "" &&
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $message =
            "Invalid email address.";

    } else {

    $stmt = $conn->prepare(
        "INSERT INTO customers
        (
            customer_name,
            phone,
            email,
            address
        )
        VALUES (?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "ssss",
        $name,
        $phone,
        $email,
        $address
    );

    if ($stmt->execute()) {

        $message =
            "Customer registered successfully.";

    } else {

        $message =
            "Customer phone number may already exist.";
    }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Add Customer
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>
        Register Customer
    </h2>

    <?php if ($message): ?>

        <div class="alert">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label>
            Customer Name
        </label>

        <input
            type="text"
            name="customer_name"
            required
        >

        <label>
            Phone Number
        </label>

        <input
            type="text"
            name="phone"
            required
        >

        <label>
            Email
        </label>

        <input
            type="email"
            name="email"
        >

        <label>
            Address
        </label>

        <textarea
            name="address"
        ></textarea>

        <button type="submit">
            Save Customer
        </button>

    </form>

</div>

</body>

</html>