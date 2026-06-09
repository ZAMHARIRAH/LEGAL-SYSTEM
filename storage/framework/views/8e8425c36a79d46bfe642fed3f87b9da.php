<?php $__env->startSection('title',$matter->matter_id); ?>
<?php $__env->startSection('page_title',$matter->matter_id); ?>
<?php $__env->startSection('page_subtitle'); ?>
  <?php if($matter->isContract()): ?>
    Contract Agreement workspace with SLA, draft, faircopy and duly stamped process.
  <?php elseif($matter->isAdvisory()): ?>
    Legal Advisory workspace with category, consultation, risk level and final advisory document.
  <?php else: ?>
    Dispute workspace for manual legal case tracking. No SLA applies.
  <?php endif; ?>

<script>
(function(){
  const start = document.getElementById('dateOfAgreement');
  const end = document.getElementById('expiryDate');
  const out = document.getElementById('agreementDurationDisplay');
  if (!start || !end || !out) return;
  function plural(n, word){ return n + ' ' + word + (n > 1 ? 's' : ''); }
  function syncAgreementDuration(){
    if (!start.value || !end.value) { out.value = ''; return; }
    const sDate = new Date(start.value + 'T00:00:00');
    const eDate = new Date(end.value + 'T00:00:00');
    if (eDate < sDate) { out.value = 'Invalid date range'; return; }
    let years = eDate.getFullYear() - sDate.getFullYear();
    let months = eDate.getMonth() - sDate.getMonth();
    let days = eDate.getDate() - sDate.getDate();
    if (days < 0) { months--; days += new Date(eDate.getFullYear(), eDate.getMonth(), 0).getDate(); }
    if (months < 0) { years--; months += 12; }
    const parts = [];
    if (years) parts.push(plural(years, 'year'));
    if (months) parts.push(plural(months, 'month'));
    if (days) parts.push(plural(days, 'day'));
    out.value = parts.length ? parts.join(' ') : '0 days';
  }
  start.addEventListener('change', syncAgreementDuration);
  end.addEventListener('change', syncAgreementDuration);
  syncAgreementDuration();
})();
</script>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<?php
  $fileUrl = function($path){ return route('legal.files.show', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]); };
