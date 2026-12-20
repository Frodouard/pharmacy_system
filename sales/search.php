<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header(
        "Location: ../auth/login.php"
    );

    exit();
}

$result = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $phone =
        trim($_POST["phone"]);

    $stmt = $conn->prepare(
        "SELECT

            s.sale_id,
            s.invoice_number,
            s.sale_date,
            s.total_amount,
            s.payment_method,

            c.customer_name,
            c.phone

         FROM sales s

         INNER JOIN customers c
             ON s.customer_id =
                c.customer_id

         WHERE c.phone = ?

         ORDER BY s.sale_date DESC"
    );

    $stmt->bind_param(
        "s",
        $phone
    );

    $stmt->execute();

    $result =
        $stmt->get_result();
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Search Sales
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>
        Search Sales by Phone
    </h2>

    <form method="POST">

        <label>
            Customer Phone Number
        </label>

        <input
            type="text"
            name="phone"
            placeholder="0780000000"
            required
        >

        <button type="submit">
            Search
        </button>

    </form>

    <?php if ($result !== null): ?>

        <?php if ($result->num_rows > 0): ?>

            <table>

                <tr>

                    <th>
                        Invoice
                    </th>

                    <th>
                        Customer
                    </th>

                    <th>
                        Date
                    </th>

                    <th>
                        Total
                    </th>

                    <th>
                        Action
                    </th>

                </tr>

                <?php while (
                    $sale =
                    $result->fetch_assoc()
                ): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars(
                            $sale["invoice_number"]
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $sale["customer_name"]
                        ) ?>
                    </td>

                    <td>
                        <?= $sale["sale_date"] ?>
                    </td>

                    <td>

                        <?= number_format(
                            $sale["total_amount"],
                            2
                        ) ?>

                        RWF

                    </td>

                    <td>

                        <a
                            href="invoice.php?id=<?= $sale["sale_id"] ?>"
                        >
                            Invoice
                        </a>

                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        <?php else: ?>

            <div class="alert error">

                No sales found for this phone number.

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>

</html>