<?php
require_once __DIR__ . "/auth.php";
midQuizRequireRole(["admin"], "redirect");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MID Quiz - Administrator Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="page">
        <header>
            <h1>MID Quiz - Administrator</h1>
        </header>

        <main>
            <h2>Welcome, Administrator!</h2>
            <p>Manage user accounts and permissions from this page.</p>

            <section>
                <h2>User Management</h2>
                <p><a href="admin-users.php">View and Manage Accounts</a></p>
            </section>

        </main>

        <footer>
            <form action="logout.php" method="post">
                <input type="hidden" name="csrf_token" id="csrf_token">
                <button type="submit">Log out</button>
            </form>
        </footer>
    </div>

    <script>
        // Retrieve CSRF token for logout. froom chat gpt
        fetch("csrf-token.php", {
            credentials: "same-origin"
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("Could not get CSRF token.");
            }
            return response.json();
        })
        .then(data => {
            document.getElementById("csrf_token").value = data.csrf_token;
        })
        .catch(error => {
            console.error("Could not get CSRF token:", error);
        });

        // Prevent logout before token loads.
        document.querySelector("form[action='logout.php']").addEventListener("submit", function(event) {
            if (!document.getElementById("csrf_token").value) {
                event.preventDefault();
                alert("Please wait for the security token to load.");
            }
        });
    </script>
</body>
</html>