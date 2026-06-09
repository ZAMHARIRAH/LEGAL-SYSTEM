<?php $__env->startSection('title', ucfirst($portal ?? 'client').' Login'); ?>
<?php $__env->startSection('auth_content'); ?>
<div class="auth-page">
  <div class="auth-card">
    <a class="landing-logo center" href="<?php echo e(route('home')); ?>"><span class="brand-mark">§</span><span><strong>Legal2U</strong><small><?php echo e(ucfirst($portal ?? 'client')); ?> Portal</small></span></a>
    <h1><?php echo e(($portal ?? 'client') === 'admin' ? 'Admin Login' : 'Client Login'); ?></h1>
    <p><?php echo e(($portal ?? 'client') === 'admin' ? 'Legal department workspace.' : 'Requester workspace for legal request submission.'); ?></p>
    <?php if(session('error')): ?><div class="alert alert-error"><?php echo e(session('error')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="alert alert-error"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo e($e); ?><br><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
    <form method="post" action="<?php echo e(route('login.submit')); ?>">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="portal" value="<?php echo e($portal ?? 'client'); ?>">
      <input type="hidden" name="redirect" value="<?php echo e(old('redirect', $redirect ?? request('redirect'))); ?>">
      <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus></div>
      <div class="form-group mt"><label>Password</label><input type="password" name="password" required></div>
      <button class="btn btn-primary wide mt">Login</button>
    </form>
    <div class="auth-switch">
      <?php if(($portal ?? 'client') === 'admin'): ?>
        <a href="<?php echo e(route('client.login')); ?>">Go to Client Login</a>
      <?php else: ?>
        <a href="<?php echo e(route('register')); ?>">Register Client Account</a>
        <span>·</span>
        <a href="<?php echo e(route('admin.login')); ?>">Admin Login</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\legal2u-system\resources\views/auth/login.blade.php ENDPATH**/ ?>