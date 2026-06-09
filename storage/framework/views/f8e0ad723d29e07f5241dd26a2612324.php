<?php $__env->startSection('title',$matter->matter_id); ?>
<?php $__env->startSection('page_title',$matter->matter_id); ?>
<?php $__env->startSection('page_subtitle','Client request view. SLA is admin-only.'); ?>
<?php $__env->startSection('content'); ?>
<?php
  $fileUrl = function($path){ return route('legal.files.show', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]); };
?>
<div class="grid-2">
  <div class="panel">
    <div class="panel-header"><div><h3>Request Detail</h3><p><?php echo e($matter->typeLabel()); ?></p></div><?php echo $__env->make('partials.status',['matter'=>$matter], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    <div class="panel-body">
      <p><strong>Description:</strong><br><?php echo e($matter->description); ?></p>
      <?php if($matter->isContract()): ?><p class="mt"><strong>Clause Remark:</strong><br><?php echo e($matter->clause_remark ?: '-'); ?></p><?php endif; ?>
      <?php if($matter->isAdvisory()): ?>
        <p class="mt"><strong>Category Issue:</strong><br><?php echo e($matter->advisoryCategoryLabel()); ?> <?php if($matter->advisory_category==='others' && $matter->advisory_other_category): ?> - <?php echo e($matter->advisory_other_category); ?> <?php endif; ?></p>
        <p class="mt"><strong>Risk Level:</strong><br><span class="risk-badge risk-<?php echo e($matter->risk_level ?: 'none'); ?>"><?php echo e($matter->riskLevelLabel()); ?></span></p>
      <?php endif; ?>
      <p class="mt"><strong>Urgency:</strong> <?php echo e($matter->deadline_urgency); ?></p>
      <?php if($matter->coo_reject_remark): ?><p class="mt"><strong>Reject Remark:</strong><br><?php echo e($matter->coo_reject_remark); ?></p><?php endif; ?>
      <div class="progress-wrap mt"><div class="progress-label"><span>Progress</span><strong><?php echo e($matter->clientProgressPercent()); ?>%</strong></div><div class="progress-track"><div class="progress-fill" style="width:<?php echo e($matter->clientProgressPercent()); ?>%"></div></div></div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div><h3>Action Required</h3><p>Only current stage action will appear.</p></div></div>
    <div class="panel-body">

      <?php if($matter->isAdvisory()): ?>
        <div class="card pad-card mb">
          <h3>Legal Advisory Update</h3>
          <p class="mt"><strong>Category Issue:</strong><br><?php echo e($matter->advisoryCategoryLabel()); ?> <?php if($matter->advisory_category==='others' && $matter->advisory_other_category): ?> - <?php echo e($matter->advisory_other_category); ?> <?php endif; ?></p>
          <p class="mt"><strong>Consultation Remark:</strong><br><?php echo e($matter->consultation_remark ?: '-'); ?></p>
          <p class="mt"><strong>Risk Level:</strong><br><span class="risk-badge risk-<?php echo e($matter->risk_level ?: 'none'); ?>"><?php echo e($matter->riskLevelLabel()); ?></span></p>
          <?php if($matter->consultation_attachment_path): ?><p class="mt"><strong>Consultation Attachment:</strong><br><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->consultation_attachment_path)); ?>"><?php echo e($matter->consultation_attachment_original_name); ?></a></p><?php endif; ?>
          <?php if($matter->advisory_final_attachment_path): ?><p class="mt"><strong>Final Advisory Document:</strong><br><a class="file-link" target="_blank" href="<?php echo e($fileUrl($matter->advisory_final_attachment_path)); ?>"><?php echo e($matter->advisory_final_attachment_original_name); ?></a></p><?php endif; ?>
        </div>
      <?php endif; ?>

      <?php $__currentLoopData = $matter->infoRequests->where('status','pending'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <form method="post" action="<?php echo e(route('client.requests.info.reply',[$matter,$info])); ?>" enctype="multipart/form-data" class="card pad-card mb">
        <?php echo csrf_field(); ?>
        <label>Admin Request</label>
        <p class="mt"><?php echo e($info->message); ?></p>
        <?php if($info->attachment_path): ?><p class="mt"><a class="file-link" target="_blank" href="<?php echo e($fileUrl($info->attachment_path)); ?>"><?php echo e($info->attachment_original_name); ?></a></p><?php endif; ?>
        <div class="form-group mt"><label>Your Reply</label><textarea name="client_reply" required></textarea></div>
        <div class="form-group mt"><label>Upload Document Optional</label><input type="file" name="attachment"></div>
        <button class="btn btn-primary mt">Submit Reply</button>
      </form>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

      <?php $pendingDraft=$matter->finalDrafts->firstWhere('client_status','pending'); $approvedDraft=$matter->finalDrafts->firstWhere('client_status','approved'); ?>
      <?php if($pendingDraft): ?>
      <div class="card pad-card mb">
        <h3>Final Draft Received</h3>
        <p class="mt"><a class="file-link" target="_blank" href="<?php echo e($fileUrl($pendingDraft->path)); ?>"><?php echo e($pendingDraft->original_name); ?></a></p>
        <?php if($pendingDraft->remark): ?><p class="mt"><strong>Admin Remark:</strong><br><?php echo e($pendingDraft->remark); ?></p><?php endif; ?>
        <div class="actions-row mt">
          <form method="post" action="<?php echo e(route('client.requests.final.approve',$matter)); ?>"><?php echo csrf_field(); ?><button class="btn btn-gold">Approve Final Draft</button></form>
          <button class="btn btn-danger" type="button" onclick="toggleRejectRemark()">Reject Final Draft</button>
        </div>
        <form method="post" action="<?php echo e(route('client.requests.final.reject',$matter)); ?>" class="mt" id="clientRejectFinalForm" style="display:none">
          <?php echo csrf_field(); ?>
          <div class="form-group"><label>Reject Remark</label><textarea name="remark" required></textarea></div>
          <button class="btn btn-danger mt">Submit Reject Remark</button>
        </form>
      </div>
      <?php endif; ?>

      <?php if($approvedDraft): ?>
      <div class="card pad-card mb approved-card">
        <h3>Approved Final Draft</h3>
        <p class="mt"><a class="file-link" target="_blank" href="<?php echo e($fileUrl($approvedDraft->path)); ?>"><?php echo e($approvedDraft->original_name); ?></a></p>
        <?php if($approvedDraft->remark): ?><p class="mt"><strong>Admin Remark:</strong><br><?php echo e($approvedDraft->remark); ?></p><?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if($matter->status==='faircopy_uploaded_waiting_duly_stamped'): ?>
      <form method="post" action="<?php echo e(route('client.requests.duly.upload',$matter)); ?>" enctype="multipart/form-data" class="card pad-card">
        <?php echo csrf_field(); ?>
        <h3>Faircopy Received</h3>
        <?php $__currentLoopData = $matter->faircopies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p class="mt"><a class="file-link" target="_blank" href="<?php echo e($fileUrl($f->path)); ?>"><?php echo e($f->original_name); ?></a></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <div class="form-group mt"><label>Upload Duly Stamped</label><input type="file" name="duly_stamped" required></div>
        <button class="btn btn-primary mt">Submit Duly Stamped</button>
      </form>
      <?php endif; ?>

      <?php if($matter->infoRequests->where('status','pending')->isEmpty() && !$pendingDraft && $matter->status!=='faircopy_uploaded_waiting_duly_stamped'): ?>
        <p class="muted">No action required from you right now.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
function toggleRejectRemark(){
  const form = document.getElementById('clientRejectFinalForm');
  if(form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/client/requests/show.blade.php ENDPATH**/ ?>