<!-- staff students Modal -->
<div class="modal-overlay" id="addM">
  <div class="modal">
    <div class="modal-header">
      <h3>Add New Student</h3>
      <button class="modal-close" onclick="document.getElementById('addM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="add_student" value="1" />
        <div class="form-row">
          <div class="form-group"><label class="form-label">First Name <span class="req">*</span></label><input type="text" name="first_name" class="form-control" required /></div>
          <div class="form-group"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" /></div>
        </div>
        <div class="form-group"><label class="form-label">Last Name <span class="req">*</span></label><input type="text" name="last_name" class="form-control" required /></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">LRN</label><input type="text" name="lrn" class="form-control" maxlength="12" /></div>
          <div class="form-group"><label class="form-label">Gender <span class="req">*</span></label><select name="gender" class="form-control" required>
              <option value="">Select</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
            </select></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Grade Level <span class="req">*</span></label><select name="grade_id" class="form-control" required>
              <option value="">Select</option><?php foreach ($grades as $g): ?><option value="<?= $g['grade_id'] ?>"><?= htmlspecialchars($g['grade_name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group"><label class="form-label">School Year <span class="req">*</span></label><select name="sy_id" class="form-control" required>
              <option value="">Select</option><?php foreach ($syears as $sy): ?><option value="<?= $sy['sy_id'] ?>" <?= $sy['is_active'] ? 'selected' : '' ?>><?= htmlspecialchars($sy['sy_label']) ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <div class="modal-footer" style="padding:0;margin-top:8px;">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('addM').classList.remove('open')">Cancel</button>
          <button type="submit" class="btn btn-primary">Add Student</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Record Payment Modal -->
<div class="modal-overlay" id="payM">
  <div class="modal" style="max-width:560px;">
    <div class="modal-header">
      <h3>Record Payment</h3>
      <button class="modal-close" onclick="document.getElementById('payM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="record_payment" value="1" />
        <div class="form-group"><label class="form-label">Student <span class="req">*</span></label>
          <select name="student_id" class="form-control" required>
            <option value="">-- Select Student --</option>
            <?php foreach ($students as $s): ?><option value="<?= $s['student_id'] ?>"><?= htmlspecialchars($s['last_name'] . ', ' . $s['first_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Payment For <span class="req">*</span></label>
          <select name="requirement_id" id="reqSel" class="form-control" required>
            <option value="">-- Select Requirement --</option>
            <?php foreach ($reqs as $r): ?><option value="<?= $r['requirement_id'] ?>" data-amount="<?= $r['amount'] ?>"><?= htmlspecialchars($r['category_name'] . ' — ' . $r['sy_label'] . ' (₱' . number_format($r['amount'], 2) . ')') ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Amount Paid <span class="req">*</span></label><input type="number" name="amount_paid" id="amtField" class="form-control" step="0.01" min="0" required /></div>
          <div class="form-group"><label class="form-label">Payment Date <span class="req">*</span></label><input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Method <span class="req">*</span></label><select name="payment_method" class="form-control" onchange="toggleProof(this.value)" required>
              <option value="cash">Cash</option>
              <option value="gcash">GCash</option>
              <option value="maya">Maya</option>
              <option value="bank_transfer">Bank Transfer</option>
            </select></div>
          <div class="form-group"><label class="form-label">Status <span class="req">*</span></label><select name="status" class="form-control" required>
              <option value="paid">Paid</option>
              <option value="partial">Partial</option>
              <option value="unpaid">Unpaid</option>
            </select></div>
        </div>
        <div class="form-group" id="refField"><label class="form-label">Reference No.</label><input type="text" name="reference_no" class="form-control" placeholder="e.g. GCash reference number" /></div>
        <div class="form-group" id="proofField" style="display:none;"><label class="form-label">Proof of Payment</label><input type="file" name="proof_image" class="form-control" accept="image/*" /></div>
        <div class="form-group"><label class="form-label">Remarks</label><input type="text" name="remarks" class="form-control" placeholder="Optional notes..." /></div>
        <div class="modal-footer" style="padding:0;margin-top:8px;">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('payM').classList.remove('open')">Cancel</button>
          <button type="submit" class="btn btn-primary">Record Payment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Add School Year -->
<div class="modal-overlay" id="addSyM">
  <div class="modal" style="max-width:400px;">
    <div class="modal-header">
      <h3>Add School Year</h3>
      <button class="modal-close" onclick="document.getElementById('addSyM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">School Year Label <span class="req">*</span></label>
          <input type="text" name="sy_label" class="form-control" placeholder="e.g. 2025-2026" required />
          <small style="color:#9ca3af;font-size:12px;">Format: YYYY-YYYY</small>
        </div>
        <div class="modal-footer" style="padding:0;margin-top:16px;">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('addSyM').classList.remove('open')">Cancel</button>
          <button type="submit" name="add_sy" class="btn btn-primary">Add School Year</button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- Modal: Add Category -->
<div class="modal-overlay" id="addCatM">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <h3>Add Payment Category</h3>
      <button class="modal-close" onclick="document.getElementById('addCatM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Category Name <span class="req">*</span></label>
          <input type="text" name="category_name" class="form-control" placeholder="e.g. SPTA Fee, Miscellaneous" required />
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <input type="text" name="description" class="form-control" placeholder="Optional description" />
        </div>
        <div class="form-group">
          <label class="form-label">Managed By <span class="req">*</span></label>
          <select name="managed_by" class="form-control" required>
            <option value="staff">Staff (School Fees)</option>
            <option value="spta_officer">SPTA Officer (SPTA Fees)</option>
          </select>
        </div>
        <div class="modal-footer" style="padding:0;margin-top:16px;">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('addCatM').classList.remove('open')">Cancel</button>
          <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
        </div>
      </form>
    </div>
  </div>
</div>



<!-- Modal: Add Requirement -->
<div class="modal-overlay" id="addReqM">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <h3>Add Payment Requirement</h3>
      <button class="modal-close" onclick="document.getElementById('addReqM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Payment Category <span class="req">*</span></label>
          <select name="category_id" class="form-control" required>
            <option value="">-- Select Category --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?> (<?= $cat['managed_by'] === 'spta_officer' ? 'SPTA Officer' : 'Staff' ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">School Year <span class="req">*</span></label>
          <select name="sy_id" class="form-control" required>
            <option value="">-- Select School Year --</option>
            <?php foreach ($school_years as $sy): ?>
              <option value="<?= $sy['sy_id'] ?>" <?= $sy['is_active'] ? 'selected' : '' ?>><?= htmlspecialchars($sy['sy_label']) ?><?= $sy['is_active'] ? ' (Active)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Amount (₱) <span class="req">*</span></label>
          <input type="number" name="amount" class="form-control" step="0.01" min="1" placeholder="e.g. 150.00" required />
        </div>
        <div class="form-group">
          <label class="form-label">Description <span style="font-weight:400;color:#9ca3af;">(optional)</span></label>
          <input type="text" name="req_description" class="form-control" placeholder="e.g. Annual SPTA membership fee" />
        </div>
        <div class="modal-footer" style="padding:0;margin-top:16px;">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('addReqM').classList.remove('open')">Cancel</button>
          <button type="submit" name="add_requirement" class="btn btn-primary">Add Requirement</button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- student modal -->
<div class="modal-overlay" id="addM">
  <div class="modal">
    <div class="modal-header">
      <h3>Add New Student</h3>
      <button class="modal-close" onclick="document.getElementById('addM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="add_student" value="1" />
        <div class="form-row">
          <div class="form-group"><label class="form-label">First Name <span class="req">*</span></label><input type="text" name="first_name" class="form-control" required /></div>
          <div class="form-group"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" /></div>
        </div>
        <div class="form-group"><label class="form-label">Last Name <span class="req">*</span></label><input type="text" name="last_name" class="form-control" required /></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">LRN</label><input type="text" name="lrn" class="form-control" maxlength="12" /></div>
          <div class="form-group"><label class="form-label">Gender <span class="req">*</span></label><select name="gender" class="form-control" required>
              <option value="">Select</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
            </select></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Grade Level <span class="req">*</span></label><select name="grade_id" class="form-control" required>
              <option value="">Select</option><?php foreach ($grades as $g): ?><option value="<?= $g['grade_id'] ?>"><?= htmlspecialchars($g['grade_name']) ?></option><?php endforeach; ?>
            </select></div>
          <!-- <div class="form-group"><label class="form-label">School Year <span class="req">*</span></label><select name="sy_id" class="form-control" required>
                <option value="">Select</option><?php foreach ($syears as $sy): ?><option value="<?= $sy['sy_id'] ?>" <?= $sy['is_active'] ? 'selected' : '' ?>><?= htmlspecialchars($sy['sy_label']) ?></option><?php endforeach; ?>
              </select></div>
          </div> -->
          <div class="modal-footer" style="padding:0;margin-top:8px;">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('addM').classList.remove('open')">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Student</button>
          </div>
      </form>
    </div>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserM">
  <div class="modal" style="max-width:480px;">
    <div class="modal-header">
      <h3>Add New User</h3>
      <button class="modal-close" onclick="document.getElementById('addUserM').classList.remove('open')">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
          <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" />
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="add_user" value="1" />
        <div class="form-row">
          <div class="form-group"><label class="form-label">First Name <span class="req">*</span></label><input type="text" name="first_name" class="form-control" required /></div>
          <div class="form-group"><label class="form-label">Last Name <span class="req">*</span></label><input type="text" name="last_name" class="form-control" required /></div>
        </div>
        <div class="form-group"><label class="form-label">Email <span class="req">*</span></label><input type="email" name="email" class="form-control" required /></div>
        <div class="form-group"><label class="form-label">Password <span class="req">*</span></label><input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required /></div>
        <div class="form-group"><label class="form-label">Role <span class="req">*</span></label>
          <select name="role" class="form-control" required>
            <option value="">-- Select Role --</option>
            <option value="staff">Staff</option>
            <option value="spta_officer">SPTA Officer</option>
            <option value="parent">Parent</option>
          </select>
        </div>
        <div class="modal-footer" style="padding:0;margin-top:16px;">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('addUserM').classList.remove('open')">Cancel</button>
          <button type="submit" class="btn btn-primary">Add User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  function filterTable(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#tbl tbody tr').forEach(r => {
      r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  }

  function toggleProof(m) {
    var o = ['gcash', 'maya', 'bank_transfer'];
    document.getElementById('proofField').style.display = o.includes(m) ? 'block' : 'none';
    document.getElementById('refField').style.display = o.includes(m) ? 'block' : 'none';
  }
  document.getElementById('reqSel').addEventListener('change', function() {
    var o = this.options[this.selectedIndex];
    if (o.dataset.amount) document.getElementById('amtField').value = o.dataset.amount;
  });
</script>

<script>
  function filterTable(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#tbl tbody tr').forEach(r => {
      r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  }

  function toggleProof(m) {
    var o = ['gcash', 'maya', 'bank_transfer'];
    document.getElementById('proofField').style.display = o.includes(m) ? 'block' : 'none';
    document.getElementById('refField').style.display = o.includes(m) ? 'block' : 'none';
  }
  document.getElementById('reqSel').addEventListener('change', function() {
    var o = this.options[this.selectedIndex];
    if (o.dataset.amount) document.getElementById('amtField').value = o.dataset.amount;
  });
</script>

<script>
  function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    event.target.classList.add('active');
  }
  // Auto-open tab from URL
  <?php
  $tab = $_GET['tab'] ?? 'sy';
  if (!in_array($tab, ['sy', 'cat', 'req'])) $tab = 'sy';
  $tabMap = ['sy' => 0, 'cat' => 1, 'req' => 2];
  $tabIdx = $tabMap[$tab];
  ?>
    (function() {
      var btns = document.querySelectorAll('.tab-btn');
      var panes = document.querySelectorAll('.tab-pane');
      btns.forEach(b => b.classList.remove('active'));
      panes.forEach(p => p.classList.remove('active'));
      btns[<?= $tabIdx ?>].classList.add('active');
      panes[<?= $tabIdx ?>].classList.add('active');
    })();
</script>

<script>
  function filterTable(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#tbl tbody tr').forEach(r => {
      r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  }
</script>
<footer class="app-footer">
  <p>&copy; <?= date('Y') ?> <strong>Pawing Central School</strong> &mdash; SPTA Payment Management System</p>
</footer>
</body>

</html>