<?php

session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}


/* Get user's items */

$sql = "SELECT *
        FROM items
        WHERE owner_id = ?
        ORDER BY item_id DESC";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $_SESSION["user_id"]);

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Eco-Share - My Items</title>

    <link rel="stylesheet" href="css/style.css">


    <style>

        body {
            background: #f1f8f4;
        }


        .items-page {
            width: 90%;
            max-width: 1150px;

            margin: 35px auto;
        }


        /* TOP BAR */

        .topbar {
            background: white;

            padding: 18px 25px;

            border-radius: 16px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            box-shadow:
                0 5px 20px rgba(0, 0, 0, 0.07);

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


        .dashboard-button:hover {
            background: #d8f0e1;

            text-decoration: none;
        }


        /* PAGE HEADER */

        .page-header {
            background:
                linear-gradient(
                    135deg,
                    #16834b,
                    #21a65f
                );

            color: white;

            padding: 30px;

            border-radius: 18px;

            margin-bottom: 30px;
        }


        .page-header h1 {
            color: white;

            margin-bottom: 8px;
        }


        .page-header p {
            opacity: 0.9;
        }


        /* ADD BUTTON */

        .header-row {
            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 20px;
        }


        .header-row h2 {
            color: #24352b;
        }


        .add-button {
            background: #16834b;

            color: white;

            padding: 11px 18px;

            border-radius: 8px;
        }


        .add-button:hover {
            background: #10683b;

            text-decoration: none;
        }


        /* GRID */

        .items-grid {
            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 22px;
        }


        /* CARD */

        .item-card {
            background: white;

            padding: 24px;

            border-radius: 17px;

            box-shadow:
                0 5px 20px rgba(0, 0, 0, 0.07);

            display: flex;

            flex-direction: column;

            transition: 0.2s;
        }


        .item-card:hover {
            transform: translateY(-5px);

            box-shadow:
                0 10px 25px rgba(0, 0, 0, 0.10);
        }


        /* ICON */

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


        /* INFO */

        .item-info {
            color: #526159;

            font-size: 14px;

            margin-bottom: 8px;
        }


        .item-info strong {
            color: #24352b;
        }


        /* STATUS */

        .status {
            display: inline-block;

            width: fit-content;

            padding: 7px 13px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: bold;

            margin-top: 10px;
        }


        /* AVAILABLE */

        .available {
            background: #e2f6e9;

            color: #126b3d;
        }


        /* REQUESTED */

        .requested {
            background: #fff4d6;

            color: #9a6700;
        }


        /* BORROWED */

        .borrowed {
            background: #e8efff;

            color: #3157a6;
        }


        /* EMPTY */

        .empty-box {
            background: white;

            padding: 55px 25px;

            border-radius: 17px;

            text-align: center;

            box-shadow:
                0 5px 20px rgba(0, 0, 0, 0.07);
        }


        .empty-icon {
            font-size: 50px;

            margin-bottom: 15px;
        }


        .empty-box h2 {
            margin-bottom: 8px;
        }


        .empty-box p {
            color: #718078;

            margin-bottom: 20px;
        }


        /* MOBILE */

        @media (max-width: 900px) {

            .items-grid {
                grid-template-columns:
                    repeat(2, 1fr);
            }

        }


        @media (max-width: 600px) {

            .items-page {
                width: 94%;

                margin: 25px auto;
            }


            .topbar {
                flex-direction: column;

                gap: 15px;

                text-align: center;
            }


            .header-row {
                flex-direction: column;

                align-items: flex-start;

                gap: 12px;
            }


            .items-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<div class="items-page">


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


    <!-- PAGE HEADER -->

    <div class="page-header">

        <h1>
            My Shared Items 🧰
        </h1>

        <p>
            Manage the tools and appliances you have shared with your community.
        </p>

    </div>


    <!-- TITLE + ADD -->

    <div class="header-row">

        <h2>
            Your Items
        </h2>


        <a
            href="add-item.php"
            class="add-button"
        >
            + Add New Item
        </a>

    </div>


    <!-- ITEMS -->

    <?php

    if ($result->num_rows > 0) {

    ?>

        <div class="items-grid">


        <?php

        while ($item = $result->fetch_assoc()) {

            $status = $item["status"];

        ?>


            <div class="item-card">


                <!-- ICON -->

                <div class="item-icon">
                    🧰
                </div>


                <!-- TITLE -->

                <h2>
                    <?php
                    echo htmlspecialchars($item["title"]);
                    ?>
                </h2>


                <!-- DESCRIPTION -->

                <p class="description">

                    <?php
                    echo htmlspecialchars($item["description"]);
                    ?>

                </p>


                <!-- CATEGORY -->

                <p class="item-info">

                    📂

                    <strong>
                        Category:
                    </strong>

                    <?php
                    echo htmlspecialchars($item["category"]);
                    ?>

                </p>


                <!-- LOCALITY -->

                <p class="item-info">

                    📍

                    <strong>
                        Location:
                    </strong>

                    <?php
                    echo htmlspecialchars($item["locality"]);
                    ?>

                </p>


                <!-- STATUS -->

                <?php

                if ($status == "available") {

                ?>

                    <span class="status available">
                        ✓ Available
                    </span>

                <?php

                }

                elseif ($status == "requested") {

                ?>

                    <span class="status requested">
                        ⏳ Request Pending
                    </span>

                <?php

                }

                elseif ($status == "borrowed") {

                ?>

                    <span class="status borrowed">
                        📦 Borrowed
                    </span>

                <?php

                }

                ?>


            </div>


        <?php

        }

        ?>


        </div>


    <?php

    }

    else {

    ?>


        <!-- EMPTY STATE -->

        <div class="empty-box">

            <div class="empty-icon">
                🧰
            </div>

            <h2>
                No Items Yet
            </h2>

            <p>
                You haven't shared anything with your community yet.
            </p>


            <a
                href="add-item.php"
                class="add-button"
            >
                + Share Your First Item
            </a>

        </div>


    <?php

    }

    ?>


</div>


</body>

</html>