?>
<div class="grid-2">
  <div class="panel">
    <div class="panel-header">
      <div>
        <h3><?php echo e($matter->isContract() ? 'Contract Agreement Detail' : ($matter->isAdvisory() ? 'Legal Advisory Detail' : 'Dispute Case Detail')); ?></h3>
        <p><?php echo e($matter->client->name); ?> / <?php echo e($matter->client->department); ?></p>
      </div>
      <div class="actions-row">
        <?php echo $__env->make('partials.status',['matter'=>$matter], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <a class="btn btn-light" target="_blank" href="<?php echo e(route('admin.matters.print',$matter)); ?>">
          <?php if($matter->isContract()): ?> Print Contract Report + Duly Stamp
          <?php elseif($matter->isAdvisory()): ?> Print Advisory Report
          <?php else: ?> Print Dispute Report
          <?php endif; ?>
        </a>
        <?php if($matter->isContract() && $matter->dulyStamps->first()): ?><a class="btn btn-gold" target="_blank" href="<?php echo e($fileUrl($matter->dulyStamps->first()->path)); ?>">Open Duly Stamp</a><?php endif; ?>
      </div>
    </div>
    <div class="panel-body">
      <p><strong>Type:</strong> <?php echo e($matter->typeLabel()); ?></p>
      <p class="mt"><strong>Description:</strong><br><?php echo e($matter->description); ?></p>
      <?php if($matter->isContract()): ?><p class="mt"><strong>Client Initial Clause Remark:</strong><br><?php echo e($matter->clause_remark ?: '-'); ?></p><?php endif; ?>
      <?php if($matter->isAdvisory()): ?>
        <p class="mt"><strong>Category Issue:</strong><br><?php echo e($matter->advisoryCategoryLabel()); ?> <?php if($matter->advisory_category==='others' && $matter->advisory_other_category): ?> - <?php echo e($matter->advisory_other_category); ?> <?php endif; ?></p>
        <p class="mt"><strong>Risk Level:</strong><br><span class="risk-badge risk-<?php echo e($matter->risk_level ?: 'none'); ?>"><?php echo e($matter->riskLevelLabel()); ?></span></p>
      <?php endif; ?>
      <?php if($matter->isDispute()): ?>
        <p class="mt"><strong>Parties:</strong><br><?php echo e($matter->dispute_parties ?: '-'); ?></p>
        <p class="mt"><strong>Date Received:</strong> <?php echo e(optional($matter->dispute_date_received)->format('d/m/Y') ?: '-'); ?></p>
        <p class="mt"><strong>Case Type:</strong> <?php echo e($matter->dispute_is_court_case ? 'Court Case' : 'No Court Case'); ?></p>
        <?php if($matter->dispute_attachment_path): ?><p class="mt"><strong>Initial Attachment:</strong><br><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->dispute_attachment_path)); ?>"><?php echo e($matter->dispute_attachment_original_name); ?></a></p><?php endif; ?>
      <?php endif; ?>
      <?php if($matter->isContract()): ?>
      <div class="sla-admin-box mt" data-sla-url="<?php echo e(route('admin.matters.sla',$matter)); ?>">
        <div class="sla-clock-head">
          <strong>SLA Clock</strong>
          <span data-sla-status><?php echo e($matter->sla_running_started_at ? 'Running' : 'Stopped'); ?></span>
        </div>
        <p>Target: <span data-sla-target><?php echo e($matter->sla_target_business_days); ?></span> working days · Current cycle: SLA <span data-sla-cycle><?php echo e($matter->sla_cycle); ?></span></p>
        <p>Total used: <strong data-sla-total><?php echo e($matter->sla_total_business_days + $currentSlaDays); ?></strong> working day(s) · Remaining: <strong data-sla-remaining><?php echo e(max(0, $matter->sla_target_business_days - ($matter->sla_total_business_days + $currentSlaDays))); ?></strong> working day(s)</p>
        <p class="sla-live-stamp">Malaysia time: <span data-sla-time><?php echo e(now('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s')); ?></span></p>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div>
        <h3><?php echo e($matter->isDispute() ? 'Dispute Documents' : 'Client Attachments'); ?></h3>
        <p><?php echo e($matter->isDispute() ? 'Manual dispute uploads and response documents.' : 'View / print / download submitted attachments.'); ?></p>
      </div>
    </div>
    <div class="panel-body">
      <?php if($matter->isDispute()): ?>
        <?php if($matter->dispute_attachment_path): ?>
          <div class="attachment-row">
            <div><strong><?php echo e($matter->dispute_attachment_original_name); ?></strong><span>Initial Dispute Attachment</span></div>
            <div class="actions-row"><a class="btn btn-light" target="_blank" href="<?php echo e($fileUrl($matter->dispute_attachment_path)); ?>">View</a><a class="btn btn-primary" href="<?php echo e($fileUrl($matter->dispute_attachment_path)); ?>" download>Download</a></div>
          </div>
        <?php endif; ?>
        <?php if($matter->dispute_response_attachment_path): ?>
          <div class="attachment-row">
            <div><strong><?php echo e($matter->dispute_response_attachment_original_name); ?></strong><span>Response Attachment</span></div>
            <div class="actions-row"><a class="btn btn-light" target="_blank" href="<?php echo e($fileUrl($matter->dispute_response_attachment_path)); ?>">View</a><a class="btn btn-primary" href="<?php echo e($fileUrl($matter->dispute_response_attachment_path)); ?>" download>Download</a></div>
          </div>
        <?php endif; ?>
        <?php if(!$matter->dispute_attachment_path && !$matter->dispute_response_attachment_path): ?><p class="muted">No dispute document uploaded.</p><?php endif; ?>
      <?php else: ?>
        <?php $__empty_1 = true; $__currentLoopData = $matter->attachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="attachment-row">
            <div><strong><?php echo e($a->original_name); ?></strong><span><?php echo e($a->label); ?> · <?php echo e($a->created_at->format('d/m/Y H:i')); ?></span></div>
            <div class="actions-row">
              <a class="btn btn-light" target="_blank" href="<?php echo e($fileUrl($a->path)); ?>">View</a>
              <a class="btn btn-light" target="_blank" onclick="window.open('<?php echo e($fileUrl($a->path)); ?>').print(); return false;" href="#">Print</a>
              <a class="btn btn-primary" href="<?php echo e($fileUrl($a->path)); ?>" download>Download</a>
            </div>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <p class="muted">No attachment submitted by client.</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if($matter->isContract()): ?>
<div class="panel">
  <div class="panel-header"><div><h3>Management Approval</h3><p>Reject will auto terminate / close request.</p></div></div>
  <div class="panel-body">
    <?php if($matter->coo_status==='pending'): ?>
      <div class="actions-row management-action-row">
        <form method="post" action="<?php echo e(route('admin.matters.coo.approve',$matter)); ?>"><?php echo csrf_field(); ?><button class="btn btn-gold" type="submit">Approve</button></form>
        <button class="btn btn-danger" type="button" onclick="toggleManagementReject()">Reject</button>
      </div>
      <form method="post" action="<?php echo e(route('admin.matters.coo.reject',$matter)); ?>" class="mt management-reject-form" id="managementRejectForm" style="display:none">
        <?php echo csrf_field(); ?>
        <div class="form-group"><label>Reject Remark</label><textarea name="remark" required placeholder="State management rejection reason here."></textarea></div>
        <button class="btn btn-danger mt" type="submit">Submit Reject & Terminate</button>
      </form>
    <?php else: ?>
      <p>Management status: <strong><?php echo e(ucfirst($matter->coo_status)); ?></strong></p>
      <?php if($matter->coo_reject_remark): ?><p class="mt"><?php echo e($matter->coo_reject_remark); ?></p><?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>


