
<?php

require "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $mobile = trim($_POST["mobile"]);
    $password = $_POST["password"];
    $locality = trim($_POST["locality"]);

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users
            (name, email, mobile, password, locality)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssss",
        $name,
        $email,
        $mobile,
        $hashed_password,
        $locality
    );

    if ($stmt->execute()) {

        $message = "Registration successful! You can now login.";

    } else {

        if ($conn->errno == 1062) {
            $message = "Email already exists.";
        } else {
            $message = "Registration failed. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register - Eco-Share</title>

    <link rel="stylesheet"
          href="css/style.css">

    <style>

        body {
            background: #f5faf7;
        }

        .register-container {
            width: 90%;
            max-width: 450px;
            margin: 50px auto;
        }

        .register-card {
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        .register-card h1 {
            text-align: center;
            color: #16834b;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        .form-group input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #16834b;
        }

        .register-btn {
            width: 100%;
            background: #16834b;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 5px;
        }

        .register-btn:hover {
            background: #116b3c;
        }

        .message {
            background: #e4f7eb;
            color: #176b3c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
            font-weight: bold;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: #16834b;
            font-weight: bold;
            text-decoration: none;
        }

        .optional {
            color: #888;
            font-size: 12px;
            font-weight: normal;
        }

        @media (max-width: 500px) {

            .register-card {
                padding: 25px;
            }

        }

    </style>

</head>

<body>

<div class="register-container">

    <div class="register-card">

        <h1>Join Eco-Share 🌱</h1>

        <p class="subtitle">
            Share more. Buy less. Help your community.
        </p>


        <?php if ($message != ""): ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <form method="POST">


            <div class="form-group">

                <label for="name">
                    Full Name
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your name"
                    required
                >

            </div>


            <div class="form-group">

                <label for="email">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                >

            </div>


            <div class="form-group">

                <label for="mobile">
                    Mobile Number
                    <span class="optional">(Optional)</span>
                </label>

                <input
                    type="tel"
                    id="mobile"
                    name="mobile"
                    placeholder="Enter your mobile number"
                    maxlength="20"
                >

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create a password"
                    required
                >

            </div>


            <div class="form-group">

                <label for="locality">
                    Locality
                </label>

                <input
                    type="text"
                    id="locality"
                    name="locality"
                    placeholder="Example: Anna Nagar"
                    required
                >

            </div>


            <button
                type="submit"
                class="register-btn"
            >
                Create Account
            </button>

        </form>


        <div class="login-link">

            Already have an account?

            <a href="index.php">
                Login
            </a>

        </div>

    </div>

</div>

</body>

</html>

