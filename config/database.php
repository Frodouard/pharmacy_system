<?php

mysqli_report(
    MYSQLI_REPORT_ERROR |
    MYSQLI_REPORT_STRICT
);

set_exception_handler(
    function (Throwable $e) {

        error_log(
            "[" . date("Y-m-d H:i:s") . "] "
            . $e->getMessage()
        );

        http_response_code(500);

        if (ini_get("display_errors")) {

            echo "<pre>"
                . htmlspecialchars(
                    $e->getMessage()
                )
                . "</pre>";

        } else {

            echo "An unexpected error occurred. "
                . "Please try again.";
        }

        exit;
    }
);

$host = "localhost";
$username = "root";
$password = "";
$database = "pharmacy_sales_system";

try {

    $conn = new mysqli(
        $host,
        $username,
        $password,
        $database
    );

} catch (mysqli_sql_exception $e) {

    error_log(
        "[" . date("Y-m-d H:i:s") . "] DB connection: "
        . $e->getMessage()
    );

    http_response_code(500);

    die(
        "Database connection failed. "
        . "Please contact the administrator."
    );
}

$conn->set_charset("utf8mb4");
