<?php

session_start();

include "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email =
        isset($_POST["email"])
        ? trim($_POST["email"])
        : "";

    $password =
        isset($_POST["password"])
        ? $_POST["password"]
        : "";

    if (
        $email === "" ||
        $password === ""
    ) {

        $message =
            "Please enter email and password.";

    } else {

    $stmt = $conn->prepare(
        "SELECT *
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->bind_param(
        "s",
        $email
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    if ($result->num_rows === 1) {

        $user =
            $result->fetch_assoc();

        if (
            $user["status"] !== "ACTIVE"
        ) {

            $message =
                "Your account is inactive.";

        } elseif (
            password_verify(
                $password,
                $user["password_hash"]
            )
        ) {

            $_SESSION["user_id"] =
                $user["user_id"];

            $_SESSION["full_name"] =
                $user["full_name"];

            $_SESSION["role"] =
                $user["role"];

            session_regenerate_id(
                true
            );

            header(
                "Location: ../dashboard.php"
            );

            exit();

        } else {

            $message =
                "Incorrect email or password.";
        }

    } else {

        $message =
            "Incorrect email or password.";
    }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Pharmacy Login
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>
        Pharmacy Login
    </h2>

    <?php if ($message): ?>

        <div class="alert error">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label>
            Email
        </label>

        <input
            type="email"
            name="email"
            required
        >

        <label>
            Password
        </label>

        <input
            type="password"
            name="password"
            required
        >

        <button type="submit">
            Login
        </button>

    </form>

    <p>
        Don't have an account?

        <a href="register.php">
            Register
        </a>
    </p>

</div>

</body>

</html>