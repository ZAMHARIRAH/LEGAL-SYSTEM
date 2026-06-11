@extends('layouts.app')
@section('body')
<div class="public-auth-shell">
  <header class="landing-header auth-header">
    <a class="landing-logo legal-logo-link" href="{{ route('home') }}">
      <img src="{{ asset('assets/legal-department-logo.png') }}" alt="Legal Department" class="legal-logo-img auth-logo-img">
      <span><strong>Legal2U</strong><small>Legal Department System</small></span>
    </a>
    <div class="landing-clock">
      <span id="publicDate">{{ now()->format('d/m/Y') }}</span>
      <strong id="publicTime">{{ now()->format('H:i:s') }}</strong>
    </div>
    <a class="admin-icon" title="Admin Login" href="{{ route('admin.login') }}">⚖</a>
  </header>

  <main class="auth-content">
    @yield('auth_content')
  </main>

  <footer class="landing-footer auth-footer">Copyright © {{ now()->year }} Legal2U. All Rights Reserved.</footer>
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
@endsection
