<?php $__env->startSection('title','Create Manual Advisory'); ?>
<?php $__env->startSection('page_title','Manual Advisory Input'); ?>
<?php $__env->startSection('page_subtitle','Admin can create advisory directly and optionally complete consultation or final document in the same form.'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel">
  <div class="panel-header"><div><h3>Create Advisory Matter</h3><p>Final draft is optional. If uploaded now, the advisory job will be marked completed.</p></div></div>
  <div class="panel-body">
    <form method="post" action="<?php echo e(route('admin.matters.advisory.store')); ?>" enctype="multipart/form-data"><?php echo csrf_field(); ?>
      <div class="form-grid">
        <div class="form-group"><label>Client / Requester</label><select name="client_id" required><option value="">Select client</option><?php $__currentLoopData = $clients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $client): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($client->id); ?>"><?php echo e($client->name); ?> - <?php echo e($client->email); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
        <div class="form-group"><label>Deadline Urgency</label><select name="deadline_urgency" required><option>Normal</option><option>Urgent</option><option>Critical</option></select></div>
        <div class="form-group full"><label>Description of Request</label><textarea name="description" required placeholder="Manual advisory request description."></textarea></div>
        <div class="form-group full"><label>Initial Attachment Optional</label><input type="file" name="attachment"></div>
      </div>

      <div class="section-divider"><strong>Advisory Review Details</strong><span>Optional during creation</span></div>
      <div class="form-grid">
        <div class="form-group"><label>Category Issue</label><select name="advisory_category" id="manualAdvisoryCategory"><option value="">Select later</option><option value="contract_agreement">Contract / Agreement</option><option value="compliance_regulatory">Compliance / Regulatory</option><option value="ip">IP (Intellectual Properties)</option><option value="disputes">Disputes</option><option value="others">Others</option></select></div>
        <div class="form-group" id="manualOtherWrap" style="display:none"><label>Others Remark</label><input name="advisory_other_category" placeholder="State category issue"></div>
        <div class="form-group"><label>Risk Level</label><select name="risk_level"><option value="">Select later</option><option value="low">LOW (1-4)</option><option value="medium">MEDIUM (5-9)</option><option value="serious">SERIOUS (10-12)</option><option value="high">HIGH (15-25)</option></select></div>
        <div class="form-group full"><label>Consultation Remark Optional</label><textarea name="consultation_remark"></textarea></div>
        <div class="form-group full"><label>Consultation Attachment Optional</label><input type="file" name="consultation_attachment"></div>
        <div class="form-group full"><label>Final Draft Attachment Optional</label><input type="file" name="advisory_final"></div>
      </div>
      <div class="actions-row mt"><button class="btn btn-primary">Create Advisory Matter</button><a class="btn btn-light" href="<?php echo e(route('admin.matters.index',['type'=>'advisory'])); ?>">Cancel</a></div>
    </form>
  </div>
</div>
<script>
(function(){ const cat=document.getElementById('manualAdvisoryCategory'); const wrap=document.getElementById('manualOtherWrap'); function sync(){wrap.style.display=cat.value==='others'?'block':'none';} cat.addEventListener('change',sync); sync(); })();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/admin/matters/create-advisory.blade.php ENDPATH**/ ?>