
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$userId = (int) $_SESSION["user_id"];
$message = "";
$messageType = "success";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Handle profile and address actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    try {

        // Update personal information
        if ($action === "update_profile") {

            $name = trim($_POST["full_name"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone_number"] ?? "");

            if (!preg_match('/^\p{L}+(?:\s+\p{L}+)*$/u', $name)) {
                throw new Exception("Please enter a valid full name.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please enter a valid email address.");
            }

            $stmt = $pdo->prepare("
                SELECT user_id FROM users
                WHERE email = ? AND user_id != ?
            ");
            $stmt->execute([$email, $userId]);

            if ($stmt->fetch()) {
                throw new Exception("This email address is already in use.");
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET full_name = ?, email = ?, phone_number = ?
                WHERE user_id = ? AND role = 'member'
            ");

            $stmt->execute([$name, $email, $phone, $userId]);

            $_SESSION["full_name"] = $name;

            $message = "Your personal information has been updated.";
        }

        // Add a delivery address
        elseif ($action === "add_address") {

            $label = trim($_POST["address_label"] ?? "");
            $recipient = trim($_POST["recipient_name"] ?? "");
            $phone = trim($_POST["address_phone"] ?? "");
            $address = trim($_POST["delivery_address"] ?? "");

            if ($label === "" || $recipient === "" ||
                $phone === "" || $address === "") {
                throw new Exception("Please complete all address fields.");
            }

            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM member_addresses
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $isFirstAddress = ((int)$stmt->fetchColumn() === 0);

            $makeDefault = $isFirstAddress ||
                isset($_POST["is_default"]);

            $pdo->beginTransaction();

            if ($makeDefault) {
                $stmt = $pdo->prepare("
                    UPDATE member_addresses
                    SET is_default = 0
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
            }

            $stmt = $pdo->prepare("
                INSERT INTO member_addresses (
                    user_id,
                    address_label,
                    recipient_name,
                    phone_number,
                    delivery_address,
                    is_default
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $label,
                $recipient,
                $phone,
                $address,
                $makeDefault ? 1 : 0
            ]);

            $pdo->commit();

            $message = "Your delivery address has been saved.";
        }

        // Edit an existing address
        elseif ($action === "edit_address") {

            $addressId = (int)($_POST["address_id"] ?? 0);
            $label = trim($_POST["address_label"] ?? "");
            $recipient = trim($_POST["recipient_name"] ?? "");
            $phone = trim($_POST["address_phone"] ?? "");
            $address = trim($_POST["delivery_address"] ?? "");

            if ($addressId < 1 || $label === "" ||
                $recipient === "" || $phone === "" || $address === "") {
                throw new Exception("Please complete all address fields.");
            }

            $stmt = $pdo->prepare("
                UPDATE member_addresses
                SET address_label = ?,
                    recipient_name = ?,
                    phone_number = ?,
                    delivery_address = ?
                WHERE address_id = ? AND user_id = ?
            ");

            $stmt->execute([
                $label,
                $recipient,
                $phone,
                $address,
                $addressId,
                $userId
            ]);

            if ($stmt->rowCount() === 0) {
                $stmt = $pdo->prepare("
                    SELECT address_id FROM member_addresses
                    WHERE address_id = ? AND user_id = ?
                ");
                $stmt->execute([$addressId, $userId]);

                if (!$stmt->fetch()) {
                    throw new Exception("Address not found.");
                }
            }

            $message = "Your delivery address has been updated.";
        }

        // Set an address as default
        elseif ($action === "set_default") {

            $addressId = (int)($_POST["address_id"] ?? 0);

            $stmt = $pdo->prepare("
                SELECT address_id FROM member_addresses
                WHERE address_id = ? AND user_id = ?
            ");
            $stmt->execute([$addressId, $userId]);

            if (!$stmt->fetch()) {
                throw new Exception("Address not found.");
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE member_addresses
                SET is_default = 0
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("
                UPDATE member_addresses
                SET is_default = 1
                WHERE address_id = ? AND user_id = ?
            ");
            $stmt->execute([$addressId, $userId]);

            $pdo->commit();

            $message = "Default delivery address updated.";
        }

        // Delete an address
        elseif ($action === "delete_address") {

            $addressId = (int)($_POST["address_id"] ?? 0);

            $stmt = $pdo->prepare("
                SELECT is_default FROM member_addresses
                WHERE address_id = ? AND user_id = ?
            ");
            $stmt->execute([$addressId, $userId]);
            $selectedAddress = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$selectedAddress) {
                throw new Exception("Address not found.");
            }

            $stmt = $pdo->prepare("
                DELETE FROM member_addresses
                WHERE address_id = ? AND user_id = ?
            ");
            $stmt->execute([$addressId, $userId]);

            // If the default address was deleted, select another one
            if ((int)$selectedAddress["is_default"] === 1) {
                $stmt = $pdo->prepare("
                    SELECT address_id
                    FROM member_addresses
                    WHERE user_id = ?
                    ORDER BY address_id ASC
                    LIMIT 1
                ");
                $stmt->execute([$userId]);
                $nextAddress = $stmt->fetchColumn();

                if ($nextAddress) {
                    $stmt = $pdo->prepare("
                        UPDATE member_addresses
                        SET is_default = 1
                        WHERE address_id = ? AND user_id = ?
                    ");
                    $stmt->execute([$nextAddress, $userId]);
                }
            }

            $message = "Delivery address deleted.";
        }

    } catch (Exception $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = $ex->getMessage();
        $messageType = "error";
    }
}

// Get member information
$stmt = $pdo->prepare("
    SELECT full_name, email, phone_number
    FROM users
    WHERE user_id = ? AND role = 'member'
");
$stmt->execute([$userId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("Member account not found.");
}

// Get saved delivery addresses
$stmt = $pdo->prepare("
    SELECT *
    FROM member_addresses
    WHERE user_id = ?
    ORDER BY is_default DESC, address_id DESC
");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "My Profile - Farm Fresh";
require "../includes/header.php";
?>

<div class="profile-page">

    <div class="profile-heading">
        <p class="profile-breadcrumb">MY ACCOUNT / PROFILE</p>
        <h1>My Profile</h1>
        <p>Manage your personal information and delivery addresses.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="profile-message <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <div class="profile-layout">

        <aside class="profile-sidebar">

            <h3>My Account</h3>

            <p class="profile-user-name">
                <?= e($member["full_name"]) ?>
            </p>

            <a href="dashboard.php">Overview</a>
            <a href="profile.php" class="active">My Profile</a>
            <a href="../products.php">Shop Products</a>
            <a href="cart.php">Shopping Cart</a>
            <a href="transaction-history.php">My Orders</a>
            <a href="../logout.php" class="profile-logout">Logout</a>

        </aside>

        <main class="profile-content">

            <!-- Personal Information -->
            <section class="profile-panel">

                <div class="profile-panel-heading">
                    <div>
                        <h2>Personal Information</h2>
                        <p>Update your account details.</p>
                    </div>
                </div>

                <form method="POST" class="profile-form">

                    <input type="hidden" name="action" value="update_profile">

                    <div class="profile-form-grid">

                        <div class="profile-field">
                            <label>Full Name</label>
                            <input
                                type="text"
                                name="full_name"
                                value="<?= e($member["full_name"]) ?>"
                                required
                            >
                        </div>

                        <div class="profile-field">
                            <label>Email Address</label>
                            <input
                                type="email"
                                name="email"
                                value="<?= e($member["email"]) ?>"
                                required
                            >
                        </div>

                        <div class="profile-field">
                            <label>Phone Number</label>
                            <input
                                type="tel"
                                name="phone_number"
                                maxlength="20"
                                value="<?= e($member["phone_number"] ?? "") ?>"
                            >
                        </div>

                    </div>

                    <button type="submit" class="profile-primary-btn">
                        Save Changes
                    </button>

                </form>

            </section>

            <!-- Delivery Addresses -->
            <section class="profile-panel">

                <div class="profile-panel-heading">
                    <div>
                        <h2>My Delivery Addresses</h2>
                        <p>Save different locations for your deliveries.</p>
                    </div>
                </div>

                <?php if (empty($addresses)): ?>

                    <div class="profile-empty">
                        <h3>No delivery addresses saved</h3>
                        <p>Add an address to make checkout easier.</p>
                    </div>

                <?php else: ?>

                    <div class="address-list">

                        <?php foreach ($addresses as $address): ?>

                            <details class="address-card">

                                <summary>

                                    <div class="address-summary">
                                        <strong>
                                            <?= e($address["address_label"]) ?>
                                        </strong>

                                        <?php if ($address["is_default"]): ?>
                                            <span class="default-address-badge">
                                                Default
                                            </span>
                                        <?php endif; ?>

                                        <span class="address-recipient">
                                            <?= e($address["recipient_name"]) ?>
                                        </span>
                                    </div>

                                    <span class="address-expand">Edit</span>

                                </summary>

                                <div class="address-card-content">

                                    <p>
                                        <?= nl2br(e($address["delivery_address"])) ?>
                                    </p>

                                    <p>
                                        Phone: <?= e($address["phone_number"]) ?>
                                    </p>

                                    <form method="POST" class="address-edit-form">

                                        <input type="hidden" name="action" value="edit_address">
                                        <input type="hidden" name="address_id" value="<?= (int)$address["address_id"] ?>">

                                        <div class="profile-field">
                                            <label>Address Label</label>
                                            <input
                                                type="text"
                                                name="address_label"
                                                value="<?= e($address["address_label"]) ?>"
                                                required
                                            >
                                        </div>

                                        <div class="profile-field">
                                            <label>Recipient Name</label>
                                            <input
                                                type="text"
                                                name="recipient_name"
                                                value="<?= e($address["recipient_name"]) ?>"
                                                required
                                            >
                                        </div>

                                        <div class="profile-field">
                                            <label>Phone Number</label>
                                            <input
                                                type="tel"
                                                name="address_phone"
                                                value="<?= e($address["phone_number"]) ?>"
                                                maxlength="20"
                                                required
                                            >
                                        </div>

                                        <div class="profile-field">
                                            <label>Delivery Address</label>
                                            <textarea
                                                name="delivery_address"
                                                rows="3"
                                                required
                                            ><?= e($address["delivery_address"]) ?></textarea>
                                        </div>

                                        <button type="submit" class="profile-primary-btn">
                                            Save Address
                                        </button>

                                    </form>

                                    <div class="address-actions">

                                        <?php if (!$address["is_default"]): ?>

                                            <form method="POST">
                                                <input type="hidden" name="action" value="set_default">
                                                <input type="hidden" name="address_id" value="<?= (int)$address["address_id"] ?>">

                                                <button type="submit" class="profile-secondary-btn">
                                                    Set as Default
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <form method="POST" onsubmit="return confirm('Delete this delivery address?');">
                                            <input type="hidden" name="action" value="delete_address">
                                            <input type="hidden" name="address_id" value="<?= (int)$address["address_id"] ?>">

                                            <button type="submit" class="profile-delete-btn">
                                                Delete Address
                                            </button>
                                        </form>

                                    </div>

                                </div>

                            </details>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <details class="add-address-panel">

                    <summary>+ Add New Delivery Address</summary>

                    <form method="POST" class="profile-form">

                        <input type="hidden" name="action" value="add_address">

                        <div class="profile-form-grid">

                            <div class="profile-field">
                                <label>Address Label</label>
                                <input
                                    type="text"
                                    name="address_label"
                                    placeholder="e.g. Home, University, Office"
                                    required
                                >
                            </div>

                            <div class="profile-field">
                                <label>Recipient Name</label>
                                <input
                                    type="text"
                                    name="recipient_name"
                                    value="<?= e($member["full_name"]) ?>"
                                    required
                                >
                            </div>

                            <div class="profile-field">
                                <label>Phone Number</label>
                                <input
                                    type="tel"
                                    name="address_phone"
                                    maxlength="20"
                                    value="<?= e($member["phone_number"] ?? "") ?>"
                                    required
                                >
                            </div>

                            <div class="profile-field full-width">
                                <label>Full Delivery Address</label>
                                <textarea
                                    name="delivery_address"
                                    rows="4"
                                    placeholder="Enter house number, street, area, city, postcode and state."
                                    required
                                ></textarea>
                            </div>

                        </div>

                        <label class="default-checkbox">
                            <input type="checkbox" name="is_default" value="1">
                            Set as my default delivery address
                        </label>

                        <button type="submit" class="profile-primary-btn">
                            Save New Address
                        </button>

                    </form>

                </details>

            </section>

        </main>

    </div>

</div>

<?php require "../includes/footer.php"; ?>
