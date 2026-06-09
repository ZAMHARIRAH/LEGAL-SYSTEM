<?php $__env->startSection('title','Admin Dashboard'); ?>
<?php $__env->startSection('page_title','Legal Admin Dashboard'); ?>
<?php $__env->startSection('page_subtitle','Pending work queue only. Completed or closed jobs are not displayed here.'); ?>
<?php $__env->startSection('content'); ?>
<?php $showSlaColumn = !in_array($type, ['advisory','dispute'], true); ?>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Open Matters</div><div class="stat-value"><?php echo e($stats['open']); ?></div><div class="stat-sub">Pending belum complete</div></div>
  <div class="stat-card"><div class="stat-label">Management Pending</div><div class="stat-value"><?php echo e($stats['management_pending']); ?></div><div class="stat-sub">Need approval/reject</div></div>
  <div class="stat-card"><div class="stat-label">Contract Pending</div><div class="stat-value"><?php echo e($stats['contract_pending']); ?></div><div class="stat-sub">Contract Agreement</div></div>
  <div class="stat-card"><div class="stat-label">Advisory + Dispute</div><div class="stat-value"><?php echo e($stats['advisory_pending'] + $stats['dispute_pending']); ?></div><div class="stat-sub">Reserved modules</div></div>
</div>

<div class="module-filter-bar">
    <a class="module-filter <?php echo e(!$type ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard')); ?>">All Pending <strong><?php echo e($stats['open']); ?></strong></a>
    <a class="module-filter <?php echo e($type==='contract_agreement' ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard',['type'=>'contract_agreement'])); ?>">Contract Agreement <strong><?php echo e($stats['contract_pending']); ?></strong></a>
    <a class="module-filter <?php echo e($type==='advisory' ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard',['type'=>'advisory'])); ?>">Advisory <strong><?php echo e($stats['advisory_pending']); ?></strong></a>
    <a class="module-filter <?php echo e($type==='dispute' ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard',['type'=>'dispute'])); ?>">Dispute <strong><?php echo e($stats['dispute_pending']); ?></strong></a>
</div>

