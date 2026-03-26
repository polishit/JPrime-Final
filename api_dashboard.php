<?php
require_once 'config.php';
$db = getDB();
$year = date('Y');

// Stat cards
$total    = $db->query("SELECT COUNT(*) c FROM members")->fetch_assoc()['c'];
$active   = $db->query("SELECT COUNT(*) c FROM members WHERE status='active'")->fetch_assoc()['c'];
$expired  = $db->query("SELECT COUNT(*) c FROM members WHERE status='expired'")->fetch_assoc()['c'];
$frozen   = $db->query("SELECT COUNT(*) c FROM members WHERE status='frozen'")->fetch_assoc()['c'];
$todayCI  = $db->query("SELECT COUNT(*) c FROM attendance WHERE DATE(checkIn)=CURDATE()")->fetch_assoc()['c'];
$trainers = $db->query("SELECT COUNT(*) c FROM trainers WHERE is_active=1")->fetch_assoc()['c'];
$income   = $db->query("SELECT COALESCE(SUM(amount),0) s FROM payments")->fetch_assoc()['s'];
$expenses = $db->query("SELECT COALESCE(SUM(amount),0) s FROM expenses")->fetch_assoc()['s'];
$profit   = $income - $expenses;

// Monthly income vs expenses for current year (12 months)
$monthly = [];
for ($m = 1; $m <= 12; $m++) {
    $res1 = $db->query("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE YEAR(paymentDate)=$year AND MONTH(paymentDate)=$m");
    $res2 = $db->query("SELECT COALESCE(SUM(amount),0) s FROM expenses WHERE YEAR(expenseDate)=$year AND MONTH(expenseDate)=$m");
    $monthly[] = [
        'month' => date('M', mktime(0,0,0,$m,1)),
        'income' => (float)$res1->fetch_assoc()['s'],
        'expenses' => (float)$res2->fetch_assoc()['s'],
    ];
}

// Plan distribution
$planDist = [];
$r = $db->query("SELECT p.name, COUNT(m.member_id) cnt FROM plans p LEFT JOIN members m ON m.plan_id=p.plan_id GROUP BY p.plan_id ORDER BY p.plan_id");
while ($row = $r->fetch_assoc()) $planDist[] = $row;

// Recent payments (last 10)
$recentPay = [];
$r = $db->query("SELECT m.fullName, p.name planName, py.amount, py.paymentMode, py.paymentDate FROM payments py JOIN members m ON m.member_id=py.member_id JOIN plans p ON p.plan_id=py.plan_id ORDER BY py.paymentDate DESC, py.payments_id DESC LIMIT 10");
while ($row = $r->fetch_assoc()) $recentPay[] = $row;

echo json_encode([
    'stats' => compact('total','active','expired','frozen','todayCI','trainers','income','expenses','profit'),
    'monthly' => $monthly,
    'planDist' => $planDist,
    'recentPayments' => $recentPay,
]);
$db->close();
?>
