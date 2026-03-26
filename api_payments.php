<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['total'])) {
        $r = $db->query("SELECT COALESCE(SUM(amount),0) total FROM payments");
        echo json_encode(['total' => (float)$r->fetch_assoc()['total']]);
    } else {
        $r = $db->query("SELECT py.payments_id, m.fullName, p.name planName, py.amount, py.paymentMode, py.paymentDate, py.remarks
                         FROM payments py
                         JOIN members m ON m.member_id=py.member_id
                         JOIN plans p ON p.plan_id=py.plan_id
                         ORDER BY py.paymentDate DESC, py.payments_id DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
    }
} elseif ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $memberId = (int)($d['member_id'] ?? 0);
    $planId   = (int)($d['plan_id'] ?? 0);
    $amount   = (float)($d['amount'] ?? 0);
    $mode     = $db->real_escape_string($d['paymentMode'] ?? 'Cash');
    $date     = $db->real_escape_string($d['paymentDate'] ?? date('Y-m-d'));
    $remarks  = $db->real_escape_string($d['remarks'] ?? '');

    if (!$memberId || !$planId || $amount <= 0) {
        http_response_code(400); echo json_encode(['error'=>'Invalid input']); exit;
    }
    $sql = "INSERT INTO payments (member_id,plan_id,amount,paymentDate,paymentMode,remarks)
            VALUES ($memberId,$planId,$amount,'$date','$mode','$remarks')";
    if ($db->query($sql)) {
        echo json_encode(['success' => true, 'payment_id' => $db->insert_id]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
}
$db->close();
?>
