<?php
if (empty($_COOKIE['site_verified'])) {
    $next = $_SERVER['REQUEST_URI'];
    header('Location: /verify.php?next=' . urlencode($next));
    exit;
}
