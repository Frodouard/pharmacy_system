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

            s.sale_id,
            s.invoice_number,
            s.sale_date,
            s.total_amount,
            s.payment_method,

            c.customer_name,
            c.phone,

            u.full_name

        FROM sales s

        INNER JOIN customers c
            ON s.customer_id =
               c.customer_id

        INNER JOIN users u
            ON s.sold_by =
               u.user_id

        ORDER BY s.sale_id DESC";

$result =
    $conn->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Sales
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="table-container">

    <h2>
        Sales Records
    </h2>

    <a href="add.php"
       class="btn">
        New Sale
    </a>

    <a href="search.php"
       class="btn">
        Search by Phone
    </a>

    <table>

        <tr>

            <th>
                Invoice
            </th>

            <th>
                Customer
            </th>

            <th>
                Phone
            </th>

            <th>
                Total
            </th>

            <th>
                Payment
            </th>

            <th>
                Date
            </th>

            <th>
                Sold By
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
                <?= htmlspecialchars(
                    $sale["phone"]
                ) ?>
            </td>

            <td>

                <?= number_format(
                    $sale["total_amount"],
                    2
                ) ?>

                RWF

            </td>

            <td>
                <?= $sale["payment_method"] ?>
            </td>

            <td>
                <?= $sale["sale_date"] ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $sale["full_name"]
                ) ?>
            </td>

            <td>

                <a
                    href="invoice.php?id=<?= $sale["sale_id"] ?>"
                >
                    View
                </a>

                |

                <a
                    href="edit.php?id=<?= $sale["sale_id"] ?>"
                >
                    Edit
                </a>

            </td>

        </tr>

        <?php endwhile; ?>

    </table>

</div>

</body>

</html>