<?php if($matter->isAdvisory() && $matter->coo_status==='pending'): ?>
<div class="panel">
  <div class="panel-header"><div><h3>Admin Approval</h3><p>Advisory request only needs admin approval or rejection. No management approval is required.</p></div></div>
  <div class="panel-body">
    <div class="actions-row management-action-row">
      <form method="post" action="<?php echo e(route('admin.matters.coo.approve',$matter)); ?>"><?php echo csrf_field(); ?><button class="btn btn-gold" type="submit">Approve Advisory</button></form>
      <button class="btn btn-danger" type="button" onclick="toggleManagementReject()">Reject Advisory</button>
    </div>
    <form method="post" action="<?php echo e(route('admin.matters.coo.reject',$matter)); ?>" class="mt management-reject-form" id="managementRejectForm" style="display:none">
      <?php echo csrf_field(); ?>
      <div class="form-group"><label>Reject Remark</label><textarea name="remark" required placeholder="State admin rejection reason here."></textarea></div>
      <button class="btn btn-danger mt" type="submit">Submit Reject & Close</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if($matter->isAdvisory() && $matter->coo_status==='approved'): ?>
<div class="panel">
  <div class="panel-header"><div><h3>Legal Advisory Process</h3><p>Category, consultation remark, risk level and final advisory document. Advisory has no SLA clock.</p></div></div>
  <div class="panel-body">
    <div class="grid-2">
      <div class="card pad-card">
        <h3>Category Issue</h3>
        <?php if($matter->advisory_category_locked): ?>
          <p class="mt"><strong><?php echo e($matter->advisoryCategoryLabel()); ?></strong></p>
          <?php if($matter->advisory_category==='others' && $matter->advisory_other_category): ?><p><?php echo e($matter->advisory_other_category); ?></p><?php endif; ?>
          <form method="post" action="<?php echo e(route('admin.matters.advisory.category.edit',$matter)); ?>" class="mt"><?php echo csrf_field(); ?><button class="btn btn-light">Edit Category</button></form>
        <?php else: ?>
          <form method="post" action="<?php echo e(route('admin.matters.advisory.category',$matter)); ?>" id="advisoryCategoryForm">
            <?php echo csrf_field(); ?>
            <div class="form-group"><label>Category Issue</label><select name="advisory_category" id="advisoryCategory" required><option value="">Select category</option><option value="contract_agreement" <?php if($matter->advisory_category==='contract_agreement'): echo 'selected'; endif; ?>>Contract / Agreement</option><option value="compliance_regulatory" <?php if($matter->advisory_category==='compliance_regulatory'): echo 'selected'; endif; ?>>Compliance / Regulatory</option><option value="ip" <?php if($matter->advisory_category==='ip'): echo 'selected'; endif; ?>>IP (Intellectual Properties)</option><option value="disputes" <?php if($matter->advisory_category==='disputes'): echo 'selected'; endif; ?>>Disputes</option><option value="others" <?php if($matter->advisory_category==='others'): echo 'selected'; endif; ?>>Others</option></select></div>
            <div class="form-group mt" id="advisoryOtherWrap" style="display:none"><label>Others Remark</label><input name="advisory_other_category" value="<?php echo e($matter->advisory_other_category); ?>" placeholder="State category issue"></div>
            <p class="muted mt">Category autosaves after selection. Use Edit Category if admin needs to amend later.</p>
          </form>
          <div id="advisoryCategorySaved" class="alert alert-success mt" style="display:none">Category saved.</div>
        <?php endif; ?>
      </div>

      <div class="card pad-card">
        <h3>Consultation Remark & Risk Level</h3>
        <form method="post" action="<?php echo e(route('admin.matters.advisory.consultation',$matter)); ?>" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <div class="form-group"><label>Consultation Remark</label><textarea name="consultation_remark" required><?php echo e($matter->consultation_remark); ?></textarea></div>
          <div class="form-group mt"><label>Risk Level</label><select name="risk_level" required><option value="">Select risk level</option><option value="low" <?php if($matter->risk_level==='low'): echo 'selected'; endif; ?>>LOW (1-4)</option><option value="medium" <?php if($matter->risk_level==='medium'): echo 'selected'; endif; ?>>MEDIUM (5-9)</option><option value="serious" <?php if($matter->risk_level==='serious'): echo 'selected'; endif; ?>>SERIOUS (10-12)</option><option value="high" <?php if($matter->risk_level==='high'): echo 'selected'; endif; ?>>HIGH (15-25)</option></select></div>
          <div class="form-group mt"><label>Attachment Upload</label><input type="file" name="consultation_attachment"></div>
          <?php if($matter->consultation_attachment_path): ?><p class="mt"><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->consultation_attachment_path)); ?>"><?php echo e($matter->consultation_attachment_original_name); ?></a></p><?php endif; ?>
          <button class="btn btn-primary mt">Save Consultation Update</button>
        </form>
      </div>
    </div>

    <div class="panel mt">
      <div class="panel-header"><div><h3>Final Advisory Draft</h3><p>Job becomes completed once final draft is uploaded.</p></div></div>
      <div class="panel-body">
        <?php if(!$matter->advisory_final_attachment_path): ?>
        <form method="post" action="<?php echo e(route('admin.matters.advisory.final',$matter)); ?>" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <div class="form-group"><label>Final Draft Attachment</label><input type="file" name="advisory_final" required></div>
          <button class="btn btn-gold mt">Submit Final Draft & Complete Advisory</button>
        </form>
        <?php else: ?>
          <p><strong>Final Advisory Document:</strong><br><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->advisory_final_attachment_path)); ?>"><?php echo e($matter->advisory_final_attachment_original_name); ?></a></p>
          <form method="post" action="<?php echo e(route('admin.matters.advisory.final',$matter)); ?>" enctype="multipart/form-data" class="mt">
            <?php echo csrf_field(); ?>
            <div class="form-group"><label>Replace Final Advisory Document</label><input type="file" name="advisory_final" required></div>
            <button class="btn btn-light mt">Upload Replacement</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>


