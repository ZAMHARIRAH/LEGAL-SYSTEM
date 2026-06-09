<?php $__env->startSection('body'); ?>
<div class="shell">
  <header class="global-header">
    <div class="global-left">
      <button class="hamburger-btn" type="button" id="menuToggle" aria-label="Open menu"><span></span><span></span><span></span></button>
      <a href="<?php echo e(auth()->user()->role==='admin' ? route('admin.dashboard') : route('client.dashboard')); ?>" class="global-logo"><span class="brand-mark small">§</span><strong>Legal2U</strong></a>
    </div>
    <div class="global-clock">
      <span id="globalDate"><?php echo e(now()->format('d/m/Y')); ?></span>
      <strong id="globalTime"><?php echo e(now()->format('H:i:s')); ?></strong>
    </div>
    <div class="global-user">
      <span class="badge badge-contract"><?php echo e(auth()->user()->name); ?></span>
    </div>
  </header>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
  <aside class="sidebar slide-sidebar" id="sidebarPanel">
    <div class="sidebar-head">
      <a href="<?php echo e(auth()->user()->role==='admin' ? route('admin.dashboard') : route('client.dashboard')); ?>" class="brand"><div class="brand-mark">§</div><div><h1>Legal2U</h1><span><?php echo e(auth()->user()->role); ?> workspace</span></div></a>
      <button class="close-menu" type="button" id="menuClose" aria-label="Close menu">×</button>
    </div>
    <?php if(auth()->user()->role==='admin'): ?>
      <div class="menu-title">Admin</div>
      <a class="nav-btn <?php echo e(request()->routeIs('admin.dashboard')?'active':''); ?>" href="<?php echo e(route('admin.dashboard')); ?>"><span class="nav-icon">⌂</span>Dashboard</a>
      <a class="nav-btn <?php echo e(request()->routeIs('admin.matters.*') && !request('type')?'active':''); ?>" href="<?php echo e(route('admin.matters.index')); ?>"><span class="nav-icon">⚖</span>All Matters</a>
      <div class="menu-title">Modules</div>
      <a class="nav-btn <?php echo e(request('type')==='contract_agreement'?'active':''); ?>" href="<?php echo e(route('admin.matters.index',['type'=>'contract_agreement'])); ?>"><span class="nav-icon">☷</span>Contract Agreement</a>
      <a class="nav-btn <?php echo e(request('type')==='advisory'?'active':''); ?>" href="<?php echo e(route('admin.matters.index',['type'=>'advisory'])); ?>"><span class="nav-icon">?</span>Advisory</a>
      <a class="nav-btn <?php echo e(request('type')==='dispute'?'active':''); ?>" href="<?php echo e(route('admin.matters.index',['type'=>'dispute'])); ?>"><span class="nav-icon">⚑</span>Dispute</a>
      <div class="menu-title">Tracking</div>
      <a class="nav-btn <?php echo e(request()->routeIs('admin.obligations.*')?'active':''); ?>" href="<?php echo e(route('admin.obligations.index')); ?>"><span class="nav-icon">⏱</span>Obligation Tracker</a>
      <a class="nav-btn <?php echo e(request()->routeIs('admin.email.*')?'active':''); ?>" href="<?php echo e(route('admin.email.logs')); ?>"><span class="nav-icon">✉</span>Email Logs</a>
      <div class="menu-title">Settings</div>
      <a class="nav-btn <?php echo e(request()->routeIs('admin.settings.public-holidays.*')?'active':''); ?>" href="<?php echo e(route('admin.settings.public-holidays.index')); ?>"><span class="nav-icon">☼</span>Public Holidays</a>
    <?php else: ?>
      <div class="menu-title">Client</div>
      <a class="nav-btn <?php echo e(request()->routeIs('client.dashboard')?'active':''); ?>" href="<?php echo e(route('client.dashboard')); ?>"><span class="nav-icon">⌂</span>Dashboard</a>
      <a class="nav-btn <?php echo e(request()->routeIs('client.requests.create')?'active':''); ?>" href="<?php echo e(route('client.requests.create')); ?>"><span class="nav-icon">＋</span>Submit Request</a>
      <a class="nav-btn <?php echo e(request()->routeIs('client.requests.index')?'active':''); ?>" href="<?php echo e(route('client.requests.index')); ?>"><span class="nav-icon">☷</span>List of Requests</a>
    <?php endif; ?>
    <form method="post" action="<?php echo e(route('logout')); ?>" class="mt"><?php echo csrf_field(); ?><button class="btn btn-light" style="width:100%">Logout</button></form>
  </aside>

  <main class="main full-main">
    <div class="page-heading"><div><h2><?php echo $__env->yieldContent('page_title'); ?></h2><p><?php echo $__env->yieldContent('page_subtitle'); ?></p></div></div>
    <section class="content">
      <?php if(session('success')): ?><div class="alert alert-success"><?php echo e(session('success')); ?></div><?php endif; ?>
      <?php if(session('error')): ?><div class="alert alert-error"><?php echo e(session('error')); ?></div><?php endif; ?>
      <?php if($errors->any()): ?><div class="alert alert-error"><strong>Fix this:</strong><br><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo e($e); ?><br><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
      <?php echo $__env->yieldContent('content'); ?>
    </section>
  </main>

  <footer class="global-footer">Copyright © <?php echo e(now()->year); ?> Legal2U. All Rights Reserved.</footer>
</div>
<script>
(function(){
  const panel = document.getElementById('sidebarPanel');
  const backdrop = document.getElementById('sidebarBackdrop');
  const openBtn = document.getElementById('menuToggle');
  const closeBtn = document.getElementById('menuClose');
  function openMenu(){ panel.classList.add('open'); backdrop.classList.add('open'); document.body.classList.add('menu-open'); }
  function closeMenu(){ panel.classList.remove('open'); backdrop.classList.remove('open'); document.body.classList.remove('menu-open'); }
  openBtn && openBtn.addEventListener('click', openMenu);
  closeBtn && closeBtn.addEventListener('click', closeMenu);
  backdrop && backdrop.addEventListener('click', closeMenu);
  document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closeMenu(); });
  setInterval(function(){
    const d = new Date();
    const date = document.getElementById('globalDate');
    const time = document.getElementById('globalTime');
    if(date) date.textContent = d.toLocaleDateString('en-GB');
    if(time) time.textContent = d.toLocaleTimeString('en-GB', {hour12:false});
  }, 1000);
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/layouts/authenticated.blade.php ENDPATH**/ ?>