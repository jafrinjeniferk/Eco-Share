<?php

session_start();
require "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$message = "";
$error = "";


/* =========================
   MARK PAYMENT AS PAID
========================= */

if (isset($_POST["pay"])) {

    $transaction_id = intval($_POST["transaction_id"]);

    $sql = "UPDATE transactions
            SET payment_status = 'paid'
            WHERE transaction_id = ?
            AND borrower_id = ?
            AND status = 'approved'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $transaction_id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $message = "Payment marked as paid successfully.";
    } else {
        $error = "Payment could not be updated.";
    }
}


/* =========================
   RETURN ITEM
========================= */

if (isset($_POST["return_item"])) {

    $transaction_id = intval($_POST["transaction_id"]);

    /* Check transaction belongs to borrower */

    $sql = "SELECT item_id
            FROM transactions
            WHERE transaction_id = ?
            AND borrower_id = ?
            AND status = 'approved'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $transaction_id, $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $transaction = $result->fetch_assoc();


    if ($transaction) {

        $item_id = $transaction["item_id"];


        /* Mark transaction returned */

        $sql = "UPDATE transactions
                SET status = 'returned',
                    return_date = NOW()
                WHERE transaction_id = ?
                AND borrower_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $transaction_id, $user_id);
        $stmt->execute();


        /* Make item available */

        $sql = "UPDATE items
                SET status = 'available'
                WHERE item_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $item_id);
        $stmt->execute();


        $message = "Item returned successfully.";

    } else {

        $error = "Unable to return this item.";

    }
}


/* =========================
   GET USER BORROWINGS
========================= */

$sql = "SELECT
            transactions.transaction_id,
            transactions.status,
            transactions.request_date,
            transactions.borrow_date,
            transactions.due_date,
            transactions.return_date,
            transactions.total_amount,
            transactions.payment_status,

            items.item_id,
            items.title,
            items.description,
            items.category,
            items.locality,
            items.rental_price,

            users.user_id AS owner_id,
            users.name AS owner_name,
            users.email AS owner_email,
            users.mobile AS owner_mobile

        FROM transactions

        JOIN items
        ON transactions.item_id = items.item_id

        JOIN users
        ON items.owner_id = users.user_id

        WHERE transactions.borrower_id = ?

        ORDER BY transactions.request_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Borrowings - Eco-Share</title>

    <link rel="stylesheet"
          href="css/style.css">


    <style>

        body {
            background: #f1f8f4;
        }


        .page-container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }


        .page-header {
            text-align: center;
            margin-bottom: 30px;
        }


        .page-header h1 {
            color: #16834b;
            margin-bottom: 8px;
        }


        .page-header p {
            color: #666;
        }


        /* MESSAGE */

        .message {
            background: #dff5e8;
            color: #146c3e;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }


        .error {
            background: #ffe3e3;
            color: #b42323;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }


        /* CARDS */

        .borrowings-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(300px, 1fr));

            gap: 22px;
        }


        .borrowing-card {
            background: white;
            padding: 22px;
            border-radius: 16px;

            box-shadow:
                0 5px 18px rgba(0, 0, 0, 0.07);
        }


        .borrowing-card h2 {
            color: #16834b;
            margin-top: 0;
        }


        .borrowing-card p {
            color: #555;
            line-height: 1.5;
            margin: 7px 0;
        }


        /* STATUS */

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 12px;
        }


        .status-pending {
            background: #fff1c7;
            color: #8a6500;
        }


        .status-approved {
            background: #dff5e8;
            color: #14733f;
        }


        .status-returned {
            background: #e3efff;
            color: #245a9c;
        }


        .status-rejected {
            background: #ffe3e3;
            color: #a32626;
        }


        /* PRICE */

        .price-box {
            background: #f5faf7;
            padding: 13px;
            border-radius: 10px;
            margin: 15px 0;
        }


        .price-box strong {
            color: #16834b;
        }


        /* OWNER */

        .owner-box {
            background: #f8f8f8;
            padding: 14px;
            border-radius: 10px;
            margin-top: 15px;
        }


        .owner-box h3 {
            margin-top: 0;
            color: #333;
            font-size: 16px;
        }


        /* PAYMENT */

        .payment-box {
            background: #fff8df;
            padding: 14px;
            border-radius: 10px;
            margin-top: 15px;
        }


        .payment-paid {
            color: #16834b;
            font-weight: bold;
        }


        .payment-pending {
            color: #b27b00;
            font-weight: bold;
        }


        /* BUTTONS */

        .actions {
            margin-top: 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }


        .btn {
            border: none;
            padding: 11px 17px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
        }


        .pay-btn {
            background: #16834b;
            color: white;
        }


        .pay-btn:hover {
            background: #10683b;
        }


        .return-btn {
            background: #e67e22;
            color: white;
        }


        .return-btn:hover {
            background: #c96512;
        }


        .chat-btn {
            background: #16834b;
            color: white;
        }


        .chat-btn:hover {
            background: #10683b;
            color: white;
        }


        .rate-btn {
            background: #f5b700;
            color: white;
        }


        .rate-btn:hover {
            background: #d99f00;
            color: white;
        }


        .back-btn {
            display: inline-block;
            margin-top: 30px;
            color: #16834b;
            text-decoration: none;
            font-weight: bold;
        }


        .back-btn:hover {
            text-decoration: underline;
        }


        /* MOBILE */

        @media (max-width: 600px) {

            .page-container {
                width: 94%;
                margin: 25px auto;
            }


            .actions {
                flex-direction: column;
            }


            .actions .btn {
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }

        }

    </style>