<?php if($matter->isDispute()): ?>
<div class="panel">
  <div class="panel-header"><div><h3>Dispute Process</h3><p>No SLA clock. Court case closes by Case Closed button. No court case closes after response attachment upload.</p></div></div>
  <div class="panel-body">
    <div class="grid-2">
      <div class="card pad-card">
        <h3>Case Summary</h3>
        <p class="mt"><strong>Dispute:</strong><br><?php echo e($matter->dispute_summary ?: $matter->description); ?></p>
        <p class="mt"><strong>Remark:</strong><br><?php echo e($matter->dispute_remark ?: '-'); ?></p>
        <?php if($matter->dispute_is_court_case): ?>
          <p class="mt"><strong>Court Case Number:</strong><br><?php echo e($matter->dispute_court_case_number ?: '-'); ?></p>
          <p class="mt"><strong>Judge Name:</strong><br><?php echo e($matter->dispute_judge_name ?: '-'); ?></p>
          <p class="mt"><strong>Court Type:</strong><br><?php echo e($matter->disputeCourtTypeLabel()); ?></p>
          <p class="mt"><strong>Status:</strong><br><span class="badge <?php echo e($matter->dispute_court_status === 'completed' ? 'badge-info' : 'badge-approved'); ?>"><?php echo e($matter->disputeCourtStatusLabel()); ?></span></p>
        <?php else: ?>
          <?php $left = $matter->disputeLimitationDaysLeft(); ?>
          <p class="mt"><strong>Created Date:</strong><br><?php echo e($matter->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i')); ?></p>
          <p class="mt"><strong>Limitation Start Date:</strong><br><?php echo e(optional($matter->dispute_limitation_start_date)->format('d/m/Y') ?: '-'); ?></p>
          <p class="mt"><strong>Limitation Deadline:</strong><br><?php echo e(optional($matter->dispute_limitation_due_date)->format('d/m/Y') ?: '-'); ?></p>
          <p class="mt"><strong>Balance:</strong><br><?php if($left === null): ?>-<?php elseif($left > 0): ?><span class="badge badge-pending"><?php echo e($left); ?> day(s) left</span><?php elseif($left === 0): ?><span class="badge badge-rejected">Due today</span><?php else: ?><span class="badge badge-rejected">Overdue <?php echo e(abs($left)); ?> day(s)</span><?php endif; ?></p>
        <?php endif; ?>
      </div>

      <div class="card pad-card">
        <?php if($matter->dispute_is_court_case): ?>
          <h3>Court Case Update</h3>
          <?php if(!$matter->closed_at): ?>
          <form method="post" action="<?php echo e(route('admin.matters.dispute.court.update',$matter)); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="form-group"><label>Status</label><select name="dispute_court_status" required><option value="pending" <?php if($matter->dispute_court_status==='pending'): echo 'selected'; endif; ?>>Pending</option><option value="completed" <?php if($matter->dispute_court_status==='completed'): echo 'selected'; endif; ?>>Completed</option></select></div>
            <div class="form-group mt"><label>Judge Name</label><input name="dispute_judge_name" value="<?php echo e($matter->dispute_judge_name); ?>" placeholder="Update current judge name"></div>
            <div class="form-group mt"><label>Date</label><input type="date" name="log_date" value="<?php echo e(now('Asia/Kuala_Lumpur')->format('Y-m-d')); ?>" required><small>System saves current timestamp when submitted.</small></div>
            <div class="form-group mt"><label>Remark</label><textarea name="remark" required></textarea></div>
            <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="attachment"></div>
            <button class="btn btn-primary mt">Save Court Update</button>
          </form>
          <form method="post" action="<?php echo e(route('admin.matters.dispute.close',$matter)); ?>" class="mt" onsubmit="return confirm('Close this dispute case as completed?')"><?php echo csrf_field(); ?><button class="btn btn-gold">Case Closed</button></form>
          <?php else: ?>
            <p class="muted">This court dispute case is completed.</p>
          <?php endif; ?>
        <?php else: ?>
          <h3>No Court Case Response</h3>
          <?php if(!$matter->closed_at): ?>
          <form method="post" action="<?php echo e(route('admin.matters.dispute.limitation',$matter)); ?>">
            <?php echo csrf_field(); ?>
            <div class="choice-card"><label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="no_date" <?php if($matter->dispute_limitation_mode!=='date'): echo 'checked'; endif; ?> onchange="syncDisputeLimitation()"> No Date — count from today</label><label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="date" <?php if($matter->dispute_limitation_mode==='date'): echo 'checked'; endif; ?> onchange="syncDisputeLimitation()"> Date — count from selected date</label></div>
            <div class="form-group mt" id="disputeLimitationDateWrap" style="display:<?php echo e($matter->dispute_limitation_mode==='date' ? 'block' : 'none'); ?>"><label>Selected Start Date</label><input type="date" name="dispute_limitation_start_date" value="<?php echo e(optional($matter->dispute_limitation_start_date)->format('Y-m-d') ?: now('Asia/Kuala_Lumpur')->format('Y-m-d')); ?>"></div>
            <button class="btn btn-light mt">Update Limitation Deadline</button>
          </form>
          <form method="post" action="<?php echo e(route('admin.matters.dispute.response',$matter)); ?>" enctype="multipart/form-data" class="mt-xl">
            <?php echo csrf_field(); ?>
            <div class="form-group"><label>Response Attachment</label><input type="file" name="response_attachment" required></div>
            <div class="form-group mt"><label>Remark Optional</label><textarea name="remark"></textarea></div>
            <button class="btn btn-gold mt">Submit Attachment & Close Job</button>
          </form>
          <?php else: ?>
            <p><strong>Response Attachment:</strong><br><?php if($matter->dispute_response_attachment_path): ?><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->dispute_response_attachment_path)); ?>"><?php echo e($matter->dispute_response_attachment_original_name); ?></a><?php else: ?> - <?php endif; ?></p>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel mt">
      <div class="panel-header"><div><h3>Dispute Logs</h3><p>Date, timestamp, remark and attachment evidence.</p></div></div>
      <div class="panel-body">
        <?php $__empty_1 = true; $__currentLoopData = $matter->disputeLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="remark-card admin"><strong><?php echo e(ucwords(str_replace('_',' ', $log->log_type))); ?> <?php if($log->court_status): ?> · <?php echo e(ucfirst($log->court_status)); ?> <?php endif; ?></strong><p><?php echo e($log->remark ?: '-'); ?></p><?php if($log->judge_name): ?><p><strong>Judge:</strong> <?php echo e($log->judge_name); ?></p><?php endif; ?> <?php if($log->attachment_path): ?><p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($log->attachment_path)); ?>"><?php echo e($log->attachment_original_name); ?></a></p><?php endif; ?><span><?php echo e(optional($log->log_date)->format('d/m/Y')); ?> · <?php echo e($log->created_at->timezone('Asia/Kuala_Lumpur')->format('H:i:s')); ?></span></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <p class="muted">No dispute log yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if($matter->isContract() && $matter->coo_status==='approved'): ?>
