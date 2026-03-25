<?php
$db = getDB();
$role = $_SESSION['role'];
$uid  = $_SESSION['user_id'];
$msg = $err = '';
$year = $_GET['year'] ?? date('Y');
$sf = $_GET['status'] ?? '';

//students

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $fn = trim($_POST['first_name'] ?? '');
    $mn = trim($_POST['middle_name'] ?? '');
    $ln = trim($_POST['last_name'] ?? '');
    $lrn = trim($_POST['lrn'] ?? '') ?: null;
    $gender = $_POST['gender'] ?? '';
    $gid = (int)($_POST['grade_id'] ?? 0);
    $sy = (int)($_POST['sy_id'] ?? 0);
    if ($fn && $ln && $gender && $gid && $sy) {
        $s = $db->prepare("INSERT INTO students(first_name,middle_name,last_name,lrn,gender,grade_id,sy_id)VALUES(?,?,?,?,?,?,?)");
        $s->bind_param('sssssii', $fn, $mn, $ln, $lrn, $gender, $gid, $sy);
        if ($s->execute()) {
            logAudit('ADD_STUDENT', 'students', $s->insert_id);
            $msg = 'Student added!';
        } else $err = 'Failed to add student.';
        $s->close();
    } else $err = 'Fill in all required fields.';
}
$grades = $db->query("SELECT * FROM grade_levels ORDER BY grade_id")->fetch_all(MYSQLI_ASSOC);
$syears = $db->query("SELECT * FROM school_years ORDER BY sy_id DESC")->fetch_all(MYSQLI_ASSOC);
$search = trim($_GET['search'] ?? '');
$gf = (int)($_GET['grade'] ?? 0);
$sql = "SELECT s.*,g.grade_name,sy.sy_label FROM students s JOIN grade_levels g ON s.grade_id=g.grade_id JOIN school_years sy ON s.sy_id=sy.sy_id WHERE s.is_active=1";
$p = [];
$t = '';
if ($search) {
    $sql .= " AND(s.first_name LIKE? OR s.last_name LIKE? OR s.lrn LIKE?)";
    $lk = "%$search%";
    $p = [$lk, $lk, $lk];
    $t = 'sss';
}
if ($gf) {
    $sql .= " AND s.grade_id=?";
    $p[] = $gf;
    $t .= 'i';
}
$sql .= " ORDER BY g.grade_id,s.last_name";
$s = $db->prepare($sql);
if ($p) $s->bind_param($t, ...$p);
$s->execute();
$students = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$s->close();

//payments

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $sid  = (int)$_POST['student_id'];
    $rid  = (int)$_POST['requirement_id'];
    $amt  = (float)$_POST['amount_paid'];
    $date = $_POST['payment_date'];
    $meth = $_POST['payment_method'];
    $ref  = trim($_POST['reference_no'] ?? '') ?: null;
    $rem  = trim($_POST['remarks'] ?? '') ?: null;
    $stat = $_POST['status'];
    $proof = null;
    if (!empty($_FILES['proof_image']['name'])) {
        $ext = $_FILES['proof_image']['name'];
        $ext = pathinfo($ext, PATHINFO_EXTENSION);
        $fname = 'proof_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $dest = $_SERVER['DOCUMENT_ROOT'] . '/spta-system/assets/uploads/' . $fname;
        if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $dest)) $proof = $fname;
    }
    $s = $db->prepare("INSERT INTO payments(student_id,requirement_id,amount_paid,payment_method,payment_date,status,reference_no,proof_image,remarks,recorded_by)VALUES(?,?,?,?,?,?,?,?,?,?)");
    $s->bind_param('iidssssssi', $sid, $rid, $amt, $meth, $date, $stat, $ref, $proof, $rem, $uid);
    if ($s->execute()) {
        $pid = $s->insert_id;
        if (in_array($stat, ['paid', 'partial'])) {
            $rno = 'SPTA-' . date('Y') . '-' . str_pad($pid, 5, '0', STR_PAD_LEFT);
            $sr = $db->prepare("SELECT CONCAT(first_name,' ',last_name) n FROM students WHERE student_id=?");
            $sr->bind_param('i', $sid);
            $sr->execute();
            $it = $sr->get_result()->fetch_assoc()['n'];
            $sr->close();
            $ri = $db->prepare("INSERT INTO receipts(payment_id,receipt_no,issued_to,issued_by)VALUES(?,?,?,?)");
            $ri->bind_param('issi', $pid, $rno, $it, $uid);
            $ri->execute();
            $ri->close();
        }
        logAudit('RECORD_PAYMENT', 'payments', $pid);
        // Send email confirmation
        try {
            require_once '../config/mailer.php';
            $pq = $db->prepare("SELECT u.email,CONCAT(u.first_name,' ',u.last_name) pname FROM parent_student ps JOIN users u ON ps.parent_id=u.user_id WHERE ps.student_id=? AND u.is_active=1");
            $pq->bind_param('i', $sid);
            $pq->execute();
            $parents = $pq->get_result()->fetch_all(MYSQLI_ASSOC);
            $pq->close();
            if (!empty($parents)) {
                $pdq = $db->prepare("SELECT p.*,r.receipt_id,r.receipt_no,CONCAT(s.first_name,' ',s.last_name) student_name,pc.category_name FROM payments p JOIN students s ON p.student_id=s.student_id JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id JOIN payment_categories pc ON pr.category_id=pc.category_id LEFT JOIN receipts r ON p.payment_id=r.payment_id WHERE p.payment_id=?");
                $pdq->bind_param('i', $pid);
                $pdq->execute();
                $pd = $pdq->get_result()->fetch_assoc();
                $pdq->close();
                foreach ($parents as $par) {
                    sendPaymentConfirmationEmail($par['email'], $par['pname'], $pd);
                }
            }
        } catch (Exception $e) {
            error_log('Email err:' . $e->getMessage());
        }
        $msg = 'Payment recorded successfully!';
    } else $err = 'Failed: ' . $db->error;
    $s->close();
}