<div class="panel dashboard-queue-panel">
  <div class="panel-header">
    <div><h3>Pending Work Queue</h3><p>Only requests that are not completed, closed, terminated, or expired.</p></div>
    <?php if($type==='advisory'): ?><a class="btn btn-primary" href="<?php echo e(route('admin.matters.advisory.create')); ?>">Manual Advisory Input</a><?php elseif($type==='dispute'): ?><a class="btn btn-primary" href="<?php echo e(route('admin.matters.dispute.create')); ?>">Add New Case</a><?php else: ?><a class="btn btn-primary" href="<?php echo e(route('admin.matters.index')); ?>">View All Matters</a><?php endif; ?>
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table dashboard-table-with-sla">
      <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Status</th><?php if($showSlaColumn): ?><th>SLA</th><?php endif; ?><th>Submitted</th><th>Action</th></tr></thead>
      <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $open; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $matter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <tr>
            <td class="matter-id"><?php echo e($matter->matter_id); ?></td>
            <td><?php echo e($matter->client->name); ?></td>
            <td><?php echo e($matter->typeLabel()); ?></td>
            <td><?php echo $__env->make('partials.status',['matter'=>$matter], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
            <?php if($showSlaColumn): ?>
            <td>
              <?php if($matter->isContract()): ?>
                <div class="sla-live-mini" data-sla-url="<?php echo e(route('admin.matters.sla',$matter)); ?>" data-sla-running="<?php echo e(($matter->sla_snapshot['running'] ?? false) ? 'Running' : 'Stopped'); ?>">
                  <strong data-sla-total><?php echo e($matter->sla_snapshot['total_used'] ?? 0); ?></strong>/<span data-sla-target><?php echo e($matter->sla_snapshot['target'] ?? 14); ?></span> working day(s)
                  <small data-sla-meta><span data-sla-running-label><?php echo e(($matter->sla_snapshot['running'] ?? false) ? 'Running' : 'Stopped'); ?></span> · MYT <span data-sla-time><?php echo e($matter->sla_snapshot['malaysia_time'] ?? now('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s')); ?></span></small>
                </div>
              <?php else: ?>
                <span class="muted">-</span>
              <?php endif; ?>
            </td>
            <?php endif; ?>
            <td><?php echo e($matter->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i')); ?></td>
            <td class="action-cell"><a class="btn btn-light" href="<?php echo e(route('admin.matters.show',$matter)); ?>">Open</a></td>
          </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <tr><td colspan="<?php echo e($showSlaColumn ? 7 : 6); ?>">No pending request.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel expiry-alert-panel mt-xl">
  <div class="panel-header">
    <div><h3>Contract Expiry Alert</h3><p>Shows completed contract agreements due in 5 days, and expired contracts for 5 days after expiry.</p></div>
    <a class="btn btn-light" href="<?php echo e(route('admin.obligations.index')); ?>">View Obligations</a>
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table expiry-table">
      <thead><tr><th>Matter ID</th><th>Client</th><th>Agreement</th><th>Expiry Date</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $expiryAlerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $obligation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <?php
            $days = now('Asia/Kuala_Lumpur')->startOfDay()->diffInDays($obligation->expiry_date->copy()->startOfDay(), false);
            $matter = $obligation->legalRequest;
          ?>
          <?php if($matter): ?>
          <tr class="<?php echo e($days < 0 ? 'expired-row' : 'due-row'); ?>">
            <td class="matter-id"><?php echo e($matter->matter_id); ?></td>
            <td><?php echo e($matter->client->name); ?></td>
            <td><?php echo e($matter->agreement_name ?: $obligation->company_name); ?></td>
            <td><?php echo e($obligation->expiry_date->format('d/m/Y')); ?></td>
            <td>
              <?php if($days > 0): ?>
                <?php echo e($days); ?> day(s) left
              <?php elseif($days === 0): ?>
                Due today
              <?php else: ?>
                Expired <?php echo e(abs($days)); ?> day(s) ago
              <?php endif; ?>
            </td>
            <td><span class="badge <?php echo e($days <= 0 ? 'badge-expiry' : 'badge-pending'); ?>"><?php echo e($days <= 0 ? 'Expired' : 'Expiring Soon'); ?></span></td>
            <td><a class="btn btn-light" href="<?php echo e(route('admin.matters.show',$matter)); ?>">Open</a></td>
          </tr>
          <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <tr><td colspan="7">No contract expiry alert within 5 days.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function malaysiaNowString(){
  return new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Kuala_Lumpur',
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit',
    hour12: false
  }).format(new Date()).replace(',', '');
}
function tickDashboardSlaClocks(){
  document.querySelectorAll('[data-sla-url]').forEach(block => {
    const timeEl = block.querySelector('[data-sla-time]');
    if(timeEl) timeEl.textContent = malaysiaNowString();
  });
}
async function refreshSlaBlocks(){
  const blocks = document.querySelectorAll('[data-sla-url]');
  for (const block of blocks) {
    try {
      const res = await fetch(block.dataset.slaUrl, {headers:{'Accept':'application/json'}});
      if(!res.ok) continue;
      const data = await res.json();
      const total = block.querySelector('[data-sla-total]');
      const target = block.querySelector('[data-sla-target]');
      const runningLabel = block.querySelector('[data-sla-running-label]');
      const timeEl = block.querySelector('[data-sla-time]');
      if(total) total.textContent = data.total_used;
      if(target) target.textContent = data.target;
      if(runningLabel) runningLabel.textContent = data.running ? 'Running' : 'Stopped';
      if(timeEl) timeEl.textContent = data.malaysia_time;
    } catch(e) {}
  }
}
setInterval(tickDashboardSlaClocks, 1000);
setInterval(refreshSlaBlocks, 30000);
tickDashboardSlaClocks();
refreshSlaBlocks();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authenticated', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>