<?php

session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = $_POST["title"];
    $description = $_POST["description"];
    $category = $_POST["category"];
    $locality = $_POST["locality"];
    $rental_price = $_POST["rental_price"];

    $sql = "INSERT INTO items
            (owner_id, title, description, category, locality, rental_price)
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "issssd",
        $_SESSION["user_id"],
        $title,
        $description,
        $category,
        $locality,
        $rental_price
    );

    if ($stmt->execute()) {

        $message = "Your item has been added successfully!";
        $message_type = "success";

    } else {

        $message = "Failed to add item. Please try again.";
        $message_type = "error";

    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Eco-Share - Add Item</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background: linear-gradient(135deg, #e8f8ee, #f8fff9);
        }

        .add-page {
            min-height: 100vh;
            padding: 30px 20px;
        }

        .topbar {
            width: 90%;
            max-width: 1100px;
            margin: 0 auto 25px;
            background: white;
            padding: 18px 25px;
            border-radius: 16px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #16834b;
        }

        .back-button {
            background: #e8f6ed;
            color: #16834b;
            padding: 9px 16px;
            border-radius: 8px;
        }

        .form-card {
            width: 90%;
            max-width: 650px;
            margin: 0 auto;

            background: white;
            padding: 40px;
            border-radius: 22px;

            box-shadow: 0 10px 35px rgba(0,0,0,0.09);
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 15px;

            background: #e8f6ed;
            border-radius: 18px;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 35px;
        }

        .form-header h1 {
            color: #16834b;
            margin-bottom: 8px;
        }

        .form-header p {
            color: #718078;
            line-height: 1.5;
        }

        .message {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 22px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #24352b;
        }

        .required {
            color: #d64545;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 13px 14px;

            border: 1px solid #cbd8cf;
            border-radius: 9px;

            font-size: 15px;
            background: #fbfdfc;
            outline: none;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #16834b;
            background: white;

            box-shadow: 0 0 0 3px rgba(22,131,75,0.08);
        }

        .form-group textarea {
            min-height: 110px;
            resize: vertical;
        }

        .hint {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            color: #87958c;
        }

        .price-input {
            position: relative;
        }

        .price-symbol {
            position: absolute;
            left: 14px;
            top: 13px;
            font-weight: bold;
            color: #16834b;
        }

        .price-input input {
            padding-left: 32px;
        }

        .add-button {
            width: 100%;
            padding: 14px;
            font-size: 16px;
            margin-top: 5px;
        }

        .bottom-link {
            text-align: center;
            margin-top: 22px;
            color: #718078;
        }

        .bottom-link a {
            color: #16834b;
        }

        .eco-note {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #edf1ee;

            color: #789184;
            font-size: 14px;
        }

        @media (max-width: 600px) {

            .add-page {
                padding: 20px 10px;
            }

            .topbar {
                width: 94%;
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }

            .form-card {
                width: 94%;
                padding: 28px 22px;
            }

        }

    </style>

</head>

<body>

<div class="add-page">

    <div class="topbar">

        <div class="logo">
            🌱 Eco-Share
        </div>

        <a href="dashboard.php" class="back-button">
            ← Dashboard
        </a>

    </div>


    <div class="form-card">

        <div class="form-header">

            <div class="form-icon">
                🧰
            </div>

            <h1>
                Share an Item
            </h1>

            <p>
                Have something useful that your neighbors can borrow?
                Add it to Eco-Share and help your community.
            </p>

        </div>


        <?php if ($message != "") { ?>

            <div class="message <?php echo $message_type; ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php } ?>


        <form method="POST">

            <div class="form-group">

                <label>
                    Item Name <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="title"
                    placeholder="Example: Electric Drill"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Description <span class="required">*</span>
                </label>

                <textarea
                    name="description"
                    placeholder="Describe the item, its condition and how it can be used..."
                    required
                ></textarea>

            </div>


            <div class="form-group">

                <label>
                    Category <span class="required">*</span>
                </label>

                <select name="category" required>

                    <option value="">
                        Select a category
                    </option>

                    <option value="Tools">
                        🔧 Tools
                    </option>

                    <option value="Kitchen">
                        🍳 Kitchen
                    </option>

                    <option value="Appliances">
                        ⚡ Appliances
                    </option>

                    <option value="Gardening">
                        🌱 Gardening
                    </option>

                    <option value="Electronics">
                        💻 Electronics
                    </option>

                    <option value="Cleaning">
                        🧹 Cleaning
                    </option>

                    <option value="Other">
                        📦 Other
                    </option>

                </select>

            </div>


            <div class="form-group">

                <label>
                    Locality <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="locality"
                    placeholder="Example: Chennai"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Rental Amount per Day <span class="required">*</span>
                </label>

                <div class="price-input">

                    <span class="price-symbol">₹</span>

                    <input
                        type="number"
                        name="rental_price"
                        min="0"
                        step="0.01"
                        placeholder="Example: 50"
                        required
                    >

                </div>

                <span class="hint">
                    Enter the amount you want to charge for one day.
                </span>

            </div>


            <button
                type="submit"
                class="add-button"
            >
                ➕ Add Item to Eco-Share
            </button>

        </form>


        <div class="bottom-link">

            Want to see your items?

            <a href="my-items.php">
                View My Items
            </a>

        </div>


        <div class="eco-note">
            🌍 Every shared item means one less unnecessary purchase.
        </div>

    </div>

</div>

</body>

</html>