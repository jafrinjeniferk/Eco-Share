<?php

session_start();
include "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST["email"];
    $password = $_POST["password"];

    $sql = "SELECT * FROM users WHERE email = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];

            header("Location: dashboard.php");
            exit();

        } else {

            $message = "Invalid password.";

        }

    } else {

        $message = "User not found.";

    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Eco-Share - Login</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background: linear-gradient(135deg, #e8f8ee, #f8fff9);
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 40px;
            border-radius: 22px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.10);
        }

        .logo {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            color: #16834b;
            margin-bottom: 8px;
        }

        .tagline {
            text-align: center;
            color: #718078;
            margin-bottom: 30px;
        }

        .login-card label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .login-card input {
            margin-bottom: 18px;
        }

        .login-button {
            width: 100%;
            padding: 13px;
            font-size: 16px;
        }

        .error {
            background: #ffe8e8;
            color: #b42318;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
            color: #718078;
        }

        .register-link a {
            color: #16834b;
        }

        .eco-message {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #789184;
        }

    </style>

</head>

<body>

<div class="login-page">

    <div class="login-card">

        <div class="logo">
            🌱 Eco-Share
        </div>

        <p class="tagline">
            Share more. Buy less. Help your community.
        </p>


        <h2 style="text-align:center; margin-bottom:25px;">
            Welcome Back 👋
        </h2>


        <?php if ($message != "") { ?>

            <div class="error">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php } ?>


        <form method="POST">

            <label>
                Email
            </label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >


            <label>
                Password
            </label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >


            <button
                type="submit"
                class="login-button"
            >
                Login
            </button>

        </form>


        <div class="register-link">

            Don't have an account?

            <a href="register.php">
                Create an account
            </a>

        </div>


        <p class="eco-message">
            🌍 Small sharing. Big impact.
        </p>

    </div>

</div>

</body>

</html>