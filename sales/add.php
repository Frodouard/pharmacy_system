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

$customers = $conn->query(
    "SELECT *
     FROM customers
     ORDER BY customer_name"
);

$medicines = $conn->query(
    "SELECT *
     FROM medicines
     WHERE quantity > 0
     AND expiry_date >= CURDATE()
     ORDER BY medicine_name"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customer_id =
        isset($_POST["customer_id"])
        ? intval($_POST["customer_id"])
        : 0;

    $payment_method =
        isset($_POST["payment_method"])
        ? $_POST["payment_method"]
        : "CASH";

    $medicine_ids =
        isset($_POST["medicine_id"])
        ? $_POST["medicine_id"]
        : [];

    $quantities =
        isset($_POST["quantity"])
        ? $_POST["quantity"]
        : [];

    if (
        $customer_id <= 0
    ) {

        $message =
            "Please select a customer.";

    } elseif (
        empty($medicine_ids) ||
        empty($quantities) ||
        count($medicine_ids) !==
            count($quantities)
    ) {

        $message =
            "Please add at least one medicine.";

    } else {

        /*
         * START TRANSACTION
         *
         * This means all database operations
         * succeed together or fail together.
         */

        $conn->begin_transaction();

        try {

            $total = 0;

            $items = [];

            /*
             * Check each medicine
             */

            for (
                $i = 0;
                $i < count($medicine_ids);
                $i++
            ) {

                $medicine_id =
                    intval(
                        $medicine_ids[$i]
                    );

                $quantity =
                    intval(
                        $quantities[$i]
                    );

                if ($quantity <= 0) {

                    throw new Exception(
                        "Invalid quantity."
                    );
                }

                /*
                 * Lock medicine row
                 */

                $stmt = $conn->prepare(
                    "SELECT
                        medicine_name,
                        quantity,
                        unit_price,
                        expiry_date

                     FROM medicines

                     WHERE medicine_id = ?

                     FOR UPDATE"
                );

                $stmt->bind_param(
                    "i",
                    $medicine_id
                );

                $stmt->execute();

                $result =
                    $stmt->get_result();

                if (
                    $result->num_rows !== 1
                ) {

                    throw new Exception(
                        "Medicine not found."
                    );
                }

                $medicine =
                    $result->fetch_assoc();

                /*
                 * Check expiry
                 */

                if (
                    $medicine["expiry_date"]
                    < date("Y-m-d")
                ) {

                    throw new Exception(
                        $medicine["medicine_name"]
                        . " has expired."
                    );
                }

                /*
                 * Check stock
                 */

                if (
                    $quantity >
                    $medicine["quantity"]
                ) {

                    throw new Exception(
                        "Insufficient stock for "
                        . $medicine["medicine_name"]
                    );
                }

                /*
                 * Calculate subtotal
                 */

                $subtotal =
                    $quantity *
                    $medicine["unit_price"];

                $total += $subtotal;

                $items[] = [

                    "medicine_id"
                        => $medicine_id,

                    "quantity"
                        => $quantity,

                    "unit_price"
                        => $medicine["unit_price"],

                    "subtotal"
                        => $subtotal
                ];
            }

            /*
             * Generate invoice number
             */

            $invoice_number =
                "INV-"
                . date("YmdHis")
                . "-"
                . random_int(100, 999);

            /*
             * Insert sale
             */

            $sale = $conn->prepare(
                "INSERT INTO sales
                (
                    invoice_number,
                    customer_id,
                    sold_by,
                    total_amount,
                    payment_method
                )
                VALUES (?, ?, ?, ?, ?)"
            );

            $sale->bind_param(
                "siids",
                $invoice_number,
                $customer_id,
                $_SESSION["user_id"],
                $total,
                $payment_method
            );

            $sale->execute();

            $sale_id =
                $conn->insert_id;

            /*
             * Insert items and reduce stock
             */

            foreach ($items as $item) {

                $item_stmt =
                    $conn->prepare(
                        "INSERT INTO sale_items
                        (
                            sale_id,
                            medicine_id,
                            quantity,
                            unit_price,
                            subtotal
                        )
                        VALUES (?, ?, ?, ?, ?)"
                    );

                $item_stmt->bind_param(
                    "iiidd",
                    $sale_id,
                    $item["medicine_id"],
                    $item["quantity"],
                    $item["unit_price"],
                    $item["subtotal"]
                );

                $item_stmt->execute();

                /*
                 * Reduce stock
                 */

                $stock =
                    $conn->prepare(
                        "UPDATE medicines

                         SET quantity =
                             quantity - ?,

                             status =
                             CASE

                                WHEN quantity - ? <= 0
                                THEN 'OUT_OF_STOCK'

                                ELSE 'AVAILABLE'

                             END

                         WHERE medicine_id = ?"
                    );

                $stock->bind_param(
                    "iii",
                    $item["quantity"],
                    $item["quantity"],
                    $item["medicine_id"]
                );

                $stock->execute();
            }

            /*
             * Commit transaction
             */

            $conn->commit();

            header(
                "Location: invoice.php?id="
                . $sale_id
            );

            exit();

        } catch (
            Exception $e
        ) {

            /*
             * Undo everything
             */

            $conn->rollback();

            $message =
                $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <meta charset="UTF-8">

    <title>
        New Sale
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

    <script src="../js/script.js"
            defer></script>

</head>

<body>

<div class="form-container sale-form">

    <h2>
        Record Customer Purchase
    </h2>

    <?php if ($message): ?>

        <div class="alert error">

            <?= htmlspecialchars(
                $message
            ) ?>

        </div>

    <?php endif; ?>

    <form method="POST">

        <label>
            Customer
        </label>

        <select
            name="customer_id"
            required
        >

            <option value="">
                Select Customer
            </option>

            <?php while (
                $customer =
                $customers->fetch_assoc()
            ): ?>

                <option
                    value="<?= $customer["customer_id"] ?>"
                >

                    <?= htmlspecialchars(
                        $customer["customer_name"]
                    ) ?>

                    -
                    <?= htmlspecialchars(
                        $customer["phone"]
                    ) ?>

                </option>

            <?php endwhile; ?>

        </select>

        <h3>
            Medicines
        </h3>

        <div id="medicine-items">

            <div class="sale-row">

                <select
                    name="medicine_id[]"
                    class="medicine-select"
                    required
                >

                    <option value="">
                        Select Medicine
                    </option>

                    <?php

                    $medicines->data_seek(0);

                    while (
                        $medicine =
                        $medicines->fetch_assoc()
                    ):

                    ?>

                    <option
                        value="<?= $medicine["medicine_id"] ?>"
                        data-price="<?= $medicine["unit_price"] ?>"
                    >

                        <?= htmlspecialchars(
                            $medicine["medicine_name"]
                        ) ?>

                        -
                        <?= number_format(
                            $medicine["unit_price"],
                            2
                        ) ?>
                        RWF

                    </option>

                    <?php endwhile; ?>

                </select>

                <input
                    type="number"
                    name="quantity[]"
                    class="quantity"
                    min="1"
                    value="1"
                    required
                >

                <span class="subtotal">
                    0 RWF
                </span>

                <button
                    type="button"
                    class="remove-row"
                >
                    Remove
                </button>

            </div>

        </div>

        <button
            type="button"
            id="add-medicine"
        >
            + Add Medicine
        </button>

        <div class="total-box">

            Total:

            <strong id="grand-total">
                0 RWF
            </strong>

        </div>

        <label>
            Payment Method
        </label>

        <select
            name="payment_method"
            required
        >

            <option value="CASH">
                Cash
            </option>

            <option value="MOBILE_MONEY">
                Mobile Money
            </option>

            <option value="CARD">
                Card
            </option>

            <option value="BANK">
                Bank
            </option>

        </select>

        <button type="submit">
            Complete Sale
        </button>

    </form>

</div>

</body>

</html>