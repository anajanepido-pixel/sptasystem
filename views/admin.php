<?php
include '../model/db.php';
include '../model/auth.php';
include '../model/adminModel.php';
requireRole('admin');

$userCount    = $db->query("SELECT COUNT(*) c FROM users WHERE role!='admin' AND is_active=1")->fetch_assoc()['c'];
$studentCount = $db->query("SELECT COUNT(*) c FROM students WHERE is_active=1")->fetch_assoc()['c'];
$paidCount    = $db->query("SELECT COUNT(*) c FROM payments WHERE status IN('paid','partial')")->fetch_assoc()['c'];
$unpaidCount  = $db->query("SELECT COUNT(*) c FROM payments WHERE status IN('unpaid','overdue')")->fetch_assoc()['c'];
$totalAmount  = $db->query("SELECT COALESCE(SUM(amount_paid),0) t FROM payments WHERE status IN('paid','partial')")->fetch_assoc()['t'];
$pending = $db->query("SELECT COUNT(*) c FROM users WHERE is_verified=0")->fetch_assoc()['c'];

$recent = $db->query("
    SELECT p.payment_date, p.amount_paid, p.status, p.payment_method,
           CONCAT(s.first_name,' ',s.last_name) AS student_name, pc.category_name,
           CONCAT(u.first_name,' ',u.last_name) AS recorded_by
    FROM payments p
    JOIN students s ON p.student_id=s.student_id
    JOIN payment_requirements pr ON p.requirement_id=pr.requirement_id
    JOIN payment_categories pc ON pr.category_id=pc.category_id
    JOIN users u ON p.recorded_by=u.user_id
    ORDER BY p.created_at DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);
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
                        <h1>Admin Dashboard</h1>
                        <p>Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>! Here's an overview of the system.</p>
                    </div>

                    <?php if ($pending > 0): ?>
                        <div class="alert alert-warning">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" />
                            </svg>
                            <?= $pending ?> user(s) pending email verification.
                            <a href="/spta-system/admin/users.php" style="color:inherit;font-weight:700;margin-left:6px;">View Users →</a>
                        </div>
                    <?php endif; ?>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= number_format($userCount) ?></div>
                                <div class="label">Active Users</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon navy"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= number_format($studentCount) ?></div>
                                <div class="label">Students</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num">&#8369;<?= number_format($totalAmount, 2) ?></div>
                                <div class="label">Total Collected</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon gold"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= number_format($paidCount) ?></div>
                                <div class="label">Paid / Partial</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" />
                                </svg></div>
                            <div class="stat-info">
                                <div class="num"><?= number_format($unpaidCount) ?></div>
                                <div class="label">Unpaid / Overdue</div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-title">Recent Payments <a href="/spta-system/admin/reports.php" class="btn btn-outline btn-sm">View All</a></div>
                        <?php if (!is_array($recent) || empty($recent)): ?>
                            <div class="empty-state">
                                <p>No payments recorded yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Category</th>
                                            <th>Amount</th>
                                            <th>Method</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Recorded By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent as $r): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($r['student_name']) ?></strong></td>
                                                <td><?= htmlspecialchars($r['category_name']) ?></td>
                                                <td>&#8369;<?= number_format($r['amount_paid'], 2) ?></td>
                                                <td><?= ucfirst(str_replace('_', ' ', $r['payment_method'])) ?></td>
                                                <td><?= date('M d, Y', strtotime($r['payment_date'])) ?></td>
                                                <td><span class="badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                                                <td style="font-size:13px;color:#6b7280;"><?= htmlspecialchars($r['recorded_by']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php } elseif ($subpage == "user") { ?>
                <div class="page-body">
                    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div>
                            <h1>User Accounts</h1>
                            <p>Manage all registered users and their roles.</p>
                        </div>
                        <button class="btn btn-primary" onclick="document.getElementById('addUserM').classList.add('open')">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" />
                            </svg> Add User
                        </button>
                    </div>
                    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
                    <div class="toolbar">
                        <div class="search-wrap">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
                                <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" />
                            </svg>
                            <input class="search-input" placeholder="Search name or email..." value="<?= htmlspecialchars($search) ?>" onkeyup="filterTable(this.value)" />
                        </div>
                        <select class="form-control" style="width:auto;padding:9px 14px;" onchange="window.location='?role='+this.value">
                            <option value="">All Roles</option>
                            <option value="staff" <?= $filter === 'staff' ? 'selected' : '' ?>>Staff</option>
                            <option value="spta_officer" <?= $filter === 'spta_officer' ? 'selected' : '' ?>>SPTA Officer</option>
                            <option value="parent" <?= $filter === 'parent' ? 'selected' : '' ?>>Parent</option>
                            <option value="admin" <?= $filter === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div class="card" style="padding:0;overflow:hidden;">
                        <div class="table-wrap">
                            <table id="tbl">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Verified</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!is_array($users) || empty($users)): ?>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <p>No users found.</p>
                                            </div>
                                        </td>
                                     
                                        <?php else: foreach ($users as $u): ?>
                                            <tr>
                                                <td>
                                                    <div style="display:flex;align-items:center;gap:10px;">
                                                        <div style="width:34px;height:34px;border-radius:50%;background:#0f2342;display:flex;align-items:center;justify-content:center;color:#e8a020;font-weight:800;font-size:13px;"><?= strtoupper(substr($u['first_name'], 0, 1)) ?></div><strong><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></strong>
                                                    </div>
                                                </td>
                                                <td style="font-size:13px;color:#6b7280;"><?= htmlspecialchars($u['email']) ?></td>
                                                <td><?php if ($u['role'] !== 'admin'): ?><form method="POST" style="display:inline;"><input type="hidden" name="user_id" value="<?= $u['user_id'] ?>" /><input type="hidden" name="update_role" value="1" /><select name="role" class="form-control" style="padding:5px 10px;font-size:13px;width:auto;" onchange="this.form.submit()">
                                                                <option value="staff" <?= $u['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                                                                <option value="spta_officer" <?= $u['role'] === 'spta_officer' ? 'selected' : '' ?>>SPTA Officer</option>
                                                                <option value="parent" <?= $u['role'] === 'parent' ? 'selected' : '' ?>>Parent</option>
                                                            </select></form><?php else: ?><span class="badge admin">Admin</span><?php endif; ?></td>
                                                <td><?= $u['is_verified'] ? '<span style="color:#16a34a;font-size:13px;font-weight:600;">✓ Verified</span>' : '<span style="color:#d97706;font-size:13px;font-weight:600;">⏳ Pending</span>' ?></td>
                                                <td><span class="badge <?= $u['is_active'] ? 'active' : 'inactive' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                                                <td style="font-size:13px;color:#6b7280;"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                                <td><?php if ($u['role'] !== 'admin'): ?><a href="?toggle=<?= $u['user_id'] ?>" class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-outline' ?>" onclick="return confirm('<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?> this user?')"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></a><?php endif; ?></td>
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
                                    <?php if (!is_array($students) || empty($students)): ?>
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

            <?php } elseif ($subpage == "reports") { ?>
                <div class="page-body">
                    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div>
                            <h1>Financial Reports</h1>
                            <p>Payment records by month, year, and status.</p>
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

            <?php } elseif ($subpage == "settings") { ?>
                <div class="page-body">

                    <div class="page-header">
                        <h1>System Settings</h1>
                        <p>Manage school years, payment categories, and requirements.</p>
                    </div>

                    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
                    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

                    <!-- Tabs -->
                    <div class="tabs">
                        <button class="tab-btn active" onclick="switchTab('sy')">🗓️ School Years</button>
                        <button class="tab-btn" onclick="switchTab('cat')">📂 Payment Categories</button>
                        <button class="tab-btn" onclick="switchTab('req')">💰 Payment Requirements</button>
                    </div>

                    <!-- ── TAB 1: School Years ── -->
                    <div class="tab-pane active" id="tab-sy">
                        <div class="section-card">
                            <h3>
                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                    <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11z" />
                                </svg>
                                School Years
                                <button class="btn btn-primary btn-sm" style="margin-left:auto;" onclick="document.getElementById('addSyM').classList.add('open')">+ Add</button>
                            </h3>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>School Year</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($school_years)): ?>
                                            <tr>
                                                <td colspan="3">
                                                    <div class="empty-state">
                                                        <p>No school years found.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php else: foreach ($school_years as $sy): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($sy['sy_label']) ?></strong></td>
                                                    <td><?= $sy['is_active'] ? '<span class="active-badge">✓ Active</span>' : '<span style="color:#9ca3af;font-size:13px;">Inactive</span>' ?></td>
                                                    <td style="display:flex;gap:8px;align-items:center;">
                                                        <?php if (!$sy['is_active']): ?>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="sy_id" value="<?= $sy['sy_id'] ?>" />
                                                                <button type="submit" name="set_active_sy" class="btn btn-outline btn-sm">Set Active</button>
                                                            </form>
                                                            <a href="?delete_sy=<?= $sy['sy_id'] ?>" class="delete-btn" onclick="return confirm('Delete this school year?')">Delete</a>
                                                        <?php else: ?>
                                                            <span style="font-size:12px;color:#9ca3af;">Current</span>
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

                    <!-- ── TAB 2: Payment Categories ── -->
                    <div class="tab-pane" id="tab-cat">
                        <div class="section-card">
                            <h3>
                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                    <path d="M12 2l-5.5 9h11L12 2zm0 3.84L13.93 9h-3.87L12 5.84zM17.5 13c-2.49 0-4.5 2.01-4.5 4.5s2.01 4.5 4.5 4.5 4.5-2.01 4.5-4.5-2.01-4.5-4.5-4.5zm0 7c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5zM3 21.5h8v-8H3v8zm2-6h4v4H5v-4z" />
                                </svg>
                                Payment Categories
                                <button class="btn btn-primary btn-sm" style="margin-left:auto;" onclick="document.getElementById('addCatM').classList.add('open')">+ Add</button>
                            </h3>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Category Name</th>
                                            <th>Description</th>
                                            <th>Managed By</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($categories)): ?>
                                            <tr>
                                                <td colspan="4">
                                                    <div class="empty-state">
                                                        <p>No categories yet.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php else: foreach ($categories as $cat): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($cat['category_name']) ?></strong></td>
                                                    <td style="font-size:13px;color:#6b7280;"><?= htmlspecialchars($cat['description'] ?? '—') ?></td>
                                                    <td><span class="badge-managed <?= $cat['managed_by'] ?>"><?= $cat['managed_by'] === 'spta_officer' ? 'SPTA Officer' : 'Staff' ?></span></td>
                                                    <td><a href="?delete_cat=<?= $cat['category_id'] ?>" class="delete-btn" onclick="return confirm('Delete this category?')">Delete</a></td>
                                                </tr>
                                        <?php endforeach;
                                        endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ── TAB 3: Payment Requirements ── -->
                    <div class="tab-pane" id="tab-req">
                        <div class="section-card">
                            <h3>
                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                    <path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z" />
                                </svg>
                                Payment Requirements
                                <button class="btn btn-primary btn-sm" style="margin-left:auto;" onclick="document.getElementById('addReqM').classList.add('open')">+ Add</button>
                            </h3>
                            <?php if (!$active_sy): ?>
                                <div class="alert alert-warning" style="margin-bottom:16px;">⚠️ No active school year set! Please set one in the School Years tab first.</div>
                            <?php endif; ?>
                            <?php if (empty($requirements)): ?>
                                <div class="empty-state">
                                    <p>No payment requirements yet. Add one to enable payment recording.</p>
                                </div>
                            <?php else: ?>
                                <div class="req-grid">
                                    <?php foreach ($requirements as $req): ?>
                                        <div class="req-card">
                                            <div class="req-title"><?= htmlspecialchars($req['category_name']) ?></div>
                                            <div class="req-meta">
                                                <?= htmlspecialchars($req['sy_label']) ?> &bull;
                                                <span class="badge-managed <?= $req['managed_by'] ?>"><?= $req['managed_by'] === 'spta_officer' ? 'SPTA Officer' : 'Staff' ?></span>
                                            </div>
                                            <?php if ($req['description']): ?>
                                                <div style="font-size:12px;color:#6b7280;margin-bottom:8px;"><?= htmlspecialchars($req['description']) ?></div>
                                            <?php endif; ?>
                                            <div style="display:flex;align-items:center;justify-content:space-between;">
                                                <div class="req-amount">&#8369;<?= number_format($req['amount'], 2) ?></div>
                                                <a href="?delete_req=<?= $req['requirement_id'] ?>&tab=req" class="delete-btn" onclick="return confirm('Delete this requirement?')">Delete</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
            <?php include '../nav/footer.php'; ?>
        </div>
    </div>
</body>

</html>