<div class="panel">
  <div class="panel-header"><div><h3>Contract Agreement Process Table</h3><p>Clause remark, internal approval, final draft, faircopy and duly stamped stages.</p></div><span class="badge <?php echo e($matter->clause_locked?'badge-approved':'badge-pending'); ?>"><?php echo e($matter->clause_locked?'Clause Locked':'Clause Open'); ?></span></div>
  <div class="workflow-table-wrap">
    <table class="workflow-table">
      <thead>
        <tr>
          <th>Remark Clause</th>
          <th>Internal Approve</th>
          <th>Final Draft</th>
          <th>Upload Faircopy</th>
          <th>Duly Stamp</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <?php if(!$matter->clause_locked): ?>
            <form method="post" action="<?php echo e(route('admin.matters.clause.store',$matter)); ?>" enctype="multipart/form-data" id="clauseRemarkForm">
              <?php echo csrf_field(); ?>
              <label>Admin Clause Remark</label>
              <textarea name="content" required placeholder="Type admin clause remark here. Click Save Remark to log it with date and time."></textarea>
              <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="attachment"></div>
            </form>
            <form method="post" action="<?php echo e(route('admin.matters.clause.proceed',$matter)); ?>" id="clauseProceedForm"><?php echo csrf_field(); ?></form>
            <div class="actions-row mt clause-action-row">
              <button class="btn btn-gold" type="submit" form="clauseRemarkForm">Save Remark</button>
              <button class="btn btn-light" type="button" onclick="openRequestModal()">Request</button>
              <button class="btn btn-primary" type="submit" form="clauseProceedForm">Proceed</button>
            </div>
            <?php else: ?>
              <p class="muted">Clause remark area locked. Rejected final draft or internal rejection will reopen this section.</p>
            <?php endif; ?>

            <div class="remark-stack mt">
              <?php $__currentLoopData = $matter->clauseLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="remark-card <?php echo e($log->role==='admin'?'admin':'client'); ?>">
                  <strong><?php echo e(strtoupper($log->role)); ?> · <?php echo e(str_replace('_',' ', $log->type)); ?></strong>
                  <p><?php echo e($log->content); ?></p>
                  <?php if($log->attachment_path): ?><a class="file-link" target="_blank" href="<?php echo e($fileUrl($log->attachment_path)); ?>"><?php echo e($log->attachment_original_name); ?></a><?php endif; ?>
                  <span><?php echo e($log->created_at->format('d/m/Y H:i')); ?></span>
                </div>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              <?php $__currentLoopData = $matter->infoRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="remark-card request">
                  <strong>ADMIN REQUEST TO CLIENT</strong>
                  <p><?php echo e($info->message); ?></p>
                  <?php if($info->attachment_path): ?><a class="file-link" target="_blank" href="<?php echo e($fileUrl($info->attachment_path)); ?>"><?php echo e($info->attachment_original_name); ?></a><?php endif; ?>
                  <span><?php echo e($info->created_at->format('d/m/Y H:i')); ?></span>
                  <?php if($info->status==='replied'): ?>
                    <div class="reply-inside"><strong>CLIENT REPLY</strong><p><?php echo e($info->client_reply); ?></p><?php if($info->client_attachment_path): ?><a class="file-link" target="_blank" href="<?php echo e($fileUrl($info->client_attachment_path)); ?>"><?php echo e($info->client_attachment_original_name); ?></a><?php endif; ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
          </td>
          <td>
            <?php if($matter->clause_locked && $matter->internal_status!=='approved'): ?>
              <form method="post" action="<?php echo e(route('admin.matters.internal.approve',$matter)); ?>"><?php echo csrf_field(); ?><button class="btn btn-gold">Approved</button></form>
              <button class="btn btn-danger mt" type="button" onclick="openInternalRejectModal()">Rejected</button>
            <?php elseif($matter->internal_status==='approved'): ?>
              <span class="badge badge-approved">Approved</span>
            <?php else: ?>
              <p class="muted">Click Proceed first.</p>
            <?php endif; ?>
            <?php $__currentLoopData = $matter->clauseLogs->where('type','internal_reject_remark'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rejectLog): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="remark-card internal mt"><strong>Internal Reject</strong><p><?php echo e($rejectLog->content); ?></p><span><?php echo e($rejectLog->created_at->format('d/m/Y H:i')); ?></span></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </td>
          <td>
            <?php $canUploadFinalDraft = $matter->internal_status==='approved' && !in_array($matter->client_final_status, ['pending','approved'], true); ?>
            <?php if($canUploadFinalDraft): ?>
              <form method="post" action="<?php echo e(route('admin.matters.final.upload',$matter)); ?>" enctype="multipart/form-data" class="mb">
                <?php echo csrf_field(); ?>
                <label>Final Draft Attachment</label>
                <input type="file" name="final_draft" required>
                <label class="mt">Remark Optional</label>
                <textarea name="remark" placeholder="This remark will display to client."></textarea>
                <button class="btn btn-primary mt">Upload Final Draft & Stop SLA</button>
              </form>
            <?php elseif($matter->internal_status!=='approved'): ?>
              <p class="muted">Internal approve required.</p>
            <?php elseif($matter->client_final_status==='pending'): ?>
              <p class="muted">Final draft already uploaded. Waiting for client response.</p>
            <?php elseif($matter->client_final_status==='approved'): ?>
              <p class="muted">Client approved final draft. Final draft upload is closed.</p>
            <?php endif; ?>
            <?php $__currentLoopData = $matter->finalDrafts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $draft): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="final-card <?php echo e($draft->client_status); ?>">
                <strong>SLA <?php echo e($draft->sla_cycle); ?> · Final Draft v<?php echo e($draft->version); ?></strong>
                <p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($draft->path)); ?>"><?php echo e($draft->original_name); ?></a></p>
                <?php if($draft->remark): ?><p><?php echo e($draft->remark); ?></p><?php endif; ?>
                <p>SLA used: <?php echo e($draft->sla_business_days_used); ?> working day(s)</p>
                <span>Status: <?php echo e(ucfirst($draft->client_status)); ?></span>
                <?php if($draft->client_reject_remark): ?><p class="mt"><strong>Client reject remark:</strong><br><?php echo e($draft->client_reject_remark); ?></p><?php endif; ?>
              </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </td>
          <td>
            <?php $hasFaircopy = $matter->faircopies->count() > 0; ?>
            <?php if($matter->client_final_status==='approved' && !$hasFaircopy): ?>
              <form method="post" action="<?php echo e(route('admin.matters.faircopy.upload',$matter)); ?>" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <label>Faircopy</label>
                <input type="file" name="faircopy" required>
                <button class="btn btn-primary mt">Upload Faircopy</button>
              </form>
            <?php elseif($matter->client_final_status==='approved' && $hasFaircopy): ?>
              <button class="btn btn-light" type="button" onclick="toggleFaircopyEdit()">Edit Faircopy</button>
              <form method="post" action="<?php echo e(route('admin.matters.faircopy.upload',$matter)); ?>" enctype="multipart/form-data" id="faircopyEditForm" class="mt" style="display:none">
                <?php echo csrf_field(); ?>
                <label>Replace / Upload Updated Faircopy</label>
                <input type="file" name="faircopy" required>
                <button class="btn btn-primary mt">Submit Updated Faircopy</button>
              </form>
            <?php else: ?>
              <p class="muted">Waiting client approved final draft.</p>
            <?php endif; ?>
            <?php $__currentLoopData = $matter->faircopies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $faircopy): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="remark-card admin mt"><strong>Faircopy</strong><p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($faircopy->path)); ?>"><?php echo e($faircopy->original_name); ?></a></p><span><?php echo e($faircopy->created_at->format('d/m/Y H:i')); ?></span></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </td>
          <td>
            <?php $__empty_1 = true; $__currentLoopData = $matter->dulyStamps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $duly): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <div class="remark-card client"><strong>Duly Stamped</strong><p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($duly->path)); ?>"><?php echo e($duly->original_name); ?></a></p><span><?php echo e($duly->created_at->format('d/m/Y H:i')); ?></span></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <p class="muted">Waiting client upload duly stamp.</p>
            <?php endif; ?>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-3">
  <div class="panel">
    <div class="panel-header"><div><h3>Relevant Information</h3><p>Submit to mark this job as completed. Obligation tracking will continue for admin.</p></div></div>
    <div class="panel-body">
      <?php if($matter->dulyStamps->count()): ?>
      <form method="post" action="<?php echo e(route('admin.matters.contract.complete',$matter)); ?>" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="form-group"><label>Parties</label><textarea name="contract_parties" required placeholder="Example: LCISB and Vendor / Partner name"><?php echo e($matter->contract_parties); ?></textarea></div>
        <div class="form-group mt"><label>Date of Agreement</label><input type="date" name="date_of_agreement" id="dateOfAgreement" value="<?php echo e(optional($matter->date_of_agreement)->format('Y-m-d') ?: now('Asia/Kuala_Lumpur')->format('Y-m-d')); ?>" required></div>
        <div class="form-group mt"><label>Expiry Date</label><input type="date" name="expiry_date" id="expiryDate" value="<?php echo e(optional($matter->expiry_date)->format('Y-m-d')); ?>" required></div>
        <div class="form-group mt"><label>Name of Agreement</label><input name="agreement_name" value="<?php echo e($matter->agreement_name); ?>" required></div>
        <div class="form-group mt"><label>Duration of Agreement</label><input id="agreementDurationDisplay" value="<?php echo e($matter->agreement_duration); ?>" readonly placeholder="Auto calculated from Date of Agreement and Expiry Date"><small>System auto calculates this duration.</small></div>
        <div class="form-group mt"><label>Value (RM)</label><input type="number" step="0.01" name="contract_value" value="<?php echo e($matter->contract_value); ?>"></div>
        <div class="form-group mt"><label>Other Terms and Conditions</label><textarea name="other_terms"><?php echo e($matter->other_terms); ?></textarea></div>
        <div class="form-group mt"><label>Attachment Uploads</label><input type="file" name="attachment"></div>
        <?php if($matter->relevant_attachment_path): ?><p class="mt"><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->relevant_attachment_path)); ?>"><?php echo e($matter->relevant_attachment_original_name); ?></a></p><?php endif; ?>
        <button class="btn btn-gold mt">Submit Relevant Info & Complete Job</button>
      </form>
      <?php else: ?>
        <p class="muted">Available after client uploads duly stamped document.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div><h3>Documents Received</h3><p>Uploads from client.</p></div></div>
    <div class="panel-body">
      <?php $__currentLoopData = $matter->attachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($a->path)); ?>"><?php echo e($a->original_name); ?></a></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      <?php $__currentLoopData = $matter->infoRequests->where('client_attachment_path','!=',null); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($info->client_attachment_path)); ?>"><?php echo e($info->client_attachment_original_name); ?></a></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      <?php $__currentLoopData = $matter->dulyStamps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><a class="file-link" target="_blank" href="<?php echo e($fileUrl($d->path)); ?>"><?php echo e($d->original_name); ?></a></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div><h3>Final Report</h3><p>Small summary for contract file.</p></div></div>
    <div class="panel-body">
      <?php $approvedDraft = $matter->finalDrafts->firstWhere('client_status','approved'); ?>
      <p><strong>Approved Final Draft:</strong><br><?php if($approvedDraft): ?><a class="file-link" target="_blank" href="<?php echo e($fileUrl($approvedDraft->path)); ?>"><?php echo e($approvedDraft->original_name); ?></a><?php else: ?> - <?php endif; ?></p>
      <p class="mt"><strong>Duly Stamp:</strong><br><?php echo e($matter->dulyStamps->first()?->original_name ?: '-'); ?></p>
      <p class="mt"><strong>Agreement Name:</strong><br><?php echo e($matter->agreement_name ?: '-'); ?></p>
      <p class="mt"><strong>Parties:</strong><br><?php echo e($matter->contract_parties ?: '-'); ?></p>
      <p class="mt"><strong>Date of Agreement:</strong><br><?php echo e(optional($matter->date_of_agreement)->format('d/m/Y') ?: '-'); ?></p>
      <p class="mt"><strong>Expiry Contract:</strong><br><?php echo e(optional($matter->expiry_date)->format('d/m/Y') ?: '-'); ?></p>
      <p class="mt"><strong>Duration of Agreement:</strong><br><?php echo e($matter->agreement_duration ?: '-'); ?></p>
      <p class="mt"><strong>SLA Log:</strong></p>
      <?php $__empty_1 = true; $__currentLoopData = $matter->finalDrafts->sortBy('sla_cycle'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $draft): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><p>SLA <?php echo e($draft->sla_cycle); ?>: <?php echo e($draft->sla_business_days_used); ?> working day(s)</p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p>-</p><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="modal-backdrop" id="requestModal">
  <div class="modal"><div class="modal-header"><h3>Request Client Details</h3><button type="button" class="close-btn" onclick="closeRequestModal()">×</button></div><div class="modal-body">
    <form method="post" action="<?php echo e(route('admin.matters.info.request',$matter)); ?>" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <div class="form-group"><label>Request Remark</label><textarea name="message" required></textarea></div>
      <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="attachment"></div>
      <div class="actions-row mt"><button class="btn btn-primary">Submit Request</button><button class="btn btn-light" type="button" onclick="closeRequestModal()">Undo / Close</button></div>
    </form>
  </div></div>