</head>


<body>


<div class="page-container">


    <div class="page-header">

        <h1>📦 My Borrowings</h1>

        <p>
            View your borrow requests and borrowed items
        </p>

    </div>


    <?php if ($message != ""): ?>

        <div class="message">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <?php if ($error != ""): ?>

        <div class="error">

            <?php echo htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>


    <div class="borrowings-grid">


        <?php if ($result->num_rows == 0): ?>


            <div class="borrowing-card">

                <h2>No Borrowings Yet</h2>

                <p>
                    You haven't requested any items yet.
                </p>

                <a
                    href="items.php"
                    class="btn pay-btn"
                >
                    🔍 Browse Items
                </a>

            </div>


        <?php else: ?>


            <?php while ($row = $result->fetch_assoc()): ?>


                <div class="borrowing-card">


                    <!-- STATUS -->

                    <?php

                    $status_class =
                        "status-" . $row["status"];

                    ?>


                    <span class="status <?php echo $status_class; ?>">

                        <?php
                        echo ucfirst($row["status"]);
                        ?>

                    </span>


                    <!-- ITEM -->

                    <h2>

                        <?php
                        echo htmlspecialchars(
                            $row["title"]
                        );
                        ?>

                    </h2>


                    <p>

                        <?php
                        echo htmlspecialchars(
                            $row["description"]
                        );
                        ?>

                    </p>


                    <p>

                        <strong>Category:</strong>

                        <?php
                        echo htmlspecialchars(
                            $row["category"]
                        );
                        ?>

                    </p>


                    <p>

                        <strong>Location:</strong>

                        <?php
                        echo htmlspecialchars(
                            $row["locality"]
                        );
                        ?>

                    </p>


                    <!-- RENTAL -->

                    <div class="price-box">

                        <strong>💰 Rental Price</strong>

                        <p>

                            ₹<?php
                            echo number_format(
                                $row["rental_price"],
                                2
                            );
                            ?>

                            / day

                        </p>


                        <?php if ($row["total_amount"] > 0): ?>

                            <p>

                                <strong>
                                    Total Amount:
                                </strong>

                                ₹<?php
                                echo number_format(
                                    $row["total_amount"],
                                    2
                                );
                                ?>

                            </p>

                        <?php endif; ?>


                    </div>


                    <!-- OWNER -->

                    <div class="owner-box">

                        <h3>👤 Owner Details</h3>


                        <p>

                            <strong>Name:</strong>

                            <?php
                            echo htmlspecialchars(
                                $row["owner_name"]
                            );
                            ?>

                        </p>


                        <p>

                            <strong>Email:</strong>

                            <?php
                            echo htmlspecialchars(
                                $row["owner_email"]
                            );
                            ?>

                        </p>


                        <?php if (!empty($row["owner_mobile"])): ?>

                            <p>

                                <strong>📱 Mobile:</strong>

                                <?php
                                echo htmlspecialchars(
                                    $row["owner_mobile"]
                                );
                                ?>

                            </p>

                        <?php endif; ?>


                    </div>


                    <!-- DATES -->

                    <p>

                        <strong>Requested:</strong>

                        <?php
                        echo date(
                            "d M Y, h:i A",
                            strtotime($row["request_date"])
                        );
                        ?>

                    </p>


                    <?php if ($row["borrow_date"]): ?>

                        <p>

                            <strong>Borrowed:</strong>

                            <?php
                            echo date(
                                "d M Y, h:i A",
                                strtotime($row["borrow_date"])
                            );
                            ?>

                        </p>

                    <?php endif; ?>


                    <?php if ($row["due_date"]): ?>

                        <p>

                            <strong>Due Date:</strong>

                            <?php
                            echo date(
                                "d M Y, h:i A",
                                strtotime($row["due_date"])
                            );
                            ?>

                        </p>

                    <?php endif; ?>


                    <?php if ($row["return_date"]): ?>

                        <p>

                            <strong>Returned:</strong>

                            <?php
                            echo date(
                                "d M Y, h:i A",
                                strtotime($row["return_date"])
                            );
                            ?>

                        </p>

                    <?php endif; ?>


                    <!-- APPROVED -->

                    <?php if ($row["status"] == "approved"): ?>


                        <div class="payment-box">

                            <strong>💳 Payment</strong>


                            <?php if (
                                $row["payment_status"] == "paid"
                            ): ?>

                                <p class="payment-paid">

                                    ✅ Payment Completed

                                </p>

                            <?php else: ?>

                                <p class="payment-pending">

                                    ⏳ Payment Pending

                                </p>


                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="transaction_id"
                                        value="<?php
                                        echo $row["transaction_id"];
                                        ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="pay"
                                        class="btn pay-btn"
                                    >
                                        💳 Mark as Paid
                                    </button>

                                </form>

                            <?php endif; ?>


                        </div>


                    <?php endif; ?>


                    <!-- ACTIONS -->

                    <div class="actions">


                        <?php if (
                            $row["status"] == "approved"
                        ): ?>


                            <a
                                href="chat.php?transaction_id=<?php
                                echo $row["transaction_id"];
                                ?>"
                                class="btn chat-btn"
                            >
                                💬 Chat
                            </a>


                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="transaction_id"
                                    value="<?php
                                    echo $row["transaction_id"];
                                    ?>"
                                >

                                <button
                                    type="submit"
                                    name="return_item"
                                    class="btn return-btn"
                                >
                                    🔄 Return Item
                                </button>

                            </form>


                        <?php endif; ?>


                        <?php if (
                            $row["status"] == "returned"
                        ): ?>


                            <a
                                href="chat.php?transaction_id=<?php
                                echo $row["transaction_id"];
                                ?>"
                                class="btn chat-btn"
                            >
                                💬 Chat
                            </a>


                            <a
                                href="rate.php?transaction_id=<?php
                                echo $row["transaction_id"];
                                ?>"
                                class="btn rate-btn"
                            >
                                ⭐ Rate User
                            </a>


                        <?php endif; ?>


                    </div>


                </div>


            <?php endwhile; ?>


        <?php endif; ?>


    </div>


    <a
        href="dashboard.php"
        class="back-btn"
    >
        ← Back to Dashboard
    </a>


</div>


</body>

</html>