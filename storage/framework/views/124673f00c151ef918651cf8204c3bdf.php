<?php $__env->startSection('body'); ?>
<div class="landing-page">
    <header class="landing-header">
        <a class="landing-logo" href="<?php echo e(route('home')); ?>">
            <span class="brand-mark">§</span>
            <span><strong>Legal2U</strong><small>Legal Department System</small></span>
        </a>
        <div class="landing-clock">
            <span id="liveDate"><?php echo e(now()->format('d/m/Y')); ?></span>
            <strong id="liveTime"><?php echo e(now()->format('H:i:s')); ?></strong>
        </div>
        <a class="admin-icon" href="<?php echo e(route('admin.login')); ?>" title="Admin Login">👤</a>
    </header>

    <main class="landing-main">
        <div class="hero-card compact-hero">
            <div class="hero-kicker">Contract · Advisory · Dispute</div>
            <h1>Legal request workspace for Legal Department.</h1>
            <p>Submit legal matters, review contract agreement flow, manage faircopy, duly stamped document and obligation expiry reminder.</p>
            <a class="btn btn-primary request-big" href="<?php echo e(route('client.login')); ?>">Client Login / Request Legal Service</a>
            <p class="register-note">No account yet? <a href="<?php echo e(route('register')); ?>">Register here</a></p>
        </div>
    </main>

    <footer class="landing-footer">
        Copyright © <?php echo e(now()->year); ?> Legal2U. All Rights Reserved.
    </footer>
</div>
<script>
setInterval(() => {
    const d = new Date();
    document.getElementById('liveDate').textContent = d.toLocaleDateString('en-GB');
    document.getElementById('liveTime').textContent = d.toLocaleTimeString('en-GB', {hour12:false});
}, 1000);
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/home.blade.php ENDPATH**/ ?>