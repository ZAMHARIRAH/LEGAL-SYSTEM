<?php $__env->startSection('title','Client Dashboard'); ?>
<?php $__env->startSection('page_title','Client Dashboard'); ?>
<?php $__env->startSection('page_subtitle','Active requests display here until completed. Completed jobs move to List of Requests.'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid compact-stats">
  <div class="stat-card"><div class="stat-label">Active Request</div><div class="stat-value"><?php echo e($active->count()); ?></div><div class="stat-sub">Not completed yet</div></div>
  <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value"><?php echo e($completed->count()); ?></div><div class="stat-sub">Recent closed jobs</div></div>
  <div class="stat-card"><div class="stat-label">Submit</div><div class="stat-value">+</div><div class="stat-sub"><a href="<?php echo e(route('client.requests.create')); ?>">New Legal Request</a></div></div>
</div>

<div class="panel dashboard-queue-panel">
  <div class="panel-header">
    <div><h3>Active Requests</h3><p>Request belum completed.</p></div>
    <a class="btn btn-primary" href="<?php echo e(route('client.requests.create')); ?>">Submit Request</a>
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table">
      <thead><tr><th>Matter ID</th><th>Type</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead>
      <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $active; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $matter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <tr>
            <td class="matter-id"><?php echo e($matter->matter_id); ?></td>
            <td><?php echo e($matter->typeLabel()); ?></td>
            <td><?php echo $__env->make('partials.status',['matter'=>$matter], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
            <td><?php echo e($matter->updated_at->format('d/m/Y H:i')); ?></td>
            <td class="action-cell"><a class="btn btn-light" href="<?php echo e(route('client.requests.show',$matter)); ?>">View</a></td>
          </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <tr><td colspan="5">No active request.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/client/dashboard.blade.php ENDPATH**/ ?>