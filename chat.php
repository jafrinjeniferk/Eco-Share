<?php

session_start();
require "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$transaction_id = isset($_GET["transaction_id"])
    ? intval($_GET["transaction_id"])
    : 0;


/* =========================
   GET TRANSACTION
========================= */

$sql = "SELECT
            transactions.transaction_id,
            transactions.status,
            transactions.borrower_id,
            items.title,
            items.owner_id,
            owner.name AS owner_name,
            borrower.name AS borrower_name

        FROM transactions

        JOIN items
        ON transactions.item_id = items.item_id

        JOIN users owner
        ON items.owner_id = owner.user_id

        JOIN users borrower
        ON transactions.borrower_id = borrower.user_id

        WHERE transactions.transaction_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $transaction_id);
$stmt->execute();

$result = $stmt->get_result();

$transaction = $result->fetch_assoc();


if (!$transaction) {
    die("Transaction not found.");
}


/* =========================
   GET OWNER / BORROWER
========================= */

$owner_id = $transaction["owner_id"];
$borrower_id = $transaction["borrower_id"];


/* =========================
   SECURITY
========================= */

if ($user_id != $owner_id && $user_id != $borrower_id) {
    die("You are not allowed to access this chat.");
}


/* =========================
   FIND OTHER PERSON
========================= */

if ($user_id == $owner_id) {

    $other_id = $borrower_id;
    $other_name = $transaction["borrower_name"];

} else {

    $other_id = $owner_id;
    $other_name = $transaction["owner_name"];

}


/* =========================
   SEND MESSAGE
========================= */

if (isset($_POST["send"])) {

    $text = trim($_POST["message"]);

    if ($text != "") {

        $sql = "INSERT INTO chat_logs
                (transaction_id, sender_id, receiver_id, message, is_read)
                VALUES (?, ?, ?, ?, 0)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "iiis",
            $transaction_id,
            $user_id,
            $other_id,
            $text
        );

        $stmt->execute();
    }

    header(
        "Location: chat.php?transaction_id="
        . $transaction_id
    );

    exit();
}


/* =========================
   GET UNREAD COUNT
========================= */

$sql = "SELECT COUNT(*) AS unread_count

        FROM chat_logs

        WHERE sender_id = ?

        AND receiver_id = ?

        AND is_read = 0";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $other_id,
    $user_id
);

$stmt->execute();

$result = $stmt->get_result();

$unread_data = $result->fetch_assoc();

$unread_count = $unread_data["unread_count"];


/* =========================
   MARK MESSAGES AS READ
========================= */

$sql = "UPDATE chat_logs

        SET is_read = 1

        WHERE sender_id = ?

        AND receiver_id = ?

        AND is_read = 0";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $other_id,
    $user_id
);

$stmt->execute();


/* =========================
   GET ALL MESSAGES
   BETWEEN THESE TWO USERS
========================= */

$sql = "SELECT
            chat_logs.*,
            users.name AS sender_name

        FROM chat_logs

        JOIN users
        ON chat_logs.sender_id = users.user_id

        WHERE
        (
            chat_logs.sender_id = ?
            AND chat_logs.receiver_id = ?
        )

        OR

        (
            chat_logs.sender_id = ?
            AND chat_logs.receiver_id = ?
        )

        ORDER BY chat_logs.sent_at ASC";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "iiii",
    $user_id,
    $other_id,
    $other_id,
    $user_id
);

$stmt->execute();

