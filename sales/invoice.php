<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header(
        "Location: ../auth/login.php"
    );

    exit();
}

$sale_id =
    isset($_GET["id"])
    ? intval($_GET["id"])
    : 0;

$stmt = $conn->prepare(
    "SELECT

        s.*,

        c.customer_name,
        c.phone,
        c.email,

        u.full_name AS sold_by

     FROM sales s

     INNER JOIN customers c
        ON s.customer_id =
           c.customer_id

     INNER JOIN users u
        ON s.sold_by =
           u.user_id

     WHERE s.sale_id = ?"
);

$stmt->bind_param(
    "i",
    $sale_id
);

$stmt->execute();

$sale =
    $stmt->get_result()
         ->fetch_assoc();

if (!$sale) {

    http_response_code(404);

    echo "<!DOCTYPE html>
<html>
<head>
    <meta charset=\"UTF-8\">
    <title>Invoice Not Found</title>
    <link rel=\"stylesheet\"
          href=\"../css/style.css\">
</head>
<body>
<div class=\"form-container\">
    <h2>Invoice Not Found</h2>
    <p>This sale does not exist or may have been removed.</p>
    <p><a href=\"list.php\">Back to Sales</a></p>
</div>
</body>
</html>";

    exit;
}

$items_stmt = $conn->prepare(
    "SELECT

        si.quantity,
        si.unit_price,
        si.subtotal,

        m.medicine_name

     FROM sale_items si

     INNER JOIN medicines m
        ON si.medicine_id =
           m.medicine_id

     WHERE si.sale_id = ?"
);

$items_stmt->bind_param(
    "i",
    $sale_id
);

$items_stmt->execute();

$items =
    $items_stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <meta charset="UTF-8">

    <title>
        <?= htmlspecialchars(
            $sale["invoice_number"]
        ) ?>
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="invoice">

    <div class="invoice-header">

        <h1>
            PHARMACY
        </h1>

        <h2>
            SALES INVOICE
        </h2>

        <p>
            Pharmacy Sales Management System
        </p>

    </div>

    <hr>

    <div class="invoice-details">

        <p>

            <strong>
                Invoice:
            </strong>

            <?= htmlspecialchars(
                $sale["invoice_number"]
            ) ?>

        </p>

        <p>

            <strong>
                Date:
            </strong>

            <?= $sale["sale_date"] ?>

        </p>

        <p>

            <strong>
                Customer:
            </strong>

            <?= htmlspecialchars(
                $sale["customer_name"]
            ) ?>

        </p>

        <p>

            <strong>
                Phone:
            </strong>

            <?= htmlspecialchars(
                $sale["phone"]
            ) ?>

        </p>

    </div>

    <table>

        <tr>

            <th>
                Medicine
            </th>

            <th>
                Quantity
            </th>

            <th>
                Unit Price
            </th>

            <th>
                Subtotal
            </th>

        </tr>

        <?php while (
            $item =
            $items->fetch_assoc()
        ): ?>

        <tr>

            <td>
                <?= htmlspecialchars(
                    $item["medicine_name"]
                ) ?>
            </td>

            <td>
                <?= $item["quantity"] ?>
            </td>

            <td>

                <?= number_format(
                    $item["unit_price"],
                    2
                ) ?>

                RWF

            </td>

            <td>

                <?= number_format(
                    $item["subtotal"],
                    2
                ) ?>

                RWF

            </td>

        </tr>

        <?php endwhile; ?>

    </table>

    <div class="invoice-total">

        <h2>

            TOTAL:

            <?= number_format(
                $sale["total_amount"],
                2
            ) ?>

            RWF

        </h2>

    </div>

    <p>

        <strong>
            Payment Method:
        </strong>

        <?= $sale["payment_method"] ?>

    </p>

    <p>

        <strong>
            Served By:
        </strong>

        <?= htmlspecialchars(
            $sale["sold_by"]
        ) ?>

    </p>

    <p class="thank-you">
        Thank you for choosing our pharmacy.
    </p>

    <button
        onclick="window.print()"
        class="print-button"
    >
        Print Invoice
    </button>

</div>

</body>

</html>