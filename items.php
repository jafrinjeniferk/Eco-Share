<?php

session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$message = "";
$message_type = "";

$borrower_id = $_SESSION["user_id"];


// Borrow request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["borrow"])) {

    $item_id = $_POST["item_id"];

    // Get item
    $sql = "SELECT * FROM items WHERE item_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $item_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $item = $result->fetch_assoc();

        if ($item["owner_id"] == $borrower_id) {

            $message = "You cannot borrow your own item.";
            $message_type = "error";

        } elseif ($item["status"] != "available") {

            $message = "This item is no longer available.";
            $message_type = "error";

        } else {

            // Check duplicate request
            $check_sql = "SELECT * FROM transactions
                          WHERE item_id = ?
                          AND borrower_id = ?
                          AND status = 'pending'";

            $check_stmt = $conn->prepare($check_sql);

            $check_stmt->bind_param(
                "ii",
                $item_id,
                $borrower_id
            );

            $check_stmt->execute();

            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {

                $message = "You have already requested this item.";
                $message_type = "error";

            } else {

                // Create request
                $insert_sql = "INSERT INTO transactions
                               (item_id, borrower_id, total_amount)
                               VALUES (?, ?, 0)";

                $insert_stmt = $conn->prepare($insert_sql);

                $insert_stmt->bind_param(
                    "ii",
                    $item_id,
                    $borrower_id
                );

                if ($insert_stmt->execute()) {

                    // Change item status
                    $update_sql = "UPDATE items
                                   SET status = 'requested'
                                   WHERE item_id = ?";

                    $update_stmt = $conn->prepare($update_sql);

                    $update_stmt->bind_param(
                        "i",
                        $item_id
                    );

                    $update_stmt->execute();

                    $message = "Borrow request sent successfully!";
                    $message_type = "success";

                } else {

                    $message = "Failed to send request.";
                    $message_type = "error";
                }
            }
        }

    } else {

        $message = "Item not found.";
        $message_type = "error";
    }
}


// Search
$search = isset($_GET["search"]) ? $_GET["search"] : "";
$category = isset($_GET["category"]) ? $_GET["category"] : "";

$sql = "SELECT items.*, users.name AS owner_name
        FROM items
        JOIN users
        ON items.owner_id = users.user_id
        WHERE items.status = 'available'";

$params = [];
$types = "";

if ($search != "") {

    $sql .= " AND (
                items.title LIKE ?
                OR items.description LIKE ?
                OR items.locality LIKE ?
              )";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "sss";
}

if ($category != "") {

    $sql .= " AND items.category = ?";

    $params[] = $category;

    $types .= "s";
}

$sql .= " ORDER BY items.item_id DESC";

$stmt = $conn->prepare($sql);

