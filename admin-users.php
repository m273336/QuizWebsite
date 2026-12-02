<?php
// MID Quiz - Administrator Account Management
//This entire file is from chatgpt. 
//was entirely unsure how to get the functionality we wanted without help from AI

require_once __DIR__ . "/auth.php";

// Only administrators can access this page.
midQuizRequireRole(["admin"], "redirect");

$databaseFile = __DIR__ . "/user_database.txt";
$header = "Name\tUsername\tEmail\tPasswordHash\tRole\tStatus";

// Escape text before displaying it.
function escape($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

// Read accounts.
if (!file_exists($databaseFile)) {
    exit("User database could not be found.");
}

$lines = file($databaseFile, FILE_IGNORE_NEW_LINES);

if ($lines === false) {
    exit("Could not read user database.");
}

$accounts = [];

foreach ($lines as $index => $line) {
    if ($index === 0 || trim($line) === "") {
        continue;
    }

    $fields = explode("\t", $line);

    if (count($fields) === 6) {
        $accounts[] = $fields;
    }
}

// Handle account changes.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = $_POST["username"] ?? "";
    $action = $_POST["action"] ?? "";

    $accountIndex = -1;

    foreach ($accounts as $index => $account) {
        if ($account[1] === $username) {
            $accountIndex = $index;
            break;
        }
    }

    if ($accountIndex === -1) {
        exit("Account not found.");
    }

    // Do not allow administrators to change their own account.
    if ($username === $_SESSION["user_id"]) {
        exit("You cannot change your own account.");
    }

    if ($action === "role") {

        $newRole = $_POST["new_role"] ?? "";

        if (!in_array($newRole, ["student", "teacher", "admin"], true)) {
            exit("Invalid role.");
        }

        $accounts[$accountIndex][4] = $newRole;

    } elseif ($action === "status") {

        $newStatus = $_POST["new_status"] ?? "";

        if (!in_array($newStatus, ["active", "disabled"], true)) {
            exit("Invalid status.");
        }

        $accounts[$accountIndex][5] = $newStatus;

    } else {
        exit("Invalid action.");
    }

    // Make sure at least one active administrator remains.
    $activeAdmins = 0;

    foreach ($accounts as $account) {
        if ($account[4] === "admin" && $account[5] === "active") {
            $activeAdmins++;
        }
    }

    if ($activeAdmins === 0) {
        exit("You cannot remove or disable the last active administrator.");
    }

    // Save updated accounts.
    $newLines = [$header];

    foreach ($accounts as $account) {
        $newLines[] = implode("\t", $account);
    }

    $saved = file_put_contents(
        $databaseFile,
        implode(PHP_EOL, $newLines) . PHP_EOL,
        LOCK_EX
    );

    if ($saved === false) {
        exit("Could not save account changes.");
    }

    header("Location: admin-users.php?updated=1");
    exit;
}

// Search accounts.
$search = trim($_GET["q"] ?? "");

if ($search !== "") {
    $accounts = array_filter($accounts, function ($account) use ($search) {
        return stripos($account[0], $search) !== false
            || stripos($account[1], $search) !== false
            || stripos($account[2], $search) !== false;
    });
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MID Quiz - Manage Accounts</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="page">
        <header>
            <h1>MID Quiz - Administrator</h1>
        </header>

        <main>
            <section>
            <h2>Manage Accounts</h2>

            <p>
                <a href="admin_dashboard.php">Back to Administrator Dashboard</a>
            </p>

            <?php if (isset($_GET["updated"])): ?>
                <p role="status">Account successfully updated.</p>
            <?php endif; ?>

            <!-- Search -->
            <form method="GET">
                <label for="account-search">Search Accounts:</label>
                <div>
                    <input
                        type="text"
                        name="q"
                        id="account-search"
                        placeholder="Search by name, username, or email"
                        value="<?php echo escape($search); ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                    <a href="admin-users.php">
                        Clear
                    </a>
                </div>
            </form>

            </section>

            <section>
            <h2>Account List</h2>
            <div style="overflow-x: auto;">

                <table style="width: 100%; overflow-wrap: anywhere;">

                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($accounts)): ?>
                            <tr>
                                <td colspan="6">No accounts found.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($accounts as $account): ?>

                            <tr>
                                <td><?php echo escape($account[0]); ?></td>
                                <td><?php echo escape($account[1]); ?></td>
                                <td><?php echo escape($account[2]); ?></td>

                                <td>
                                    <?php if ($account[1] === $_SESSION["user_id"]): ?>

                                        <?php echo escape($account[4]); ?>

                                    <?php else: ?>

                                        <form method="POST">

                                            <input type="hidden" name="username"
                                                value="<?php echo escape($account[1]); ?>">

                                            <input type="hidden" name="action" value="role">

                                            <select name="new_role">

                                                <option value="student"
                                                    <?php echo $account[4] === "student" ? "selected" : ""; ?>>
                                                    Student
                                                </option>

                                                <option value="teacher"
                                                    <?php echo $account[4] === "teacher" ? "selected" : ""; ?>>
                                                    Teacher
                                                </option>

                                                <option value="admin"
                                                    <?php echo $account[4] === "admin" ? "selected" : ""; ?>>
                                                    Admin
                                                </option>

                                            </select>

                                            <button type="submit">
                                                Save
                                            </button>

                                        </form>

                                    <?php endif; ?>
                                </td>

                                <td><?php echo escape($account[5]); ?></td>

                                <td>

                                    <?php if ($account[1] !== $_SESSION["user_id"]): ?>

                                        <form method="POST">

                                            <input type="hidden" name="username"
                                                value="<?php echo escape($account[1]); ?>">

                                            <input type="hidden" name="action" value="status">

                                            <?php if ($account[5] === "active"): ?>

                                                <input type="hidden" name="new_status" value="disabled">

                                                <button type="submit">
                                                    Disable
                                                </button>

                                            <?php else: ?>

                                                <input type="hidden" name="new_status" value="active">

                                                <button type="submit">
                                                    Enable
                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    <?php else: ?>

                                        Current Account

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            </section>
        </main>

        <footer>
            <p>MID Quiz - Administrator Portal</p>
        </footer>
    </div>

</body>
</html>