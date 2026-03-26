<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $username = $db->real_escape_string(trim($d['username'] ?? ''));
    $password = trim($d['password'] ?? '');

    $r = $db->query("SELECT * FROM users WHERE username='$username' AND is_active=1");
    if ($r && $r->num_rows === 1) {
        $user = $r->fetch_assoc();
        // Support plain-text passwords (dev) or hashed
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            echo json_encode(['success' => true, 'username' => $user['username'], 'role' => $user['role']]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }
}
$db->close();
?>
