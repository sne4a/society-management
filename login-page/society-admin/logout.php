<?php
session_start();

unset(
    $_SESSION['user_id'],
    $_SESSION['role'],
    $_SESSION['name']
);

session_regenerate_id(true);

header("Location: ../index.php");
exit;
?>