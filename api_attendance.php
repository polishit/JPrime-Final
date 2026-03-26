<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Active members list for dropdown
    if (isset($_GET['active_members'])) {
        $r = $db->query("SELECT member_id, fullName FROM members WHERE status='active' ORDER BY fullName");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
    } else {
        // Today's attendance
        $r = $db->query("SELECT a.attendance_id, m.fullName, a.checkIn 
                         FROM attendance a 
                         JOIN members m ON m.member_id=a.member_id 
                         WHERE DATE(a.checkIn)=CURDATE() 
                         ORDER BY a.checkIn DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
    }
} elseif ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $memberId = (int)($d['member_id'] ?? 0);
    if (!$memberId) { http_response_code(400); echo json_encode(['error'=>'No member selected']); exit; }

    // Check already checked in today
    $chk = $db->query("SELECT attendance_id FROM attendance WHERE member_id=$memberId AND DATE(checkIn)=CURDATE()");
    if ($chk->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Member already checked in today']);
        exit;
    }
    if ($db->query("INSERT INTO attendance (member_id) VALUES ($memberId)")) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
}
$db->close();
?>
