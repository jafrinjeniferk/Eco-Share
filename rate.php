<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$message = "";
$error = "";

$transaction_id = isset($_GET["transaction_id"])
    ? intval($_GET["transaction_id"])
    : 0;


/* ---------------- CHECK TRANSACTION ---------------- */

if ($transaction_id <= 0) {

    $error = "Invalid transaction.";

} else {

    $sql = "SELECT
                transactions.transaction_id,
                transactions.status,
                transactions.borrower_id,
                items.title,
                items.owner_id,
                users.name AS owner_name
            FROM transactions

            JOIN items
            ON transactions.item_id = items.item_id

            JOIN users
            ON items.owner_id = users.user_id

            WHERE transactions.transaction_id = ?";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $error = "Database error: " . $conn->error;
    } else {

        $stmt->bind_param("i", $transaction_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $transaction = $result->fetch_assoc();

        if (!$transaction) {

            $error = "Transaction not found.";

        } elseif (
            $transaction["borrower_id"] != $user_id &&
            $transaction["owner_id"] != $user_id
        ) {

            $error = "You are not allowed to rate users in this transaction.";

        } elseif ($transaction["status"] != "returned") {

            $error = "You can rate only after the item has been returned.";

        }
    }
}


/* ---------------- SUBMIT RATING ---------------- */

if (
    isset($_POST["submit_rating"]) &&
    $error == ""
) {

    $rating = intval($_POST["rating"]);
    $review = trim($_POST["review"]);

    if ($rating < 1 || $rating > 5) {

        $error = "Please select a rating between 1 and 5.";

    } else {

        /*
         * If borrower is rating:
         * borrower → owner
         *
         * If owner is rating:
         * owner → borrower
         */

        if ($user_id == $transaction["borrower_id"]) {

            $rated_user_id = $transaction["owner_id"];

        } else {

            $rated_user_id = $transaction["borrower_id"];

        }


        /* Check if already rated */

        $check_sql = "SELECT rating_id
                      FROM ratings
                      WHERE transaction_id = ?
                      AND rater_id = ?";

        $stmt = $conn->prepare($check_sql);

        if (!$stmt) {

            $error = "Database error: " . $conn->error;

        } else {

            $stmt->bind_param(
                "ii",
                $transaction_id,
                $user_id
            );

            $stmt->execute();

            $check_result = $stmt->get_result();

            if ($check_result->num_rows > 0) {

                $error = "You have already rated this transaction.";

            } else {

                /* Insert rating */

                $insert_sql = "INSERT INTO ratings
                               (transaction_id, rater_id, rated_user_id, rating, review)
                               VALUES (?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($insert_sql);

                if (!$stmt) {

                    $error = "Could not prepare rating: " . $conn->error;

                } else {

                    $stmt->bind_param(
                        "iiiis",
                        $transaction_id,
                        $user_id,
                        $rated_user_id,
                        $rating,
                        $review
                    );

                    if ($stmt->execute()) {

                        /*
                         * Update trust score
                         */

                        $update_sql = "UPDATE users
                                       SET trust_score = (
                                           SELECT ROUND(AVG(rating), 1)
                                           FROM ratings
                                           WHERE rated_user_id = ?
                                       )
                                       WHERE user_id = ?";

                        $stmt = $conn->prepare($update_sql);

                        if ($stmt) {

                            $stmt->bind_param(
                                "ii",
                                $rated_user_id,
                                $rated_user_id
                            );

                            $stmt->execute();
                        }

                        $message = "Rating submitted successfully! ⭐";

                    } else {

                        $error = "Rating submission failed: " . $stmt->error;
                    }
                }
            }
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

    <title>Rate User - Eco-Share</title>

    <link rel="stylesheet"
          href="css/style.css">

    <style>

        body {
            background: #f1f8f4;
        }

        .rate-page {
            width: 90%;
            max-width: 600px;
            margin: 60px auto;
        }

        .rate-card {
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
        }

        .rate-card h1 {
            color: #16834b;
            margin-bottom: 10px;
        }

        .rate-card p {
            color: #666;
            line-height: 1.5;
        }

        .item-name {
            background: #f1faf4;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .item-name strong {
            color: #16834b;
        }

        .rating-title {
            font-weight: bold;
            margin-bottom: 10px;
        }

        .stars {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 5px;
            margin-bottom: 25px;
        }

        .stars input {
            display: none;
        }

        .stars label {
            font-size: 35px;
            color: #ccc;
            cursor: pointer;
        }

        .stars label:hover,
        .stars label:hover ~ label,
        .stars input:checked ~ label {
            color: #f5b700;
        }

        .review-label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        textarea {
            width: 100%;
            min-height: 110px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            resize: vertical;
            box-sizing: border-box;
            font-family: inherit;
            margin-bottom: 20px;
        }

        .submit-btn {
            width: 100%;
            background: #16834b;
            color: white;
            border: none;
            padding: 13px;
            border-radius: 9px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #10683b;
        }

        .message {
            background: #e4f7eb;
            color: #176b3c;
            padding: 14px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .error {
            background: #fde2e2;
            color: #a12626;
            padding: 14px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #16834b;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

    </style>

</head>


<body>


<div class="rate-page">

    <div class="rate-card">

        <h1>
            ⭐ Rate User
        </h1>

        <?php if ($message != ""): ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

            <a href="borrowings.php"
               class="back-link">

                ← Back to My Borrowings

            </a>

        <?php elseif ($error != ""): ?>

            <div class="error">

                <?php echo htmlspecialchars($error); ?>

            </div>

            <a href="borrowings.php"
               class="back-link">

                ← Back to My Borrowings

            </a>

        <?php else: ?>


            <p>
                Share your experience with
                <strong>
                    <?php echo htmlspecialchars($transaction["owner_name"]); ?>
                </strong>.
            </p>


            <div class="item-name">

                <strong>Item:</strong>

                <?php echo htmlspecialchars($transaction["title"]); ?>

            </div>


            <form method="POST">


                <div class="rating-title">
                    How would you rate this user?
                </div>


                <div class="stars">

                    <input
                        type="radio"
                        name="rating"
                        value="5"
                        id="star5"
                    >

                    <label for="star5">
                        ★
                    </label>


                    <input
                        type="radio"
                        name="rating"
                        value="4"
                        id="star4"
                    >

                    <label for="star4">
                        ★
                    </label>


                    <input
                        type="radio"
                        name="rating"
                        value="3"
                        id="star3"
                    >

                    <label for="star3">
                        ★
                    </label>


                    <input
                        type="radio"
                        name="rating"
                        value="2"
                        id="star2"
                    >

                    <label for="star2">
                        ★
                    </label>


                    <input
                        type="radio"
                        name="rating"
                        value="1"
                        id="star1"
                    >

                    <label for="star1">
                        ★
                    </label>

                </div>


                <label class="review-label">
                    Review (Optional)
                </label>


                <textarea
                    name="review"
                    placeholder="Share your experience..."
                ></textarea>


                <button
                    type="submit"
                    name="submit_rating"
                    class="submit-btn"
                >
                    Submit Rating ⭐
                </button>


            </form>


            <a href="borrowings.php"
               class="back-link">

                ← Back to My Borrowings

            </a>

        <?php endif; ?>

    </div>

</div>


</body>

</html>