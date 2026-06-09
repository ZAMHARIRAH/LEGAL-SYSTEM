<?php $__env->startSection('title','Submit Legal Request'); ?>
<?php $__env->startSection('page_title','Submit Legal Request'); ?>
<?php $__env->startSection('page_subtitle','Client submits Contract Agreement or Advisory request. Dispute is managed internally by admin.'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel">
  <div class="panel-header"><div><h3>Request Form</h3><p>Question fields will change based on selected request type.</p></div></div>
  <div class="panel-body">
    <form method="post" action="<?php echo e(route('client.requests.store')); ?>" enctype="multipart/form-data"><?php echo csrf_field(); ?>
      <div class="form-grid">
        <div class="form-group"><label>Type of Request</label><select name="type" id="requestType" required><option value="contract_agreement">Contract Agreement</option><option value="advisory">Advisory</option></select></div>
        <div class="form-group"><label>Deadline Urgency</label><select name="deadline_urgency" required><option>Normal</option><option>Urgent</option><option>Critical</option></select></div>
        <div class="form-group full"><label>Description of Request</label><textarea name="description" required placeholder="Explain the legal request clearly."></textarea></div>
        <div class="form-group full" id="clauseRemarkGroup"><label>Remark for Clause</label><textarea name="clause_remark" placeholder="Insert clause remark for Contract Agreement only."></textarea></div>
        <div class="form-group full"><label>Attachment</label><input type="file" name="attachment"></div>
      </div>
      <div class="actions-row mt"><button class="btn btn-primary">Submit Request</button><a class="btn btn-light" href="<?php echo e(route('client.dashboard')); ?>">Cancel</a></div>
    </form>
  </div>
</div>
<script>
(function(){
  const type = document.getElementById('requestType');
  const clause = document.getElementById('clauseRemarkGroup');
  function syncFields(){ clause.style.display = type.value === 'contract_agreement' ? 'block' : 'none'; }
  type.addEventListener('change', syncFields);
  syncFields();
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/client/requests/create.blade.php ENDPATH**/ ?>