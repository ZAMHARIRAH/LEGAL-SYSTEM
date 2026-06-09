<?php $__env->startSection('body'); ?>
<div class="public-auth-shell">
  <header class="landing-header auth-header">
    <a class="landing-logo" href="<?php echo e(route('home')); ?>">
      <span class="brand-mark">§</span>
      <span><strong>Legal2U</strong><small>Legal Department System</small></span>
    </a>
    <div class="landing-clock">
      <span id="publicDate"><?php echo e(now()->format('d/m/Y')); ?></span>
      <strong id="publicTime"><?php echo e(now()->format('H:i:s')); ?></strong>
    </div>
    <a class="admin-icon" title="Admin Login" href="<?php echo e(route('admin.login')); ?>">⚖</a>
  </header>

  <main class="auth-content">
    <?php echo $__env->yieldContent('auth_content'); ?>
  </main>

  <footer class="landing-footer auth-footer">Copyright © <?php echo e(now()->year); ?> Legal2U. All Rights Reserved.</footer>
</div>
<script>
(function(){
  setInterval(function(){
    const d = new Date();
    const date = document.getElementById('publicDate');
    const time = document.getElementById('publicTime');
    if(date) date.textContent = d.toLocaleDateString('en-GB');
    if(time) time.textContent = d.toLocaleTimeString('en-GB', {hour12:false});
  }, 1000);
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/layouts/auth.blade.php ENDPATH**/ ?>