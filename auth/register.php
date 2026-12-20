<?php

include "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name =
        isset($_POST["full_name"])
        ? trim($_POST["full_name"])
        : "";

    $email =
        isset($_POST["email"])
        ? trim($_POST["email"])
        : "";

    $phone =
        isset($_POST["phone"])
        ? trim($_POST["phone"])
        : "";

    $password =
        isset($_POST["password"])
        ? $_POST["password"]
        : "";

    if (
        $full_name === "" ||
        $email === "" ||
        $password === ""
    ) {

        $message =
            "Please fill in all required fields.";

    } elseif (
        strlen($password) < 6
    ) {

        $message =
            "Password must be at least 6 characters.";

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $message =
            "Invalid email address.";

    } else {

        $check = $conn->prepare(
            "SELECT user_id
             FROM users
             WHERE email = ?"
        );

        $check->bind_param(
            "s",
            $email
        );

        $check->execute();

        $result =
            $check->get_result();

        if ($result->num_rows > 0) {

            $message =
                "Email already exists.";

        } else {

            $password_hash =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (
                    full_name,
                    email,
                    phone,
                    password_hash,
                    role
                )
                VALUES (?, ?, ?, ?, 'STAFF')"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $phone,
                $password_hash
            );

            if ($stmt->execute()) {

                $message =
                    "Registration successful. You can now login.";

            } else {

                $message =
                    "Registration failed.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>
        Register
    </title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>
        Create Account
    </h2>

    <?php if ($message): ?>

        <div class="alert">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label>
            Full Name
        </label>

        <input
            type="text"
            name="full_name"
            required
        >

        <label>
            Email
        </label>

        <input
            type="email"
            name="email"
            required
        >

        <label>
            Phone
        </label>

        <input
            type="text"
            name="phone"
        >

        <label>
            Password
        </label>

        <input
            type="password"
            name="password"
            minlength="6"
            required
        >

        <button type="submit">
            Register
        </button>

    </form>

    <p>
        Already registered?

        <a href="login.php">
            Login
        </a>
    </p>

</div>

</body>

</html>