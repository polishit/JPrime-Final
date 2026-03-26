<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $r = $db->query("SELECT t.*, COUNT(DISTINCT ta.member_id) memberCount
                     FROM trainers t
                     LEFT JOIN trainerAssignments ta ON ta.trainer_id=t.trainer_id
                     WHERE t.is_active=1
                     GROUP BY t.trainer_id
                     ORDER BY t.created_at DESC");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
} elseif ($method === 'POST') {
    $d    = json_decode(file_get_contents('php://input'), true);
    $name = $db->real_escape_string($d['fullName'] ?? '');
    $ph   = $db->real_escape_string($d['phone'] ?? '');
    $spec = $db->real_escape_string($d['specialization'] ?? '');

    if (!$name) { http_response_code(400); echo json_encode(['error'=>'Name required']); exit; }
    $sql = "INSERT INTO trainers (fullName,phone,specialization) VALUES ('$name','$ph','$spec')";
    if ($db->query($sql)) {
        echo json_encode(['success' => true, 'trainer_id' => $db->insert_id]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($db->query("UPDATE trainers SET is_active=0 WHERE trainer_id=$id")) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
}
$db->close();
?>
