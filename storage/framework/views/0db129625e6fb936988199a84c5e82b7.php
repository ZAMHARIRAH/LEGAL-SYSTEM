<?php $__env->startSection('title','Add New Dispute Case'); ?>
<?php $__env->startSection('page_title','Add New Dispute Case'); ?>
<?php $__env->startSection('page_subtitle','Dispute matters are created by admin only. No SLA clock is applied.'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel">
  <div class="panel-header"><div><h3>Dispute Case Form</h3><p>Fill in dispute details, court case status, limitation deadline and related attachments.</p></div></div>
  <div class="panel-body">
    <form method="post" action="<?php echo e(route('admin.matters.dispute.store')); ?>" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <div class="grid-2 compact-grid">
        <div class="form-group"><label>Parties</label><textarea name="dispute_parties" required placeholder="Example: LCISB vs Vendor / Parent / External Party"><?php echo e(old('dispute_parties')); ?></textarea></div>
        <div class="form-group"><label>Date Received</label><input type="date" name="dispute_date_received" value="<?php echo e(old('dispute_date_received', now('Asia/Kuala_Lumpur')->format('Y-m-d'))); ?>" required></div>
      </div>
      <div class="form-group mt"><label>Dispute</label><textarea name="dispute_summary" required placeholder="Summarise the dispute issue."><?php echo e(old('dispute_summary')); ?></textarea></div>
      <div class="form-group mt"><label>Remark</label><textarea name="dispute_remark" placeholder="Internal remark / background note."><?php echo e(old('dispute_remark')); ?></textarea></div>
      <div class="form-group mt"><label>Attachment Upload</label><input type="file" name="attachment"></div>

      <div class="choice-card mt-xl">
        <label class="choice-line"><input type="radio" name="dispute_case_kind" value="court" checked onchange="syncCaseKind()"> Court Case</label>
        <label class="choice-line"><input type="radio" name="dispute_case_kind" value="no_court" onchange="syncCaseKind()"> No Court Case</label>
      </div>

      <div id="courtCaseBlock" class="nested-card mt">
        <h3>Court Case Details</h3>
        <div class="grid-2 compact-grid mt">
          <div class="form-group"><label>Court Case Number</label><input name="dispute_court_case_number" value="<?php echo e(old('dispute_court_case_number')); ?>" placeholder="Example: BA-A72NCvC-00-0000"></div>
          <div class="form-group"><label>Judge Name</label><input name="dispute_judge_name" value="<?php echo e(old('dispute_judge_name')); ?>" placeholder="Example: YA / Tuan / Puan Judge Name"></div>
        </div>
        <div class="grid-2 compact-grid mt">
          <div class="form-group"><label>Status</label><select name="dispute_court_status"><option value="pending">Pending</option><option value="completed">Completed</option></select></div>
          <div class="form-group"><label>Court Type</label><select name="dispute_court_type" id="courtType" onchange="syncCourtType()"><option value="magistrate">Magistrate</option><option value="sessions">Sessions</option><option value="high_court">High Court</option><option value="custom">Add New Option</option></select></div>
        </div>
        <div class="form-group mt" id="customCourtTypeWrap" style="display:none"><label>New Court Type / Checkbox Option</label><input name="dispute_court_type_custom" placeholder="Example: Industrial Court / Tribunal"></div>
        <div class="grid-2 compact-grid mt">
          <div class="form-group"><label>Judge Name for This Log</label><input name="court_log_judge_name" value="<?php echo e(old('court_log_judge_name')); ?>" placeholder="Leave blank if same as current judge"></div>
          <div class="form-group"><label>Log Date</label><input type="date" name="court_log_date" value="<?php echo e(now('Asia/Kuala_Lumpur')->format('Y-m-d')); ?>"><small>System will save this with current timestamp.</small></div>
          </div>
        <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="court_log_attachment"></div>
        <div class="form-group mt"><label>Remark Log</label><textarea name="court_log_remark" placeholder="Court update remark. Saved with date and time log."></textarea></div>
      </div>

      <div id="noCourtBlock" class="nested-card mt" style="display:none">
        <h3>No Court Case Details</h3>
        <p class="muted">Limitation deadline uses 7 working days. Weekends and admin-managed public holidays are skipped.</p>
        <div class="choice-card mt">
          <label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="no_date" checked onchange="syncLimitationMode()"> No Date — count 7 working days from created date</label>
          <label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="date" onchange="syncLimitationMode()"> Date — count 7 working days from selected date</label>
        </div>
        <div class="form-group mt" id="limitationDateWrap" style="display:none"><label>Selected Start Date</label><input type="date" name="dispute_limitation_start_date" value="<?php echo e(now('Asia/Kuala_Lumpur')->format('Y-m-d')); ?>"></div>
      </div>

      <div class="actions-row mt-xl"><button class="btn btn-primary">Create Dispute Case</button><a class="btn btn-light" href="<?php echo e(route('admin.matters.index',['type'=>'dispute'])); ?>">Cancel</a></div>
    </form>
  </div>
</div>
<script>
function checkedValue(name){ const el = document.querySelector('input[name="'+name+'"]:checked'); return el ? el.value : null; }
function syncCaseKind(){
  const kind = checkedValue('dispute_case_kind');
  document.getElementById('courtCaseBlock').style.display = kind === 'court' ? 'block' : 'none';
  document.getElementById('noCourtBlock').style.display = kind === 'no_court' ? 'block' : 'none';
}
function syncCourtType(){ document.getElementById('customCourtTypeWrap').style.display = document.getElementById('courtType').value === 'custom' ? 'block' : 'none'; }
function syncLimitationMode(){ document.getElementById('limitationDateWrap').style.display = checkedValue('dispute_limitation_mode') === 'date' ? 'block' : 'none'; }
syncCaseKind(); syncCourtType(); syncLimitationMode();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/admin/matters/create-dispute.blade.php ENDPATH**/ ?>