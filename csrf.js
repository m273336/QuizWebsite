// Populate a per-session CSRF token before permitting form submission.
document.addEventListener("DOMContentLoaded", async () => {
    const forms = [...document.querySelectorAll('form[method="post"], form[method="POST"]')];
    if (forms.length === 0) return;
    const buttons = forms.flatMap(form => [...form.querySelectorAll('button[type="submit"], input[type="submit"]')]);
    buttons.forEach(button => button.disabled = true);
    try {
        const response = await fetch("csrf-token.php", {
            credentials: "same-origin",
            cache: "no-store"
        });
        const data = await response.json();
        if (!response.ok || typeof data.csrf_token !== "string") {
            throw new Error("Unable to initialize form protection.");
        }
        for (const form of forms) {
            const token = document.createElement("input");
            token.type = "hidden";
            token.name = "csrf_token";
            token.value = data.csrf_token;
            form.appendChild(token);
        }
        buttons.forEach(button => button.disabled = false);
    } catch (error) {
        const message = document.createElement("p");
        message.setAttribute("role", "alert");
        message.textContent = "Could not load the form. Reload the page to try again.";
        forms[0].parentNode.insertBefore(message, forms[0]);
    }
});