</div>

<div class="modal-backdrop" id="internalRejectModal">
  <div class="modal"><div class="modal-header"><h3>Internal Reject Remark</h3><button type="button" class="close-btn" onclick="closeInternalRejectModal()">×</button></div><div class="modal-body">
    <form method="post" action="<?php echo e(route('admin.matters.internal.reject',$matter)); ?>">
      <?php echo csrf_field(); ?>
      <div class="form-group"><label>Reject Remark</label><textarea name="remark" required></textarea></div>
      <div class="actions-row mt"><button class="btn btn-danger">Submit Rejected</button><button class="btn btn-light" type="button" onclick="closeInternalRejectModal()">Cancel</button></div>
    </form>
  </div></div>
</div>

<script>
function openRequestModal(){ document.getElementById('requestModal').classList.add('active'); }
function closeRequestModal(){ document.getElementById('requestModal').classList.remove('active'); }
function openInternalRejectModal(){ document.getElementById('internalRejectModal').classList.add('active'); }
function closeInternalRejectModal(){ document.getElementById('internalRejectModal').classList.remove('active'); }
function toggleFaircopyEdit(){
  const form = document.getElementById('faircopyEditForm');
  if(form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
function toggleManagementReject(){
  const form = document.getElementById('managementRejectForm');
  if(form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
function syncDisputeLimitation(){
  const checked = document.querySelector('input[name="dispute_limitation_mode"]:checked');
  const wrap = document.getElementById('disputeLimitationDateWrap');
  if(wrap && checked) wrap.style.display = checked.value === 'date' ? 'block' : 'none';
}
async function refreshMatterSla(){
  const box = document.querySelector('[data-sla-url]');
  if(!box) return;
  try{
    const res = await fetch(box.dataset.slaUrl, {headers:{'Accept':'application/json'}});
    if(!res.ok) return;
    const data = await res.json();
    const map = {
      '[data-sla-status]': data.running ? 'Running' : 'Stopped',
      '[data-sla-target]': data.target,
      '[data-sla-cycle]': data.cycle,
      '[data-sla-total]': data.total_used,
      '[data-sla-remaining]': data.remaining,
      '[data-sla-time]': data.malaysia_time,
    };
    Object.entries(map).forEach(([selector,value]) => {
      const el = box.querySelector(selector);
      if(el) el.textContent = value;
    });
  }catch(e){}
}

function malaysiaNowString(){
  return new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Kuala_Lumpur',
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit',
    hour12: false
  }).format(new Date()).replace(',', '');
}
function tickMatterMalaysiaClock(){
  const timeEl = document.querySelector('[data-sla-time]');
  if(timeEl) timeEl.textContent = malaysiaNowString();
}

(function(){
  const cat = document.getElementById('advisoryCategory');
  const wrap = document.getElementById('advisoryOtherWrap');
  const form = document.getElementById('advisoryCategoryForm');
  const saved = document.getElementById('advisoryCategorySaved');
  if(!cat || !form) return;
  function syncOther(){ if(wrap) wrap.style.display = cat.value === 'others' ? 'block' : 'none'; }
  async function autosave(){
    syncOther();
    if(!cat.value) return;
    try{
      const fd = new FormData(form);
      const res = await fetch(form.action, {method:'POST', body:fd, headers:{'Accept':'application/json'}});
      if(res.ok && saved){ saved.style.display='block'; setTimeout(()=>location.reload(), 700); }
    }catch(e){}
  }
  cat.addEventListener('change', autosave);
  syncOther();
})();

setInterval(tickMatterMalaysiaClock, 1000);
setInterval(refreshMatterSla, 30000);
tickMatterMalaysiaClock();
refreshMatterSla();
</script>

<script>
(function(){
  const start = document.getElementById('dateOfAgreement');
  const end = document.getElementById('expiryDate');
  const out = document.getElementById('agreementDurationDisplay');
  if (!start || !end || !out) return;
  function plural(n, word){ return n + ' ' + word + (n > 1 ? 's' : ''); }
  function syncAgreementDuration(){
    if (!start.value || !end.value) { out.value = ''; return; }
    const sDate = new Date(start.value + 'T00:00:00');
    const eDate = new Date(end.value + 'T00:00:00');
    if (eDate < sDate) { out.value = 'Invalid date range'; return; }
    let years = eDate.getFullYear() - sDate.getFullYear();
    let months = eDate.getMonth() - sDate.getMonth();
    let days = eDate.getDate() - sDate.getDate();
    if (days < 0) { months--; days += new Date(eDate.getFullYear(), eDate.getMonth(), 0).getDate(); }
    if (months < 0) { years--; months += 12; }
    const parts = [];
    if (years) parts.push(plural(years, 'year'));
    if (months) parts.push(plural(months, 'month'));
    if (days) parts.push(plural(days, 'day'));
    out.value = parts.length ? parts.join(' ') : '0 days';
  }
  start.addEventListener('change', syncAgreementDuration);
  end.addEventListener('change', syncAgreementDuration);
  syncAgreementDuration();
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/admin/matters/show.blade.php ENDPATH**/ ?>