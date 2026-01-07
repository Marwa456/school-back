<?php
// public/test-server.php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

echo json_encode([
    'status' => 'success',
    'message' => 'Test server working',
    'method' => $_SERVER['REQUEST_METHOD'],
    'data' => $_POST ?: json_decode(file_get_contents('php://input'), true),
    'timestamp' => date('Y-m-d H:i:s')
]);