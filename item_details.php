<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require "db.php";
require_once "includes/matching.php";
require_once "includes/csrf.php";

$item_id = (int)($_GET["id"] ?? 0);
$current_user_id = (int)$_SESSION["user_id"];

$claimMessage = "";
$claimMessageType = "";

if (isset($_GET["claim"])) {

    if ($_GET["claim"] === "success") {
        $claimMessage = "Your claim has been submitted successfully!";
        $claimMessageType = "success";

    } elseif ($_GET["claim"] === "duplicate") {
        $claimMessage = "You have already submitted a claim for this item.";
        $claimMessageType = "warning";
    }
}

if ($item_id <= 0) {
    header("Location: items.php");
    exit;
}


// GET ITEM DETAILS

$stmt = $conn->prepare(
    "SELECT
        items.*,
        categories.category_name,
        users.name AS reporter_name
     FROM items
     LEFT JOIN categories
        ON items.category_id = categories.category_id
     LEFT JOIN users
        ON items.user_id = users.user_id
     WHERE items.item_id = ?
     AND items.status = 'Active'
     LIMIT 1"
);

if (!$stmt) {
    die("Item query error.");
}

$stmt->bind_param("i", $item_id);
$stmt->execute();

$result = $stmt->get_result();
$item = $result->fetch_assoc();

$stmt->close();

if (!$item) {
    header("Location: items.php");
    exit;
}


// GET POSSIBLE MATCHING ITEMS

$possibleMatches = findPossibleMatches($conn, $item_id);


// GET ITEM IMAGES

$imageStmt = $conn->prepare(
    "SELECT image_path
     FROM item_images
     WHERE item_id = ?
     ORDER BY image_id DESC"
);

if (!$imageStmt) {
    die("Image query error.");
}

$imageStmt->bind_param("i", $item_id);
$imageStmt->execute();

$images = $imageStmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Item Details | CampusFind</title>

    <link rel="stylesheet" href="style.css?v=13">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>

