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

    $code =
        isset($_POST["medicine_code"])
        ? trim($_POST["medicine_code"])
        : "";

    $name =
        isset($_POST["medicine_name"])
        ? trim($_POST["medicine_name"])
        : "";

    $category =
        isset($_POST["category"])
        ? trim($_POST["category"])
        : "";

    $description =
        isset($_POST["description"])
        ? trim($_POST["description"])
        : "";

    $quantity =
        isset($_POST["quantity"])
        ? intval($_POST["quantity"])
        : 0;

    $unit_price =
        isset($_POST["unit_price"])
        ? floatval($_POST["unit_price"])
        : 0;

    $expiry_date =
        isset($_POST["expiry_date"])
        ? $_POST["expiry_date"]
        : "";

    if (
        $code === "" ||
        $name === "" ||
        $expiry_date === ""
    ) {

        $message =
            "Medicine code, name and expiry date are required.";

    } elseif (
        $quantity < 0 ||
        $unit_price <= 0
    ) {

        $message =
            "Enter valid quantity and price.";

    } elseif (
        !strtotime($expiry_date) ||
        $expiry_date < date("Y-m-d")
    ) {

        $message =
            "Expiry date must be today or in the future.";

    } else {

        $status =
            $quantity > 0
            ? "AVAILABLE"
            : "OUT_OF_STOCK";

        $stmt = $conn->prepare(
            "INSERT INTO medicines
            (
                medicine_code,
                medicine_name,
                category,
                description,
                quantity,
                unit_price,
                expiry_date,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssssidss",
            $code,
            $name,
            $category,
            $description,
            $quantity,
            $unit_price,
            $expiry_date,
            $status
        );

        if ($stmt->execute()) {

            $message =
                "Medicine added successfully.";

        } else {

            $message =
                "Could not add medicine. Medicine code may already exist.";
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Add Medicine
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>
        Add Medicine
    </h2>

    <?php if ($message): ?>

        <div class="alert">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label>
            Medicine Code
        </label>

        <input
            type="text"
            name="medicine_code"
            placeholder="MED004"
            required
        >

        <label>
            Medicine Name
        </label>

        <input
            type="text"
            name="medicine_name"
            required
        >

        <label>
            Category
        </label>

        <input
            type="text"
            name="category"
        >

        <label>
            Description
        </label>

        <textarea
            name="description"
        ></textarea>

        <label>
            Quantity
        </label>

        <input
            type="number"
            name="quantity"
            min="0"
            required
        >

        <label>
            Unit Price (RWF)
        </label>

        <input
            type="number"
            name="unit_price"
            min="1"
            step="0.01"
            required
        >

        <label>
            Expiry Date
        </label>

        <input
            type="date"
            name="expiry_date"
            required
        >

        <button type="submit">
            Add Medicine
        </button>

    </form>

</div>

</body>

</html>