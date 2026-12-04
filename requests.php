<?php

session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$message = "";
$message_type = "";

$owner_id = $_SESSION["user_id"];


/* =========================
   APPROVE REQUEST
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["approve"])) {

    $transaction_id = intval($_POST["transaction_id"]);

    $sql = "SELECT
                transactions.*,
                items.owner_id,
                items.item_id,
                items.rental_price
            FROM transactions
            JOIN items
            ON transactions.item_id = items.item_id
            WHERE transactions.transaction_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $transaction_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $transaction = $result->fetch_assoc();

        if ($transaction["owner_id"] != $owner_id) {

            $message = "You are not allowed to approve this request.";
            $message_type = "error";

        } elseif ($transaction["status"] != "pending") {

            $message = "This request has already been processed.";
            $message_type = "error";

        } else {

            $rental_price = $transaction["rental_price"];

            $total_amount = $rental_price * 7;

            $sql = "UPDATE transactions
                    SET status = 'approved',
                        borrow_date = NOW(),
                        due_date = DATE_ADD(NOW(), INTERVAL 7 DAY),
                        total_amount = ?,
                        payment_status = 'pending'
                    WHERE transaction_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("di", $total_amount, $transaction_id);
            $stmt->execute();


            $sql = "UPDATE items
                    SET status = 'borrowed'
                    WHERE item_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $transaction["item_id"]);
            $stmt->execute();


            $message =
                "Request approved! Total rental amount is ₹"
                . number_format($total_amount, 2)
                . " for 7 days.";

            $message_type = "success";
        }

    } else {

        $message = "Request not found.";
        $message_type = "error";
    }
}


/* =========================
   REJECT REQUEST
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["reject"])) {

    $transaction_id = intval($_POST["transaction_id"]);


    $sql = "SELECT
                transactions.*,
                items.owner_id,
                items.item_id
            FROM transactions
            JOIN items
            ON transactions.item_id = items.item_id
            WHERE transactions.transaction_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $transaction_id);
    $stmt->execute();

    $result = $stmt->get_result();


    if ($result->num_rows == 1) {

        $transaction = $result->fetch_assoc();


        if ($transaction["owner_id"] != $owner_id) {

            $message = "You are not allowed to reject this request.";
            $message_type = "error";

        } elseif ($transaction["status"] != "pending") {

            $message = "This request has already been processed.";
            $message_type = "error";

        } else {

            $sql = "UPDATE transactions
                    SET status = 'rejected'
                    WHERE transaction_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $transaction_id);
            $stmt->execute();


            $sql = "UPDATE items
                    SET status = 'available'
                    WHERE item_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $transaction["item_id"]);
            $stmt->execute();


            $message = "Borrow request rejected.";
            $message_type = "success";
        }

    } else {

        $message = "Request not found.";
        $message_type = "error";
    }
}


/* =========================
   GET PENDING REQUESTS
========================= */

$sql = "SELECT
            transactions.transaction_id,
            transactions.request_date,
            transactions.status,

            items.title,
            items.description,
            items.category,
            items.rental_price,

            users.user_id AS borrower_id,
            users.name AS borrower_name,
            users.email AS borrower_email,
            users.locality AS borrower_locality,
            users.mobile AS borrower_mobile

        FROM transactions

        JOIN items
        ON transactions.item_id = items.item_id

        JOIN users
        ON transactions.borrower_id = users.user_id

        WHERE items.owner_id = ?

        AND transactions.status = 'pending'

        ORDER BY transactions.transaction_id DESC";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $owner_id);

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>

<html>