<div class="details-container">

    <div class="details-card">

        <h1 class="page-title">
            <i class="fa-solid fa-box-open"></i>
            Item Details
        </h1>


        <!-- ITEM IMAGE AND INFORMATION -->

        <div class="product-layout">

            <div class="image-section">

                <?php if ($images->num_rows > 0): ?>

                    <?php $firstImage = $images->fetch_assoc(); ?>

                    <img
                        src="<?= htmlspecialchars(
                            $firstImage["image_path"],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        alt="<?= htmlspecialchars(
                            $item["item_name"],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        class="main-image"
                    >

                <?php else: ?>

                    <div class="no-image">
                        <i class="fa-regular fa-image"></i>
                        &nbsp; No Image Available
                    </div>

                <?php endif; ?>

            </div>


            <!-- ITEM INFORMATION -->

            <div class="info-section">

                <h2 class="item-title">

                    <?= htmlspecialchars(
                        $item["item_name"],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </h2>


                <div class="status-badges">

                    <span class="badge <?= $item["post_type"] === "Lost"
                        ? "lost"
                        : "found" ?>">

                        <?= htmlspecialchars(
                            $item["post_type"],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?> Item

                    </span>

                    <span class="badge active">

                        <?= htmlspecialchars(
                            $item["status"],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>

                </div>


                <div class="info-row">

                    <i class="fa-solid fa-tag"></i>

                    <div class="info-content">

                        <strong>Category:</strong>

                        <?= htmlspecialchars(
                            $item["category_name"] ?? "N/A",
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                </div>


                <div class="info-row">

                    <i class="fa-solid fa-location-dot"></i>

                    <div class="info-content">

                        <strong>Location:</strong>

                        <?= htmlspecialchars(
                            $item["location"] ?? "N/A",
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                </div>


                <div class="info-row">

                    <i class="fa-solid fa-calendar-days"></i>

                    <div class="info-content">

                        <strong>Date:</strong>

                        <?= htmlspecialchars(
                            $item["item_date"] ?? "N/A",
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                </div>


                <div class="info-row">

                    <i class="fa-solid fa-user"></i>

                    <div class="info-content">

                        <strong>Reported By:</strong>

                        <?= htmlspecialchars(
                            $item["reporter_name"] ?? "Unknown",
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                </div>


                <div class="description-box">

                    <h3>
                        <i class="fa-solid fa-align-left"></i>
                        Description
                    </h3>

                    <p>

                        <?= nl2br(htmlspecialchars(
                            $item["description"],
                            ENT_QUOTES,
                            'UTF-8'
                        )) ?>

                    </p>

                </div>


                <div class="ownership-notice">

                    <i class="fa-solid fa-shield-halved"></i>

                    <span>
                        Please provide accurate information and proof
                        of ownership to claim this item.
                    </span>

                </div>

            </div>

        </div>


        <!-- AI POSSIBLE MATCHING ITEMS -->

        <div class="matching-section">

            <div class="matching-header">

                <h2>
                    <i class="fa-solid fa-robot"></i>
                    AI Smart Matching
                </h2>

                <p>
                    Items that may match with this
                    <?= htmlspecialchars(
                        $item["post_type"],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?> item.
                </p>

            </div>


            <?php if (!empty($possibleMatches)): ?>

                <div class="matching-grid">

                    <?php foreach ($possibleMatches as $match): ?>

                        <?php

                        $score = max(
                            0,
                            min(
                                100,
                                (int)($match["match_score"] ?? 0)
                            )
                        );

                        $matchReason = trim(
                            $match["match_reason"] ?? ""
                        );

                        if ($matchReason === "") {
                            $matchReason = "A possible similarity was found in the item information.";
                        }


                        // MATCH LEVEL

                        if ($score >= 90) {

                            $matchLevel = "Excellent Match";
                            $matchClass = "excellent";

                        } elseif ($score >= 75) {

                            $matchLevel = "Very Good Match";
                            $matchClass = "very-good";

                        } elseif ($score >= 50) {

                            $matchLevel = "Possible Match";
                            $matchClass = "possible";

                        } else {

                            $matchLevel = "Low Match";
                            $matchClass = "low";

                        }

                        ?>


                        <div class="matching-card">


                            <!-- MATCH ITEM HEADER -->

                            <div class="matching-card-header">

                                <h3>

                                    <?= htmlspecialchars(
                                        $match["item_name"],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </h3>


                                <span class="match-type <?= strtolower(
                                    $match["post_type"]
                                ) ?>">

                                    <?= htmlspecialchars(
                                        $match["post_type"],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </span>

                            </div>


                            <!-- MATCH ITEM INFORMATION -->

                            <div class="matching-info">

                                <p>

                                    <i class="fa-solid fa-tag"></i>

                                    <strong>Category:</strong>

                                    <?= htmlspecialchars(
                                        $match["category_name"] ?? "N/A",
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </p>


                                <p>

                                    <i class="fa-solid fa-location-dot"></i>

                                    <strong>Location:</strong>

                                    <?= htmlspecialchars(
                                        $match["location"] ?? "N/A",
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </p>


                                <p>

                                    <i class="fa-solid fa-align-left"></i>

                                    <strong>Description:</strong>

                                    <?= htmlspecialchars(
                                        $match["description"] ?? "N/A",
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </p>

                            </div>


                            <!-- AI MATCH SCORE -->

                            <div class="ai-match-result">

                                <div class="ai-match-top">

                                    <strong>
                                        <i class="fa-solid fa-robot"></i>
                                        Match Score
                                    </strong>


                                    <span class="ai-score <?= $matchClass ?>">

                                        <?= $score ?>%

                                    </span>

                                </div>


                                <!-- PROGRESS BAR -->

                                <div class="ai-progress">

                                    <div
                                        class="ai-progress-fill <?= $matchClass ?>"
                                        style="width: <?= $score ?>%;">
                                    </div>

                                </div>


                                <span class="match-level <?= $matchClass ?>">

                                    <?= $matchLevel ?>

                                </span>
                                <div class="match-source">
    <i class="fa-solid fa-circle-check"></i>

    <?= htmlspecialchars(
        $match["match_source"] ?? "Unknown",
        ENT_QUOTES,
        'UTF-8'
    ) ?>
</div>


                                <!-- MATCH REASON -->

                                <div class="match-reason">

                                    <strong>

                                        <i class="fa-solid fa-lightbulb"></i>

                                        Why this matches?

                                    </strong>

                                    <p>

                                        <?= htmlspecialchars(
                                            $matchReason,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </p>

                                </div>

                            </div>


                            <!-- VIEW MATCH DETAILS -->

                            <div class="matching-card-footer">

                                <a
                                    href="item_details.php?id=<?= (int)$match["item_id"] ?>"
                                    class="view-match-btn">

                                    View Details

                                    <i class="fa-solid fa-arrow-right"></i>

                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>


            <?php else: ?>


                <!-- NO MATCH FOUND -->

                <div class="no-matches">

                    <i class="fa-solid fa-circle-info"></i>

                    <h3>No Matching Items Found</h3>

                    <p>
                        We couldn't find any possible matching items
                        at the moment.
                    </p>

                </div>


            <?php endif; ?>

        </div>


        <!-- CLAIM MESSAGE -->

        <?php if ($claimMessage !== ""): ?>

            <div class="claim-message <?= $claimMessageType ?>">

                <i class="fa-solid fa-circle-check"></i>

                <?= htmlspecialchars(
                    $claimMessage,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>


        <!-- CLAIM FORM -->

        <?php if (
            $item["post_type"] === "Found" &&
            $item["status"] === "Active" &&
            !empty($item["user_id"]) &&
            (int)$item["user_id"] !== $current_user_id
        ): ?>

            <form
                action="submit_claim.php"
                method="POST"
                class="claim-form"
            >
             <?= csrf_field(); ?>
                <input
                    type="hidden"
                    name="item_id"
                    value="<?= (int)$item["item_id"] ?>"
                >


                <h3>

                    <i class="fa-solid fa-hand-holding-heart"></i>

                    Claim This Item

                </h3>


                <p>
                    Think this item belongs to you?
                    Explain why and provide details to verify ownership.
                </p>


                <label for="claim_message">
                    Your Ownership Explanation
                </label>


                <textarea
                    id="claim_message"
                    name="claim_message"
                    rows="5"
                    maxlength="2000"
                    placeholder="Describe the item and explain why it belongs to you..."
                    required
                ></textarea>


                <button
                    type="submit"
                    class="claim-submit-btn"
                >

                    <i class="fa-solid fa-paper-plane"></i>

                    Submit Claim

                </button>

            </form>

        <?php endif; ?>


        <!-- ACTION BUTTON -->

        <div class="action-buttons">

            <a href="items.php" class="back-button">

                <i class="fa-solid fa-arrow-left"></i>

                Back to All Items

            </a>

        </div>

    </div>

</div>

</body>
</html>

<?php

$imageStmt->close();

?>