$students = $db->query("SELECT student_id,first_name,last_name FROM students WHERE is_active=1 ORDER BY last_name")->fetch_all(MYSQLI_ASSOC);
$cat_filter = ($role === 'spta_officer') ? "AND pc.managed_by='spta_officer'" : "AND pc.managed_by='staff'";
$reqs = $db->query("SELECT pr.requirement_id,pr.amount,pc.category_name,sy.sy_label FROM payment_requirements pr JOIN payment_categories pc ON pr.category_id=pc.category_id JOIN school_years sy ON pr.sy_id=sy.sy_id WHERE sy.is_active=1 $cat_filter ORDER BY pc.category_name")->fetch_all(MYSQLI_ASSOC);

$sf = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$sql = "SELECT p.*,CONCAT(s.first_name,' ',s.last_name) sname,g.grade_name,pc.category_name,r.receipt_id,r.receipt_no,CONCAT(u.first_name,' ',u.last_name) rby FROM payments p JOIN students s ON p.student_id=s.student_id JOIN grade_levels g ON s.grade_id=g.grade_id JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id JOIN payment_categories pc ON pr.category_id=pc.category_id JOIN users u ON p.recorded_by=u.user_id LEFT JOIN receipts r ON p.payment_id=r.payment_id WHERE 1=1 $cat_filter";
$p = [];
$t = '';
if ($search) {
    $sql .= " AND(s.first_name LIKE? OR s.last_name LIKE?)";
    $lk = "%$search%";
    $p = [$lk, $lk];
    $t = 'ss';
}
if ($sf) {
    $sql .= " AND p.status=?";
    $p[] = $sf;
    $t .= 's';
}
$sql .= " ORDER BY p.created_at DESC LIMIT 50";
$s = $db->prepare($sql);
if ($p) $s->bind_param($t, ...$p);
$s->execute();
$payments = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$s->close();
$title = ($role === 'spta_officer') ? 'SPTA Payments' : 'School Fee Payments';
$backlink = ($role === 'spta_officer') ? '/spta-system/officer/payments.php' : '/spta-system/staff/payments.php';
// reports

// Staff sees school fees only, admin sees all
$managed_filter = ($role === 'staff') ? "AND pc.managed_by='staff'" : "";

$where = "WHERE MONTH(p.payment_date)=? AND YEAR(p.payment_date)=? $managed_filter";
$p = [$month, $year];
$t = 'ii';
if ($sf) {
    $where .= " AND p.status=?";
    $p[] = $sf;
    $t .= 's';
}

$s = $db->prepare("SELECT COUNT(*) c,COALESCE(SUM(p.amount_paid),0) total FROM payments p JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id JOIN payment_categories pc ON pr.category_id=pc.category_id $where AND p.status='paid'");
$s->bind_param($t, ...$p);
$s->execute();
$sum = $s->get_result()->fetch_assoc();
$s->close();

$s = $db->prepare("SELECT p.*,CONCAT(s.first_name,' ',s.last_name) sname,g.grade_name,pc.category_name,r.receipt_no,CONCAT(u.first_name,' ',u.last_name) rby FROM payments p JOIN students s ON p.student_id=s.student_id JOIN grade_levels g ON s.grade_id=g.grade_id JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id JOIN payment_categories pc ON pr.category_id=pc.category_id JOIN users u ON p.recorded_by=u.user_id LEFT JOIN receipts r ON p.payment_id=r.payment_id $where ORDER BY p.payment_date DESC");
$s->bind_param($t, ...$p);
$s->execute();
$payments = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$s->close();

$yrs = $db->query("SELECT DISTINCT YEAR(payment_date) y FROM payments ORDER BY y DESC")->fetch_all(MYSQLI_ASSOC);
$pageTitle = ($role === 'staff') ? 'School Fee Reports' : 'Financial Reports';
