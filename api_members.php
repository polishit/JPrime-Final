<?php
require_once 'config.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = isset($_GET['search']) ? $db->real_escape_string(trim($_GET['search'])) : '';
    $status = isset($_GET['status']) ? $db->real_escape_string(trim($_GET['status'])) : '';
    $where  = [];
    if ($search) $where[] = "(m.fullName LIKE '%$search%' OR m.email LIKE '%$search%' OR m.phone LIKE '%$search%')";
    if ($status && $status !== 'all') $where[] = "m.status='$status'";
    $wClause = $where ? 'WHERE '.implode(' AND ', $where) : '';

    $sql = "SELECT m.*, p.name planName,
            GROUP_CONCAT(DISTINCT t.fullName ORDER BY t.fullName SEPARATOR ', ') trainerNames
            FROM members m
            LEFT JOIN plans p ON p.plan_id = m.plan_id
            LEFT JOIN trainerAssignments ta ON ta.member_id = m.member_id
            LEFT JOIN trainers t ON t.trainer_id = ta.trainer_id
            $wClause
            GROUP BY m.member_id
            ORDER BY m.created_at DESC";
    $r = $db->query($sql);
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);

} elseif ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    // Compute expiry from joinDate + plan duration
    $joinDate   = $db->real_escape_string($d['joinDate']);
    $planId     = (int)($d['plan_id'] ?? 0);
    $trainerId  = (int)($d['trainer_id'] ?? 0);
    $expiryDate = $joinDate; // fallback
    if ($planId) {
        $pr = $db->query("SELECT durationMonths FROM plans WHERE plan_id=$planId");
        if ($pr && $pr->num_rows) {
            $months = (int)$pr->fetch_assoc()['durationMonths'];
            $expiryDate = date('Y-m-d', strtotime("+$months months", strtotime($joinDate)));
        }
    }
    $fn   = $db->real_escape_string($d['fullName'] ?? '');
    $gen  = $db->real_escape_string($d['gender'] ?? '');
    $dob  = $db->real_escape_string($d['dob'] ?? null);
    $ph   = $db->real_escape_string($d['phone'] ?? '');
    $em   = $db->real_escape_string($d['email'] ?? '');
    $addr = $db->real_escape_string($d['address'] ?? '');
    $dobVal = $dob ? "'$dob'" : 'NULL';
    $phVal  = $ph  ? "'$ph'"  : 'NULL';
    $emVal  = $em  ? "'$em'"  : 'NULL';

    $sql = "INSERT INTO members (fullName,gender,dob,phone,email,address,plan_id,joinDate,expiryDate,status)
            VALUES ('$fn','$gen',$dobVal,$phVal,$emVal,'$addr'," . ($planId ?: 'NULL') . ",'$joinDate','$expiryDate','active')";
    if ($db->query($sql)) {
        $memberId = $db->insert_id;
        if ($trainerId) {
            $db->query("INSERT INTO trainerAssignments (member_id,trainer_id,assignedDate) VALUES ($memberId,$trainerId,'$joinDate')");
        }
        echo json_encode(['success' => true, 'member_id' => $memberId]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }

} elseif ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($d['member_id'] ?? 0);
    $planId    = (int)($d['plan_id'] ?? 0);
    $trainerId = (int)($d['trainer_id'] ?? 0);
    $joinDate  = $db->real_escape_string($d['joinDate'] ?? date('Y-m-d'));
    $expiryDate = $joinDate;
    if ($planId) {
        $pr = $db->query("SELECT durationMonths FROM plans WHERE plan_id=$planId");
        if ($pr && $pr->num_rows) {
            $months = (int)$pr->fetch_assoc()['durationMonths'];
            $expiryDate = date('Y-m-d', strtotime("+$months months", strtotime($joinDate)));
        }
    }
    $fn     = $db->real_escape_string($d['fullName'] ?? '');
    $gen    = $db->real_escape_string($d['gender'] ?? '');
    $dob    = $db->real_escape_string($d['dob'] ?? '');
    $ph     = $db->real_escape_string($d['phone'] ?? '');
    $em     = $db->real_escape_string($d['email'] ?? '');
    $addr   = $db->real_escape_string($d['address'] ?? '');
    $status = $db->real_escape_string($d['status'] ?? 'active');
    $dobVal = $dob ? "'$dob'" : 'NULL';
    $phVal  = $ph  ? "'$ph'"  : 'NULL';
    $emVal  = $em  ? "'$em'"  : 'NULL';

    $sql = "UPDATE members SET fullName='$fn',gender='$gen',dob=$dobVal,phone=$phVal,email=$emVal,
            address='$addr',plan_id=" . ($planId ?: 'NULL') . ",joinDate='$joinDate',
            expiryDate='$expiryDate',status='$status' WHERE member_id=$id";
    if ($db->query($sql)) {
        // Update trainer assignment
        $db->query("DELETE FROM trainerAssignments WHERE member_id=$id");
        if ($trainerId) {
            $db->query("INSERT INTO trainerAssignments (member_id,trainer_id,assignedDate) VALUES ($id,$trainerId,'$joinDate')");
        }
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }

} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($db->query("DELETE FROM members WHERE member_id=$id")) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => $db->error]);
    }
}
$db->close();
?>
