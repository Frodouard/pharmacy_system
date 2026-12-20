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

if ($sale_id <= 0) {

    http_response_code(404);

    die("Invalid sale.");
}

$stmt = $conn->prepare(
    "SELECT sale_id, invoice_number
     FROM sales
     WHERE sale_id = ?"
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

    die("Sale not found.");
}

$items_stmt = $conn->prepare(
    "SELECT
        si.sale_item_id,
        si.medicine_id,
        si.quantity,
        si.unit_price,

        m.medicine_name,
        m.expiry_date

     FROM sale_items si

     INNER JOIN medicines m
        ON si.medicine_id =
           m.medicine_id

     WHERE si.sale_id = ?

     ORDER BY si.sale_item_id"
);

$items_stmt->bind_param(
    "i",
    $sale_id
);

$items_stmt->execute();

$current_items =
    $items_stmt->get_result()
               ->fetch_all(MYSQLI_ASSOC);

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $medicine_ids =
        isset($_POST["medicine_id"])
        ? $_POST["medicine_id"]
        : [];

    $quantities =
        isset($_POST["quantity"])
        ? $_POST["quantity"]
        : [];

    $remove =
        isset($_POST["remove"])
        ? $_POST["remove"]
        : [];

    if (
        empty($medicine_ids) ||
        count($medicine_ids) !==
            count($quantities)
    ) {

        $message =
            "Please add at least one medicine.";

    } else {

        $conn->begin_transaction();

        try {

            /*
             * Restore original stock first
             */

            foreach (
                $current_items
                as $item
            ) {

                $restore = $conn->prepare(
                    "UPDATE medicines
                     SET quantity =
                         quantity + ?,
                         status = 'AVAILABLE'
                     WHERE medicine_id = ?"
                );

                $restore->bind_param(
                    "ii",
                    $item["quantity"],
                    $item["medicine_id"]
                );

                $restore->execute();
            }

            /*
             * Build the new items and check
             * expiry + stock under lock
             */

            $total = 0;

            $new_items = [];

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

                if (
                    isset($remove[$i])
                ) {

                    continue;
                }

                if ($quantity <= 0) {

                    throw new Exception(
                        "Invalid quantity."
                    );
                }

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

                $medicine =
                    $stmt->get_result()
                         ->fetch_assoc();

                if (!$medicine) {

                    throw new Exception(
                        "Medicine not found."
                    );
                }

                if (
                    $medicine["expiry_date"]
                    < date("Y-m-d")
                ) {

                    throw new Exception(
                        $medicine["medicine_name"]
                        . " has expired."
                    );
                }

                if (
                    $quantity >
                    $medicine["quantity"]
                ) {

                    throw new Exception(
                        "Insufficient stock for "
                        . $medicine["medicine_name"]
                    );
                }

                $subtotal =
                    $quantity *
                    $medicine["unit_price"];

                $total += $subtotal;

                $new_items[] = [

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

            if (empty($new_items)) {

                throw new Exception(
                    "At least one medicine is required."
                );
            }

            /*
             * Replace sale items
             */

            $delete = $conn->prepare(
                "DELETE FROM sale_items
                 WHERE sale_id = ?"
            );

            $delete->bind_param(
                "i",
                $sale_id
            );

            $delete->execute();

            foreach ($new_items as $item) {

                $insert = $conn->prepare(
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

                $insert->bind_param(
                    "iiidd",
                    $sale_id,
                    $item["medicine_id"],
                    $item["quantity"],
                    $item["unit_price"],
                    $item["subtotal"]
                );

                $insert->execute();

                $stock = $conn->prepare(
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
             * Update sale total
             */

            $update_sale = $conn->prepare(
                "UPDATE sales
                 SET total_amount = ?
                 WHERE sale_id = ?"
            );

            $update_sale->bind_param(
                "di",
                $total,
                $sale_id
            );

            $update_sale->execute();

            $conn->commit();

            header(
                "Location: invoice.php?id="
                . $sale_id
            );

            exit();

        } catch (
            Exception $e
        ) {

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
        Edit Sale
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container sale-form">

    <h2>
        Edit Sale
        <?= htmlspecialchars(
            $sale["invoice_number"]
        ) ?>
    </h2>

    <?php if ($message): ?>

        <div class="alert error">

            <?= htmlspecialchars(
                $message
            ) ?>

        </div>

    <?php endif; ?>

    <form method="POST">

        <?php $index = 0; ?>

        <?php foreach (
            $current_items
            as $item
        ): ?>

        <div class="sale-row">

            <span class="medicine-name">

                <?= htmlspecialchars(
                    $item["medicine_name"]
                ) ?>

            </span>

            <input
                type="hidden"
                name="medicine_id[]"
                value="<?= $item["medicine_id"] ?>"
            >

            <label>
                Quantity
            </label>

            <input
                type="number"
                name="quantity[]"
                class="quantity"
                min="1"
                value="<?= $item["quantity"] ?>"
                required
            >

            <label>
                Remove
            </label>

            <input
                type="checkbox"
                name="remove[<?= $index ?>]"
                value="1"
            >

            <?php $index++; ?>

        </div>

        <?php endforeach; ?>

        <button type="submit">
            Save Changes
        </button>

        <p>

            <a href="invoice.php?id=<?= $sale_id ?>">
                Cancel
            </a>

        </p>

    </form>

</div>

</body>

</html>
