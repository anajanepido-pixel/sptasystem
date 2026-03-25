<?php
$db = getDB();
$msg = $err = '';

//user
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $uid = $_GET['toggle'];
    $s = $db->prepare("UPDATE users SET is_active=!is_active WHERE user_id=? AND role!='admin'");
    $s->bind_param('i', $uid);
    $s->execute();
    $s->close();
    logAudit('TOGGLE_USER', 'users', $uid);
    $msg = 'User status updated.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $uid = (int)$_POST['user_id'];
    $role = $_POST['role'];
    if (in_array($role, ['staff', 'spta_officer', 'parent'])) {
        $s = $db->prepare("UPDATE users SET role=? WHERE user_id=? AND role!='admin'");
        $s->bind_param('si', $role, $uid);
        $s->execute();
        $s->close();
        $msg = 'Role updated.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $fn = trim($_POST['first_name'] ?? '');
    $ln = trim($_POST['last_name'] ?? '');
    $em = trim($_POST['email'] ?? '');
    $pw = trim($_POST['password'] ?? '');
    $rl = $_POST['role'] ?? '';
    if ($fn && $ln && $em && $pw && in_array($rl, ['staff', 'spta_officer', 'parent'])) {
        $chk = $db->prepare("SELECT user_id FROM users WHERE email=?");
        $chk->bind_param('s', $em);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) $err = 'Email already exists.';
        else {
            $hash = password_hash($pw, PASSWORD_BCRYPT);
            $s = $db->prepare("INSERT INTO users(first_name,last_name,email,password,role,is_verified,is_active)VALUES(?,?,?,?,?,1,1)");
            $s->bind_param('sssss', $fn, $ln, $em, $hash, $rl);
            if ($s->execute()) {
                logAudit('ADD_USER', 'users', $s->insert_id);
                $msg = 'User added successfully!';
            } else $err = 'Failed to add user.';
            $s->close();
        }
        $chk->close();
    } else $err = 'Fill in all required fields.';
}
$search = trim($_GET['search'] ?? '');
$filter = $_GET['role'] ?? '';
$sql = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = '';
if ($search) {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
    $types .= 'sss';
}
if ($filter) {
    $sql .= " AND role=?";
    $params[] = $filter;
    $types .= 's';
}
$sql .= " ORDER BY created_at DESC";
$s = $db->prepare($sql);
if ($params) $s->bind_param($types, ...$params);
$s->execute();
$users = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$s->close();
//student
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

//report
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$sf = $_GET['status'] ?? '';
$where = "WHERE MONTH(p.payment_date)=? AND YEAR(p.payment_date)=?";
$p = [$month, $year];
$t = 'ii';
if ($sf) {
    $where .= " AND p.status=?";
    $p[] = $sf;
    $t .= 's';
}
$s = $db->prepare("SELECT COUNT(*) c,COALESCE(SUM(p.amount_paid),0) total FROM payments p $where AND p.status='paid'");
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

//settings

// Add School Year
if (isset($_POST['add_sy'])) {
    $label = trim($_POST['sy_label'] ?? '');
    if ($label) {
        $s = $db->prepare("INSERT INTO school_years (sy_label, is_active) VALUES (?, 0)");
        $s->bind_param('s', $label);
        $s->execute();
        $s->close();
        $msg = 'School year added!';
    } else $err = 'School year label is required.';
}

// Set Active School Year
if (isset($_POST['set_active_sy'])) {
    $syid = (int)$_POST['sy_id'];
    $db->query("UPDATE school_years SET is_active=0");
    $s = $db->prepare("UPDATE school_years SET is_active=1 WHERE sy_id=?");
    $s->bind_param('i', $syid);
    $s->execute();
    $s->close();
    $msg = 'Active school year updated!';
}

// Delete School Year
if (isset($_GET['delete_sy'])) {
    $syid = (int)$_GET['delete_sy'];
    $chk = $db->prepare("SELECT COUNT(*) c FROM payment_requirements WHERE sy_id=?");
    $chk->bind_param('i', $syid);
    $chk->execute();
    $cnt = $chk->get_result()->fetch_assoc()['c'];
    $chk->close();
    if ($cnt > 0) $err = 'Cannot delete: school year has payment requirements.';
    else {
        $s = $db->prepare("DELETE FROM school_years WHERE sy_id=? AND is_active=0");
        $s->bind_param('i', $syid);
        $s->execute();
        $s->close();
        $msg = 'School year deleted.';
    }
}