<head>

    <title>Eco-Share - Borrow Requests</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background: #f1f8f4;
        }


        .requests-page {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
        }


        .topbar {
            background: white;
            padding: 18px 25px;
            border-radius: 16px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            box-shadow: 0 5px 20px rgba(0,0,0,0.07);

            margin-bottom: 25px;
        }


        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #16834b;
        }


        .dashboard-button {
            background: #e8f6ed;
            color: #16834b;

            padding: 9px 16px;
            border-radius: 8px;

            text-decoration: none;
        }


        .page-header {
            background: linear-gradient(
                135deg,
                #16834b,
                #21a65f
            );

            color: white;

            padding: 30px;

            border-radius: 18px;

            margin-bottom: 25px;
        }


        .page-header h1 {
            color: white;
            margin-bottom: 8px;
        }


        .page-header p {
            opacity: 0.9;
        }


        .message {
            padding: 14px;
            border-radius: 10px;

            margin-bottom: 20px;

            text-align: center;

            font-weight: bold;
        }


        .success {
            background: #e2f6e9;
            color: #126b3d;
        }


        .error {
            background: #ffe8e8;
            color: #b42318;
        }


        .requests-grid {
            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 22px;
        }


        .request-card {
            background: white;

            padding: 25px;

            border-radius: 17px;

            box-shadow:
                0 5px 20px rgba(0,0,0,0.07);
        }


        .item-icon {
            width: 55px;
            height: 55px;

            background: #e8f6ed;

            border-radius: 14px;

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 28px;

            margin-bottom: 15px;
        }


        .request-card h2 {
            margin-bottom: 10px;
        }


        .description {
            color: #718078;

            line-height: 1.5;

            margin-bottom: 18px;
        }


        .info {
            font-size: 14px;

            color: #526159;

            margin-bottom: 8px;
        }


        .info strong {
            color: #24352b;
        }


        .borrower-box {
            background: #f4f9f5;

            padding: 15px;

            border-radius: 10px;

            margin-top: 18px;
        }


        .borrower-box h3 {
            color: #16834b;

            margin-bottom: 10px;
        }


        .price-box {
            background: #fff7df;

            color: #946800;

            padding: 12px;

            border-radius: 9px;

            font-weight: bold;

            margin-top: 15px;
        }


        .pending-badge {
            display: inline-block;

            background: #fff4d6;

            color: #9a6700;

            padding: 7px 13px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: bold;

            margin-top: 15px;
        }


        /* BUTTONS */

        .buttons {
            display: grid;

            grid-template-columns:
                1fr 1fr;

            gap: 10px;

            margin-top: 20px;
        }


        .approve-button,
        .reject-button,
        .chat-button {

            border: none;

            padding: 11px 15px;

            border-radius: 8px;

            text-decoration: none;

            font-weight: bold;

            cursor: pointer;

            text-align: center;

            display: block;

            box-sizing: border-box;
        }


        .approve-button {
            background: #16834b;
            color: white;
        }


        .approve-button:hover {
            background: #10683b;
        }


        .reject-button {
            background: #c93636;
            color: white;
        }


        .reject-button:hover {
            background: #a92727;
        }


        .chat-button {
            background: #eef5ff;
            color: #2464a8;

            grid-column: 1 / -1;
        }


        .chat-button:hover {
            background: #dcecff;
        }


        .empty-box {
            background: white;

            padding: 60px 25px;

            border-radius: 17px;

            text-align: center;

            box-shadow:
                0 5px 20px rgba(0,0,0,0.07);
        }


        .empty-icon {
            font-size: 55px;

            margin-bottom: 15px;
        }


        .empty-box p {
            color: #718078;

            margin-top: 8px;
        }


        @media (max-width: 750px) {

            .requests-page {
                width: 94%;
            }


            .topbar {
                flex-direction: column;

                gap: 15px;
            }


            .requests-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<div class="requests-page">


    <!-- TOP BAR -->

    <div class="topbar">

        <div class="logo">
            🌱 Eco-Share
        </div>

        <a
            href="dashboard.php"
            class="dashboard-button"
        >
            ← Dashboard
        </a>

    </div>


    <!-- HEADER -->

    <div class="page-header">

        <h1>
            Borrow Requests 📩
        </h1>

        <p>
            Review requests from people who want to borrow your items.
        </p>

    </div>


    <!-- MESSAGE -->

    <?php if ($message != "") { ?>

        <div class="message <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php } ?>


    <?php if ($result->num_rows > 0) { ?>


        <div class="requests-grid">


        <?php while ($request = $result->fetch_assoc()) { ?>


            <div class="request-card">


                <div class="item-icon">
                    🧰
                </div>


                <h2>

                    <?php
                    echo htmlspecialchars(
                        $request["title"]
                    );
                    ?>

                </h2>


                <p class="description">

                    <?php
                    echo htmlspecialchars(
                        $request["description"]
                    );
                    ?>

                </p>


                <p class="info">

                    📂 <strong>Category:</strong>

                    <?php
                    echo htmlspecialchars(
                        $request["category"]
                    );
                    ?>

                </p>


                <p class="info">

                    💰 <strong>Rental:</strong>

                    ₹<?php
                    echo number_format(
                        $request["rental_price"],
                        2
                    );
                    ?>/day

                </p>


                <!-- BORROWER -->

                <div class="borrower-box">

                    <h3>
                        👤 Borrower Details
                    </h3>


                    <p class="info">

                        <strong>Name:</strong>

                        <?php
                        echo htmlspecialchars(
                            $request["borrower_name"]
                        );
                        ?>

                    </p>


                    <p class="info">

                        <strong>Email:</strong>

                        <?php
                        echo htmlspecialchars(
                            $request["borrower_email"]
                        );
                        ?>

                    </p>


                    <p class="info">

                        <strong>Locality:</strong>

                        <?php
                        echo htmlspecialchars(
                            $request["borrower_locality"]
                        );
                        ?>

                    </p>


                    <?php if (!empty($request["borrower_mobile"])) { ?>

                        <p class="info">

                            📱 <strong>Mobile:</strong>

                            <?php
                            echo htmlspecialchars(
                                $request["borrower_mobile"]
                            );
                            ?>

                        </p>

                    <?php } ?>


                </div>


                <!-- TOTAL -->

                <div class="price-box">

                    💰 Estimated Total:

                    ₹<?php
                    echo number_format(
                        $request["rental_price"] * 7,
                        2
                    );
                    ?>

                    <br>

                    <small>
                        7-day borrowing period
                    </small>

                </div>


                <span class="pending-badge">

                    ⏳ Pending Approval

                </span>


                <!-- BUTTONS -->

                <div class="buttons">


                    <!-- APPROVE -->

                    <form method="POST">

                        <input
                            type="hidden"
                            name="transaction_id"
                            value="<?php
                            echo $request["transaction_id"];
                            ?>"
                        >

                        <button
                            type="submit"
                            name="approve"
                            class="approve-button"
                            style="width:100%;"
                        >
                            ✓ Approve
                        </button>

                    </form>


                    <!-- REJECT -->

                    <form method="POST">

                        <input
                            type="hidden"
                            name="transaction_id"
                            value="<?php
                            echo $request["transaction_id"];
                            ?>"
                        >

                        <button
                            type="submit"
                            name="reject"
                            class="reject-button"
                            style="width:100%;"
                        >
                            ✕ Reject
                        </button>

                    </form>


                    <!-- CHAT -->

                    <a
                        href="chat.php?transaction_id=<?php
                        echo $request["transaction_id"];
                        ?>"
                        class="chat-button"
                    >
                        💬 Chat with
                        <?php
                        echo htmlspecialchars(
                            $request["borrower_name"]
                        );
                        ?>
                    </a>


                </div>


            </div>


        <?php } ?>


        </div>


    <?php } else { ?>


        <div class="empty-box">

            <div class="empty-icon">
                📭
            </div>

            <h2>
                No Pending Requests
            </h2>

            <p>
                You don't have any borrow requests right now.
            </p>

        </div>


    <?php } ?>


</div>


</body>

</html>