if (count($params) > 0) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Eco-Share - Browse Items</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background: #f1f8f4;
        }

        .items-page {
            width: 90%;
            max-width: 1200px;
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

        .search-box {
            background: white;
            padding: 20px;
            border-radius: 15px;

            box-shadow: 0 5px 20px rgba(0,0,0,0.06);

            margin-bottom: 30px;
        }

        .search-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto auto;
            gap: 10px;
        }

        .search-button {
            padding: 12px 20px;
        }

        .clear-button {
            background: #eef2ef;
            color: #526159;

            padding: 12px 18px;
            border-radius: 8px;

            text-align: center;
        }

        .items-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .item-card {
            background: white;
            padding: 24px;

            border-radius: 17px;

            box-shadow: 0 5px 20px rgba(0,0,0,0.07);

            display: flex;
            flex-direction: column;

            transition: 0.2s;
        }

        .item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.10);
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

            margin-bottom: 16px;
        }

        .item-card h2 {
            font-size: 21px;
            margin-bottom: 10px;
        }

        .description {
            color: #718078;
            line-height: 1.5;

            margin-bottom: 18px;

            min-height: 45px;
        }

        .item-info {
            color: #526159;
            font-size: 14px;

            margin-bottom: 8px;
        }

        .item-info strong {
            color: #24352b;
        }

        .price {
            background: #fff7df;
            color: #946800;

            padding: 10px 12px;

            border-radius: 9px;

            font-weight: bold;

            margin: 12px 0 15px;
        }

        .borrow-button {
            width: 100%;
            margin-top: auto;

            padding: 12px;
        }

        .empty-box {
            background: white;

            padding: 55px 25px;

            border-radius: 17px;

            text-align: center;

            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
        }

        .empty-icon {
            font-size: 50px;
            margin-bottom: 15px;
        }

        .empty-box p {
            color: #718078;
            margin-bottom: 20px;
        }

        @media (max-width: 900px) {

            .items-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 650px) {

            .items-page {
                width: 94%;
            }

            .topbar {
                flex-direction: column;
                gap: 15px;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .items-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="items-page">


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


    <div class="page-header">

        <h1>
            Browse Community Items 🔎
        </h1>

        <p>
            Find useful tools and appliances shared by people in your community.
        </p>

    </div>


    <?php if ($message != "") { ?>

        <div class="message <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php } ?>


    <div class="search-box">

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by item, description or locality..."
                value="<?php echo htmlspecialchars($search); ?>"
            >


            <select name="category">

                <option value="">
                    All Categories
                </option>

                <option value="Tools"
                    <?php if ($category == "Tools") echo "selected"; ?>>
                    🔧 Tools
                </option>

                <option value="Kitchen"
                    <?php if ($category == "Kitchen") echo "selected"; ?>>
                    🍳 Kitchen
                </option>

                <option value="Appliances"
                    <?php if ($category == "Appliances") echo "selected"; ?>>
                    ⚡ Appliances
                </option>

                <option value="Gardening"
                    <?php if ($category == "Gardening") echo "selected"; ?>>
                    🌱 Gardening
                </option>

                <option value="Electronics"
                    <?php if ($category == "Electronics") echo "selected"; ?>>
                    💻 Electronics
                </option>

                <option value="Cleaning"
                    <?php if ($category == "Cleaning") echo "selected"; ?>>
                    🧹 Cleaning
                </option>

                <option value="Other"
                    <?php if ($category == "Other") echo "selected"; ?>>
                    📦 Other
                </option>

            </select>


            <button
                type="submit"
                class="search-button"
            >
                Search
            </button>


            <a
                href="items.php"
                class="clear-button"
            >
                Clear
            </a>

        </form>

    </div>


    <?php if ($result->num_rows > 0) { ?>

        <div class="items-grid">

        <?php while ($item = $result->fetch_assoc()) { ?>

            <div class="item-card">

                <div class="item-icon">
                    🧰
                </div>


                <h2>
                    <?php echo htmlspecialchars($item["title"]); ?>
                </h2>


                <p class="description">

                    <?php echo htmlspecialchars($item["description"]); ?>

                </p>


                <p class="item-info">

                    📂 <strong>Category:</strong>

                    <?php echo htmlspecialchars($item["category"]); ?>

                </p>


                <p class="item-info">

                    📍 <strong>Location:</strong>

                    <?php echo htmlspecialchars($item["locality"]); ?>

                </p>


                <p class="item-info">

                    👤 <strong>Owner:</strong>

                    <?php echo htmlspecialchars($item["owner_name"]); ?>

                </p>


                <div class="price">

                    💰 ₹<?php echo number_format($item["rental_price"], 2); ?>
                    / day

                </div>


                <form method="POST">

                    <input
                        type="hidden"
                        name="item_id"
                        value="<?php echo $item["item_id"]; ?>"
                    >

                    <button
                        type="submit"
                        name="borrow"
                        class="borrow-button"
                    >
                        🤝 Request to Borrow
                    </button>

                </form>

            </div>

        <?php } ?>

        </div>

    <?php } else { ?>

        <div class="empty-box">

            <div class="empty-icon">
                🔎
            </div>

            <h2>
                No Items Found
            </h2>

            <p>
                Try another search or category.
            </p>

        </div>

    <?php } ?>


</div>

</body>

</html>