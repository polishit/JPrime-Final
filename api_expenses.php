<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['total'])) {
        $r = $db->query("SELECT COALESCE(SUM(amount),0) total FROM expenses");
        echo json_encode(['total' => (float)$r->fetch_assoc()['total']]);
    } else {
        $r = $db->query("SELECT * FROM expenses ORDER BY expenseDate DESC, expenses_id DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
    }
} elseif ($method === 'POST') {
    $d      = json_decode(file_get_contents('php://input'), true);
    $type   = $db->real_escape_string($d['type'] ?? '');
    $amount = (float)($d['amount'] ?? 0);
    $date   = $db->real_escape_string($d['expenseDate'] ?? date('Y-m-d'));
    $notes  = $db->real_escape_string($d['notes'] ?? '');

    if (!$type || $amount <= 0) {
        http_response_code(400); echo json_encode(['error'=>'Invalid input']); exit;
    }
    $sql = "INSERT INTO expenses (type,amount,expenseDate,notes) VALUES ('$type',$amount,'$date','$notes')";
    if ($db->query($sql)) {
        echo json_encode(['success' => true, 'expenses_id' => $db->insert_id]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($db->query("DELETE FROM expenses WHERE expenses_id=$id")) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
}
$db->close();
?>
