<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header(
        "Location: ../auth/login.php"
    );

    exit();
}

$sql = "SELECT
            medicine_id,
            medicine_code,
            medicine_name,
            category,
            quantity,
            unit_price,
            expiry_date,
            status

        FROM medicines

        ORDER BY medicine_name";

$result =
    $conn->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Medicines
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="table-container">

    <h2>
        Medicines in Stock
    </h2>

    <a href="add.php"
       class="btn">
        Add Medicine
    </a>

    <table>

        <tr>

            <th>
                Code
            </th>

            <th>
                Name
            </th>

            <th>
                Category
            </th>

            <th>
                Quantity
            </th>

            <th>
                Unit Price
            </th>

            <th>
                Expiry
            </th>

            <th>
                Status
            </th>

        </tr>

        <?php while (
            $medicine =
            $result->fetch_assoc()
        ): ?>

        <tr>

            <td>
                <?= htmlspecialchars(
                    $medicine["medicine_code"]
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $medicine["medicine_name"]
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $medicine["category"] ?? ""
                ) ?>
            </td>

            <td>
                <?= $medicine["quantity"] ?>
            </td>

            <td>

                <?= number_format(
                    $medicine["unit_price"],
                    2
                ) ?>

                RWF

            </td>

            <td>
                <?= htmlspecialchars(
                    $medicine["expiry_date"]
                ) ?>
            </td>

            <td>

                <?php if (
                    $medicine["expiry_date"]
                    < date("Y-m-d")
                ): ?>

                    EXPIRED

                <?php elseif (
                    $medicine["status"]
                    === "AVAILABLE"
                ): ?>

                    AVAILABLE

                <?php else: ?>

                    OUT_OF_STOCK

                <?php endif; ?>

            </td>

        </tr>

        <?php endwhile; ?>

    </table>

</div>

</body>

</html>
