<?php
include '../model/db.php';
include '../model/auth.php';
include '../model/officerModel.php';
requireRole('staff');
$db = getDB();
$msg = $err = '';
$pageTitle = $pageTitle ?? 'Staff Dashboard';

$students = $db->query("SELECT COUNT(*) c FROM students WHERE is_active=1")->fetch_assoc()['c'];

$paid = $db->query("SELECT COUNT(*) c FROM payments p 
    JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id 
    JOIN payment_categories pc ON pr.category_id=pc.category_id 
    WHERE p.status IN('paid','partial') AND pc.managed_by='staff'")->fetch_assoc()['c'];

$total = $db->query("SELECT COALESCE(SUM(p.amount_paid),0) t FROM payments p 
    JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id 
    JOIN payment_categories pc ON pr.category_id=pc.category_id 
    WHERE p.status IN('paid','partial') AND pc.managed_by='staff'")->fetch_assoc()['t'];

// Correct unpaid: count students who have NOT fully paid each staff-managed requirement
$unpaid = $db->query("
    SELECT COUNT(*) c FROM (
        SELECT s.student_id, pr.requirement_id,
               COALESCE(SUM(p.amount_paid),0) AS paid_so_far,
               pr.amount AS required
        FROM students s
        JOIN school_years sy ON s.sy_id = sy.sy_id AND sy.is_active = 1
        JOIN payment_requirements pr ON pr.sy_id = sy.sy_id
        JOIN payment_categories pc ON pr.category_id = pc.category_id AND pc.managed_by = 'staff'
        LEFT JOIN payments p ON p.student_id = s.student_id AND p.requirement_id = pr.requirement_id
        WHERE s.is_active = 1
        GROUP BY s.student_id, pr.requirement_id, pr.amount
        HAVING paid_so_far < required
    ) x
")->fetch_assoc()['c'];

$recent = $db->query("SELECT p.payment_date,p.amount_paid,p.status,
    CONCAT(s.first_name,' ',s.last_name) sname,pc.category_name 
    FROM payments p 
    JOIN students s ON p.student_id=s.student_id 
    JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id 
    JOIN payment_categories pc ON pr.category_id=pc.category_id 
    WHERE pc.managed_by='staff' 
    ORDER BY p.created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
?>

<body>
    <div class="app-layout">
        <?php include '../nav/sidebar.php'; ?>
        <div class="main-content">
            <?php include '../nav/header.php'; ?>
            <?php $subpage = isset($_GET['subpage']) ? $_GET['subpage'] : 'dashboard'; ?>

            <?php if ($subpage == "dashboard") { ?>
                <div class="page-body">
                    <div class="page-header">
                        <h1>Staff Dashboard</h1>
                        <p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?>!</p>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon navy"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= $students ?></div>
                                <div class="label">Students</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num">&#8369;<?= number_format($total, 2) ?></div>
                                <div class="label">Collected</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon gold"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= $paid ?></div>
                                <div class="label">Paid</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= $unpaid ?></div>
                                <div class="label">Unpaid/Overdue</div>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-title">Recent Payments <a href="/spta-system/staff/payments.php" class="btn btn-outline btn-sm">View All</a></div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Category</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent)): ?><tr>
                                            <td colspan="5">
                                                <div class="empty-state">
                                                    <p>No payments yet.</p>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php else: foreach ($recent as $r): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($r['sname']) ?></strong></td>
                                                <td><?= htmlspecialchars($r['category_name']) ?></td>
                                                <td>&#8369;<?= number_format($r['amount_paid'], 2) ?></td>
                                                <td><?= date('M d, Y', strtotime($r['payment_date'])) ?></td>
                                                <td><span class="badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                                            </tr>
                                    <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php } elseif ($subpage == "students") { ?>
                <div class="page-body">
                    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div>
                            <h1>Students</h1>
                            <p>Manage student enrollment records.</p>
                        </div>
                        <button class="btn btn-primary" onclick="document.getElementById('addM').classList.add('open')">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" />
                            </svg> Add Student
                        </button>
                    </div>
                    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
                    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>
                    <div class="toolbar">
                        <div class="search-wrap">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
                                <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" />
                            </svg>
                            <input class="search-input" placeholder="Search name or LRN..." value="<?= htmlspecialchars($search) ?>" onkeyup="filterTable(this.value)" />
                        </div>
                        <select class="form-control" style="width:auto;padding:9px 14px;" onchange="window.location='?grade='+this.value">
                            <option value="">All Grades</option>
                            <?php foreach ($grades as $g): ?><option value="<?= $g['grade_id'] ?>" <?= $gf == $g['grade_id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['grade_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="card" style="padding:0;overflow:hidden;">
                        <div class="table-wrap">
                            <table id="tbl">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>LRN</th>
                                        <th>Name</th>
                                        <th>Gender</th>
                                        <th>Grade</th>
                                        <th>School Year</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($students)): ?><tr>
                                            <td colspan="6">
                                                <div class="empty-state">
                                                    <p>No students found.</p>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php else: foreach ($students as $i => $s): ?>
                                            <tr>
                                                <td style="color:#9ca3af;font-size:13px;"><?= $i + 1 ?></td>
                                                <td style="font-size:13px;color:#6b7280;"><?= htmlspecialchars($s['lrn'] ?? '—') ?></td>
                                                <td><strong><?= htmlspecialchars($s['last_name'] . ', ' . $s['first_name'] . ($s['middle_name'] ? ' ' . $s['middle_name'] : '')) ?></strong></td>
                                                <td><?= ucfirst($s['gender']) ?></td>
                                                <td><span class="badge staff"><?= htmlspecialchars($s['grade_name']) ?></span></td>
                                                <td style="font-size:13px;"><?= htmlspecialchars($s['sy_label']) ?></td>
                                            </tr>
                                    <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php } elseif ($subpage == "payments") { ?>
                <div class="page-body">
                    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div>
                            <h1><?= $title ?></h1>
                            <p>Record and monitor payment transactions.</p>
                        </div>
                        <button class="btn btn-primary" onclick="document.getElementById('payM').classList.add('open')">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" />
                            </svg> Record Payment
                        </button>
                    </div>
                    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
                    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>
                    <div class="toolbar">
                        <div class="search-wrap">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
                                <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" />
                            </svg>
                            <input class="search-input" placeholder="Search student..." value="<?= htmlspecialchars($search) ?>" onkeyup="filterTable(this.value)" />
                        </div>
                        <select class="form-control" style="width:auto;padding:9px 14px;" onchange="window.location='?status='+this.value">
                            <option value="">All Status</option>
                            <option value="paid" <?= $sf === 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="unpaid" <?= $sf === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                            <option value="partial" <?= $sf === 'partial' ? 'selected' : '' ?>>Partial</option>
                            <option value="overdue" <?= $sf === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                        </select>
                    </div>
                    <div class="card" style="padding:0;overflow:hidden;">
                        <div class="table-wrap">
                            <table id="tbl">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Grade</th>
                                        <th>Category</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Receipt</th>
                                        <th>By</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($payments)): ?><tr>
                                            <td colspan="9">
                                                <div class="empty-state">
                                                    <p>No payments yet.</p>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php else: foreach ($payments as $p): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($p['sname']) ?></strong></td>
                                                <td style="font-size:13px;"><?= htmlspecialchars($p['grade_name']) ?></td>
                                                <td style="font-size:13px;"><?= htmlspecialchars($p['category_name']) ?></td>
                                                <td><strong>&#8369;<?= number_format($p['amount_paid'], 2) ?></strong></td>
                                                <td style="font-size:13px;"><?= ucfirst(str_replace('_', ' ', $p['payment_method'])) ?></td>
                                                <td style="font-size:13px;"><?= date('M d, Y', strtotime($p['payment_date'])) ?></td>
                                                <td><span class="badge <?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                                <td style="font-size:13px;font-weight:600;color:#0f2342;"><?= htmlspecialchars($p['receipt_no'] ?? '—') ?></td>
                                                <td style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($p['rby']) ?></td>
                                                <td>
                                                    <?php if (!empty($p['receipt_id'])): ?>
                                                        <a href="/spta-system/receipt.php?id=<?= $p['receipt_id'] ?>"
                                                            target="_blank"
                                                            class="btn btn-outline btn-sm"
                                                            style="white-space:nowrap;">
                                                            🖨️ View
                                                        </a>
                                                    <?php else: ?>
                                                        —
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                    <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php } elseif ($subpage == "reports") { ?>
                <div class="page-body">
                    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div>
                            <h1><?= $pageTitle ?></h1>
                            <p><?= ($role === 'staff') ? 'School fee payment records by month and year.' : 'Payment records by month, year, and status.' ?></p>
                        </div>
                        <button class="btn btn-gold" onclick="window.print()">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                <path d="M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z" />
                            </svg> Print
                        </button>
                    </div>
                    <div class="card" style="margin-bottom:24px;">
                        <form method="GET" style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end;">
                            <div class="form-group" style="margin:0;flex:1;min-width:120px;"><label class="form-label">Month</label><select name="month" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?></select></div>
                            <div class="form-group" style="margin:0;flex:1;min-width:100px;"><label class="form-label">Year</label><select name="year" class="form-control"><?php $yl = array_column($yrs, 'y');
                                                                                                                                                                            if (!in_array(date('Y'), $yl)) $yl[] = date('Y');
                                                                                                                                                                            rsort($yl);
                                                                                                                                                                            foreach ($yl as $y): ?><option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?></select></div>
                            <div class="form-group" style="margin:0;flex:1;min-width:120px;"><label class="form-label">Status</label><select name="status" class="form-control">
                                    <option value="">All</option>
                                    <option value="paid" <?= $sf === 'paid' ? 'selected' : '' ?>>Paid</option>
                                    <option value="unpaid" <?= $sf === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                    <option value="overdue" <?= $sf === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                                </select></div>
                            <div style="margin:0;"><button type="submit" class="btn btn-primary">Filter</button></div>
                        </form>
                    </div>
                    <div class="stats-grid" style="margin-bottom:24px;">
                        <div class="stat-card">
                            <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num">&#8369;<?= number_format($sum['total'], 2) ?></div>
                                <div class="label">Collected (<?= date('F', mktime(0, 0, 0, $month, 1)) . ' ' . $year ?>)</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon gold"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= $sum['c'] ?></div>
                                <div class="label">Paid Transactions</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= count($payments) ?></div>
                                <div class="label">Total Records</div>
                            </div>
                        </div>
                    </div>
                    <div class="card" style="padding:0;overflow:hidden;">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Student</th>
                                        <th>Grade</th>
                                        <th>Category</th>
                                        <th>Method</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Receipt</th>
                                        <th>Recorded By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($payments)): ?><tr>
                                            <td colspan="10">
                                                <div class="empty-state">
                                                    <p>No records found.</p>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php else: foreach ($payments as $i => $p): ?>
                                            <tr>
                                                <td style="color:#9ca3af;font-size:13px;"><?= $i + 1 ?></td>
                                                <td style="font-size:13px;"><?= date('M d, Y', strtotime($p['payment_date'])) ?></td>
                                                <td><strong><?= htmlspecialchars($p['sname']) ?></strong></td>
                                                <td style="font-size:13px;"><?= htmlspecialchars($p['grade_name']) ?></td>
                                                <td style="font-size:13px;"><?= htmlspecialchars($p['category_name']) ?></td>
                                                <td style="font-size:13px;"><?= ucfirst(str_replace('_', ' ', $p['payment_method'])) ?></td>
                                                <td><strong>&#8369;<?= number_format($p['amount_paid'], 2) ?></strong></td>
                                                <td><span class="badge <?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                                <td style="font-size:13px;font-weight:600;color:#0f2342;"><?= htmlspecialchars($p['receipt_no'] ?? '—') ?></td>
                                                <td style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($p['rby']) ?></td>
                                            </tr>
                                    <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php } ?>
            <?php include '../nav/footer.php'; ?>
        </div>
    </div>
</body>