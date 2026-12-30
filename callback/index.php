
<?php
// Display Etsy authorization code and state
if (isset($_GET['code'])) {
    $code = htmlspecialchars($_GET['code'], ENT_QUOTES, 'UTF-8');
    echo '
    <div style="margin-bottom: 15px;">
        <label>Authorization Code:</label><br>
        <input type="password" id="authCode" value="' . $code . '" readonly>
        <button type="button" onclick="toggleVisibility(\'authCode\', this)">Show</button>
        <button type="button" onclick="copyValue(\'authCode\')">Copy</button>
    </div>';
} else {
    echo "No authorization code found.";
}

if (isset($_GET['state'])) {
    $state = htmlspecialchars($_GET['state'], ENT_QUOTES, 'UTF-8');
    echo '
    <div style="margin-bottom: 15px;">
        <label>State:</label><br>
        <input type="password" id="stateValue" value="' . $state . '" readonly>
        <button type="button" onclick="toggleVisibility(\'stateValue\', this)">Show</button>
        <button type="button" onclick="copyValue(\'stateValue\')">Copy</button>
    </div>';
}
?>

<script>
function toggleVisibility(id, button) {
    const field = document.getElementById(id);

    if (field.type === "password") {
        field.type = "text";
        button.textContent = "Hide";
    } else {
        field.type = "password";
        button.textContent = "Show";
    }
}

function copyValue(id) {
    const field = document.getElementById(id);

    navigator.clipboard.writeText(field.value)
        .then(() => alert("Copied to clipboard!"))
        .catch(() => alert("Unable to copy. Please copy manually."));
}
</script>