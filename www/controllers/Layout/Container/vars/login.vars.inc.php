<?php
$userLoginController = new \Controllers\User\Login();

// Try to login
try {
    if (!empty($_POST['username']) and !empty($_POST['password'])) {
        $userLoginController->login($_POST['username'], $_POST['password'], !empty($_POST['remember']));
    }
} catch (Exception $e) {
    // Generic error message, or the too many attempts message
    $loginError = htmlspecialchars($e->getMessage());
}
