<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $r = $db->query("SELECT p.*, COUNT(m.member_id) memberCount
                     FROM plans p
                     LEFT JOIN members m ON m.plan_id=p.plan_id
                     WHERE p.is_active=1
                     GROUP BY p.plan_id
                     ORDER BY p.created_at DESC");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
} elseif ($method === 'POST') {
    $d    = json_decode(file_get_contents('php://input'), true);
    $name = $db->real_escape_string($d['name'] ?? '');
    $dur  = (int)($d['durationMonths'] ?? 0);
    $price= (float)($d['price'] ?? 0);
    $desc = $db->real_escape_string($d['description'] ?? '');

    if (!$name || $dur <= 0 || $price < 0) {
        http_response_code(400); echo json_encode(['error'=>'Invalid input']); exit;
    }
    $sql = "INSERT INTO plans (name,durationMonths,price,description) VALUES ('$name',$dur,$price,'$desc')";
    if ($db->query($sql)) {
        echo json_encode(['success' => true, 'plan_id' => $db->insert_id]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    // Soft delete
    if ($db->query("UPDATE plans SET is_active=0 WHERE plan_id=$id")) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
}
$db->close();
?>
