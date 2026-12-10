<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/api/api.php') {
    require __DIR__ . '/api.php';
    return true;
}
return false;