// Add Payment Category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['category_name'] ?? '');
    $desc = trim($_POST['description']   ?? '');
    $mgby = $_POST['managed_by'] ?? 'staff';
    if ($name && in_array($mgby, ['staff', 'spta_officer'])) {
        $s = $db->prepare("INSERT INTO payment_categories (category_name, description, managed_by) VALUES (?,?,?)");
        $s->bind_param('sss', $name, $desc, $mgby);
        $s->execute();
        $s->close();
        $msg = 'Category added!';
    } else $err = 'Category name is required.';
}

// Delete Payment Category
if (isset($_GET['delete_cat'])) {
    $cid = (int)$_GET['delete_cat'];
    $chk = $db->prepare("SELECT COUNT(*) c FROM payment_requirements WHERE category_id=?");
    $chk->bind_param('i', $cid);
    $chk->execute();
    $cnt = $chk->get_result()->fetch_assoc()['c'];
    $chk->close();
    if ($cnt > 0) $err = 'Cannot delete: category has payment requirements.';
    else {
        $s = $db->prepare("DELETE FROM payment_categories WHERE category_id=?");
        $s->bind_param('i', $cid);
        $s->execute();
        $s->close();
        $msg = 'Category deleted.';
    }
}

// Add Payment Requirement
if (isset($_POST['add_requirement'])) {
    $cid  = (int)$_POST['category_id'];
    $syid = (int)$_POST['sy_id'];
    $amt  = (float)$_POST['amount'];
    $desc = trim($_POST['req_description'] ?? '');
    if ($cid && $syid && $amt > 0) {
        // Check duplicate
        $chk = $db->prepare("SELECT COUNT(*) c FROM payment_requirements WHERE category_id=? AND sy_id=?");
        $chk->bind_param('ii', $cid, $syid);
        $chk->execute();
        $cnt = $chk->get_result()->fetch_assoc()['c'];
        $chk->close();
        if ($cnt > 0) $err = 'A requirement for this category and school year already exists.';
        else {
            $s = $db->prepare("INSERT INTO payment_requirements (category_id, sy_id, amount, description) VALUES (?,?,?,?)");
            $s->bind_param('iids', $cid, $syid, $amt, $desc);
            $s->execute();
            $s->close();
            $msg = 'Payment requirement added!';
        }
    } else $err = 'Fill in all required fields with a valid amount.';
}

// Delete Payment Requirement
if (isset($_GET['delete_req'])) {
    $rid = (int)$_GET['delete_req'];
    $chk = $db->prepare("SELECT COUNT(*) c FROM payments WHERE requirement_id=?");
    $chk->bind_param('i', $rid);
    $chk->execute();
    $cnt = $chk->get_result()->fetch_assoc()['c'];
    $chk->close();
    if ($cnt > 0) $err = 'Cannot delete: requirement has existing payment records.';
    else {
        $s = $db->prepare("DELETE FROM payment_requirements WHERE requirement_id=?");
        $s->bind_param('i', $rid);
        $s->execute();
        $s->close();
        $msg = 'Requirement deleted.';
    }
}

// ── Fetch data ─────────────────────────────────────────────
$school_years = $db->query("SELECT * FROM school_years ORDER BY sy_id DESC")->fetch_all(MYSQLI_ASSOC);
$categories   = $db->query("SELECT * FROM payment_categories ORDER BY managed_by, category_name")->fetch_all(MYSQLI_ASSOC);
$requirements = $db->query("
    SELECT pr.*, pc.category_name, pc.managed_by, sy.sy_label
    FROM payment_requirements pr
    JOIN payment_categories pc ON pr.category_id = pc.category_id
    JOIN school_years sy ON pr.sy_id = sy.sy_id
    ORDER BY sy.sy_id DESC, pc.category_name
")->fetch_all(MYSQLI_ASSOC);
$active_sy = $db->query("SELECT * FROM school_years WHERE is_active=1 LIMIT 1")->fetch_assoc();
