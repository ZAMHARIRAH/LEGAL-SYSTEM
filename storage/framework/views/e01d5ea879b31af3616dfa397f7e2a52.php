<?php $__env->startSection('title','Matter Management'); ?>
<?php $__env->startSection('page_title','Matter Management'); ?>
<?php $__env->startSection('page_subtitle','Request list separated by module: Contract Agreement, Advisory and Dispute.'); ?>
<?php $__env->startSection('content'); ?>
<?php $activeType = request('type'); $showSlaColumn = !in_array($activeType, ['advisory','dispute'], true); ?>
<div class="panel">
  <div class="panel-header"><div><h3>All Matters</h3><p>Use module filter to view request by type.</p></div><?php if(request('type')==='advisory'): ?><a class="btn btn-primary" href="<?php echo e(route('admin.matters.advisory.create')); ?>">Manual Advisory Input</a><?php endif; ?> <?php if(request('type')==='dispute'): ?><a class="btn btn-primary" href="<?php echo e(route('admin.matters.dispute.create')); ?>">Add New Case</a><?php endif; ?></div>
  <div class="panel-body">
    <form class="actions-row">
      <select name="type">
        <option value="">All Type</option>
        <option value="contract_agreement" <?php if(request('type')==='contract_agreement'): echo 'selected'; endif; ?>>Contract Agreement</option>
        <option value="advisory" <?php if(request('type')==='advisory'): echo 'selected'; endif; ?>>Advisory</option>
        <option value="dispute" <?php if(request('type')==='dispute'): echo 'selected'; endif; ?>>Dispute</option>
      </select>
      <button class="btn btn-primary">Filter</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <?php if($activeType === 'dispute'): ?>
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Case Type</th><th>Court Case Number</th><th>Court Type</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
      <?php elseif($activeType === 'advisory'): ?>
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Admin Approval</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
      <?php else: ?>
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Management</th><th>Status</th><?php if($showSlaColumn): ?><th>SLA Business Days</th><?php endif; ?><th>Created</th><th>Action</th></tr></thead>
      <?php endif; ?>
      <tbody>
      <?php $__currentLoopData = $matters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $matter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
          <td class="matter-id"><?php echo e($matter->matter_id); ?></td>
          <td><?php echo e($matter->client->name); ?></td>
          <td><?php echo e($matter->typeLabel()); ?></td>
          <?php if($activeType === 'dispute'): ?>
            <td><?php echo e($matter->dispute_is_court_case ? 'Court Case' : 'No Court Case'); ?></td>
            <td><?php echo e($matter->dispute_is_court_case ? ($matter->dispute_court_case_number ?: '-') : '-'); ?></td>
            <td><?php echo e($matter->dispute_is_court_case ? $matter->disputeCourtTypeLabel() : '-'); ?></td>
          <?php elseif($activeType === 'advisory'): ?>
            <td><?php echo e($matter->coo_status === 'approved' ? 'Approved by Admin' : ucfirst($matter->coo_status)); ?></td>
          <?php else: ?>
            <td><?php echo e(ucfirst($matter->coo_status)); ?></td>
          <?php endif; ?>
          <td><?php echo $__env->make('partials.status',['matter'=>$matter], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
          <?php if($showSlaColumn): ?><td><?php if($matter->isContract()): ?> <?php echo e($matter->sla_total_business_days); ?> <?php if($matter->sla_running_started_at): ?><span class="badge badge-pending">Running</span><?php endif; ?> <?php else: ?> - <?php endif; ?></td><?php endif; ?>
          <td><?php echo e($matter->created_at->format('d/m/Y')); ?></td>
          <td><a class="btn btn-light" href="<?php echo e(route('admin.matters.show',$matter)); ?>">Open</a></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </tbody>
    </table>
  </div>
  <div class="panel-body"><?php echo e($matters->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/admin/matters/index.blade.php ENDPATH**/ ?>