$messages = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Chat - Eco-Share</title>

    <link rel="stylesheet"
          href="css/style.css">

    <style>

        body {
            background: #f1f8f4;
        }

        .chat-page {
            width: 90%;
            max-width: 750px;
            margin: 40px auto;
        }

        .chat-header {
            background: white;
            padding: 22px 25px;
            border-radius: 16px 16px 0 0;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .chat-header h1 {
            margin: 0;
            color: #16834b;
        }

        .chat-header p {
            margin: 7px 0 0;
            color: #777;
        }

        .unread-badge {
            display: inline-block;
            background: #e53935;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-top: 12px;
        }

        .chat-box {
            background: #eef7f1;
            min-height: 450px;
            max-height: 500px;
            overflow-y: auto;
            padding: 25px;
        }

        .message-row {
            display: flex;
            margin-bottom: 15px;
        }

        .message-row.mine {
            justify-content: flex-end;
        }

        .message-row.theirs {
            justify-content: flex-start;
        }

        .message-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 14px;
            line-height: 1.4;
        }

        .mine .message-bubble {
            background: #16834b;
            color: white;
            border-bottom-right-radius: 4px;
        }

        .theirs .message-bubble {
            background: white;
            color: #333;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .sender {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 4px;
            opacity: 0.75;
        }

        .time {
            font-size: 11px;
            margin-top: 5px;
            opacity: 0.65;
        }

        .no-message {
            text-align: center;
            color: #789184;
            padding-top: 180px;
        }

        .chat-input {
            background: white;
            padding: 18px;
            border-radius: 0 0 16px 16px;
            display: flex;
            gap: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .chat-input input {
            flex: 1;
            border: 1px solid #ddd;
            padding: 12px 15px;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        .chat-input input:focus {
            border-color: #16834b;
        }

        .send-btn {
            background: #16834b;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 9px;
            cursor: pointer;
            font-weight: bold;
        }

        .send-btn:hover {
            background: #10683b;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #16834b;
            font-weight: bold;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {

            .chat-page {
                width: 94%;
                margin: 25px auto;
            }

            .chat-box {
                min-height: 400px;
                padding: 15px;
            }

            .message-bubble {
                max-width: 85%;
            }

            .chat-input {
                padding: 12px;
            }

            .send-btn {
                padding: 12px 15px;
            }

        }

    </style>

</head>

<body>

<div class="chat-page">

    <!-- HEADER -->

    <div class="chat-header">

        <h1>
            💬 Chat
        </h1>

        <p>

            Conversation with

            <strong>
                <?php
                echo htmlspecialchars($other_name);
                ?>
            </strong>

        </p>

        <p>

            About:

            <strong>
                <?php
                echo htmlspecialchars(
                    $transaction["title"]
                );
                ?>
            </strong>

        </p>


        <?php if ($unread_count > 0): ?>

            <div class="unread-badge">

                🔴
                <?php echo $unread_count; ?>

                new message<?php
                echo $unread_count > 1 ? "s" : "";
                ?>

            </div>

        <?php endif; ?>

    </div>


    <!-- CHAT -->

    <div class="chat-box" id="chatBox">

        <?php if ($messages->num_rows == 0): ?>

            <div class="no-message">

                💬 No messages yet.<br>

                Start the conversation!

            </div>

        <?php else: ?>


            <?php while ($row = $messages->fetch_assoc()): ?>

                <?php

                $mine =
                    ($row["sender_id"] == $user_id);

                ?>

                <div class="message-row
                    <?php
                    echo $mine
                        ? "mine"
                        : "theirs";
                    ?>">

                    <div class="message-bubble">

                        <div class="sender">

                            <?php

                            echo $mine
                                ? "You"
                                : htmlspecialchars(
                                    $row["sender_name"]
                                );

                            ?>

                        </div>

                        <div>

                            <?php

                            echo nl2br(
                                htmlspecialchars(
                                    $row["message"]
                                )
                            );

                            ?>

                        </div>

                        <div class="time">

                            <?php

                            echo date(
                                "d M Y, h:i A",
                                strtotime(
                                    $row["sent_at"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>


        <?php endif; ?>

    </div>


    <!-- SEND -->

    <form method="POST"
          class="chat-input">

        <input
            type="text"
            name="message"
            placeholder="Type your message..."
            required
            autocomplete="off"
        >

        <button
            type="submit"
            name="send"
            class="send-btn"
        >
            Send
        </button>

    </form>


    <a
        href="borrowings.php"
        class="back-link"
    >
        ← Back to My Borrowings
    </a>

</div>


<script>

    const chatBox =
        document.getElementById("chatBox");

    chatBox.scrollTop =
        chatBox.scrollHeight;

</script>

</body>

</html>