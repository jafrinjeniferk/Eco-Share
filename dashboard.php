<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

include "db.php";

$user_id = $_SESSION["user_id"];

/* Get user's trust score */

$sql = "SELECT trust_score FROM users WHERE user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$trust_score = $user["trust_score"];

?>

<!DOCTYPE html>
<html>

<head>

    <title>Eco-Share - Dashboard</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background: #f1f8f4;
        }

        .dashboard {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);
            margin-bottom: 30px;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #16834b;
        }

        .logout {
            background: #ffe9e9;
            color: #c62828;
            padding: 9px 16px;
            border-radius: 8px;
        }

        .logout:hover {
            background: #ffdada;
            text-decoration: none;
        }

        .welcome {
            background: linear-gradient(135deg, #16834b, #21a65f);
            color: white;
            padding: 35px;
            border-radius: 20px;
            margin-bottom: 20px;
        }

        .welcome h1 {
            color: white;
            margin-bottom: 10px;
        }

        .welcome p {
            opacity: 0.9;
        }

        /* TRUST SCORE */

        .trust-card {
            background: white;
            padding: 20px 25px;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);
            margin-bottom: 30px;

            display: flex;
            align-items: center;
            gap: 18px;
        }

        .trust-icon {
            width: 55px;
            height: 55px;
            background: #fff4c2;
            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 28px;
        }

        .trust-info h3 {
            margin: 0 0 5px;
        }

        .trust-info p {
            margin: 0;
            color: #718078;
        }

        .trust-score {
            margin-left: auto;
            font-size: 25px;
            font-weight: bold;
            color: #16834b;
        }

        .section-title {
            margin-bottom: 18px;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .action-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);

            display: flex;
            flex-direction: column;

            min-height: 270px;

            transition: 0.2s;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.10);
        }

        .action-icon {
            font-size: 32px;
            margin-bottom: 15px;
        }

        .action-card h3 {
            margin-bottom: 8px;
        }

        .action-card p {
            color: #718078;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .action-card a {
            display: block;
            background: #16834b;
            color: white;
            padding: 11px 16px;
            border-radius: 8px;
            text-align: center;

            margin-top: auto;
        }

        .action-card a:hover {
            background: #10683b;
            text-decoration: none;
        }

        .footer-message {
            text-align: center;
            margin-top: 40px;
            color: #789184;
        }

        @media (max-width: 800px) {

            .action-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 550px) {

            .dashboard {
                width: 94%;
                margin: 25px auto;
            }

            .topbar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .welcome {
                padding: 25px;
            }

            .trust-card {
                padding: 18px;
            }

            .trust-score {
                font-size: 22px;
            }

            .action-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="dashboard">


    <!-- TOP BAR -->

    <div class="topbar">

        <div class="logo">
            🌱 Eco-Share
        </div>

        <a href="logout.php" class="logout">
            Logout
        </a>

    </div>


    <!-- WELCOME -->

    <div class="welcome">

        <h1>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["name"]); ?> 👋
        </h1>

        <p>
            Share more. Buy less. Help your community.
        </p>

    </div>


    <!-- TRUST SCORE -->

    <div class="trust-card">

        <div class="trust-icon">
            ⭐
        </div>

        <div class="trust-info">

            <h3>
                Your Trust Score
            </h3>

            <p>
                Based on ratings from your community interactions.
            </p>

        </div>

        <div class="trust-score">

            <?php echo number_format($trust_score, 1); ?> / 5.0

        </div>

    </div>


    <!-- ACTIONS -->

    <h2 class="section-title">
        What would you like to do?
    </h2>


    <div class="action-grid">


        <!-- Browse Items -->

        <div class="action-card">

            <div class="action-icon">
                🔍
            </div>

            <h3>
                Browse Items
            </h3>

            <p>
                Find tools and appliances available to borrow from your community.
            </p>

            <a href="items.php">
                Browse Items →
            </a>

        </div>


        <!-- Add Item -->

        <div class="action-card">

            <div class="action-icon">
                ➕
            </div>

            <h3>
                Add an Item
            </h3>

            <p>
                Share your tools and appliances with people around you.
            </p>

            <a href="add-item.php">
                Add Item →
            </a>

        </div>


        <!-- My Items -->

        <div class="action-card">

            <div class="action-icon">
                🧰
            </div>

            <h3>
                My Items
            </h3>

            <p>
                View the items you have shared and check their current status.
            </p>

            <a href="my-items.php">
                My Items →
            </a>

        </div>


        <!-- Borrow Requests -->

        <div class="action-card">

            <div class="action-icon">
                📩
            </div>

            <h3>
                Borrow Requests
            </h3>

            <p>
                Review requests from people who want to borrow your items.
            </p>

            <a href="requests.php">
                View Requests →
            </a>

        </div>


        <!-- My Borrowings -->

        <div class="action-card">

            <div class="action-icon">
                📦
            </div>

            <h3>
                My Borrowings
            </h3>

            <p>
                See the items you are currently borrowing and return them when done.
            </p>

            <a href="borrowings.php">
                My Borrowings →
            </a>

        </div>


        <!-- Community -->

        <div class="action-card">

            <div class="action-icon">
                🌍
            </div>

            <h3>
                Help the Community
            </h3>

            <p>
                Sharing instead of buying helps save money and reduce waste.
            </p>

        </div>


    </div>


    <div class="footer-message">

        🌱 Small sharing. Big impact.

    </div>


</div>

</body>

</html>