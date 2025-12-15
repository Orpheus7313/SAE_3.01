<?php
session_start();
header('Content-Type: application/json');
if (isset($_SESSION['flash_message'])) {
    unset($_SESSION['flash_message']);
}
echo json_encode(['ok' => true]);

