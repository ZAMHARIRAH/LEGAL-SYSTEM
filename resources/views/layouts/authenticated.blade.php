@extends('layouts.app')
@section('body')
<div class="shell">
  @php
    $headerNotifications = \App\Models\Notification::with('legalRequest')
      ->where('user_id', auth()->id())
      ->whereNull('read_at')
      ->latest()
      ->limit(20)
      ->get();
  @endphp
  <header class="global-header">
    <div class="global-left">
      <button class="hamburger-btn" type="button" id="menuToggle" aria-label="Open menu"><span></span><span></span><span></span></button>
      <a href="{{ auth()->user()->role==='admin' ? route('admin.dashboard') : route('client.dashboard') }}" class="global-logo legal-logo-link"><img src="{{ asset('assets/legal-department-logo.png') }}" alt="Legal Department" class="legal-logo-img"><strong>Legal2U</strong></a>
    </div>
    <div class="global-clock">
      <span id="globalDate">{{ now()->format('d/m/Y') }}</span>
      <strong id="globalTime">{{ now()->format('H:i:s') }}</strong>
    </div>
    <div class="global-user">
      <div class="notification-wrap">
        <button type="button" class="notification-bell" id="notificationBell" aria-label="Notifications">
          <span>🔔</span>
          @if($headerNotifications->count())
            <strong id="notificationCount">{{ $headerNotifications->count() }}</strong>
          @else
            <strong id="notificationCount" style="display:none">0</strong>
          @endif
        </button>
        <div class="notification-dropdown" id="notificationDropdown">
          <div class="notification-head">
            <strong>Notifications</strong>
            <span id="notificationTotalText">{{ $headerNotifications->count() }} unread</span>
          </div>
          <div class="notification-list" id="notificationList">
            @forelse($headerNotifications as $note)
              @php
                $noteMatter = $note->legalRequest;
                $noteUrl = '#';
                if ($noteMatter) {
                  $noteUrl = auth()->user()->role === 'admin'
                    ? route('admin.matters.show', $noteMatter)
                    : route('client.requests.show', $noteMatter);
                }
              @endphp
              <button type="button" class="notification-item" data-notification-id="{{ $note->id }}" data-url="{{ $noteUrl }}">
                <span class="notification-title">{{ $note->title }}</span>
                <small>{{ \Illuminate\Support\Str::limit($note->message, 95) }}</small>
                <em>{{ $note->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }}</em>
              </button>
            @empty
              <div class="notification-empty" id="notificationEmpty">No unread notifications.</div>
            @endforelse
          </div>
        </div>
      </div>
      <span class="badge badge-contract">{{ auth()->user()->name }}</span>
    </div>
  </header>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
  <aside class="sidebar slide-sidebar" id="sidebarPanel">
    <div class="sidebar-head">
      <a href="{{ auth()->user()->role==='admin' ? route('admin.dashboard') : route('client.dashboard') }}" class="brand brand-with-logo sidebar-logo-only"><img src="{{ asset('assets/legal-department-logo.png') }}" alt="Legal Department" class="sidebar-logo-img"></a>
      <button class="close-menu" type="button" id="menuClose" aria-label="Close menu">×</button>
    </div>
    @if(auth()->user()->role==='admin')
      <div class="menu-title">Admin</div>
      <a class="nav-btn {{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
      <a class="nav-btn {{ request()->routeIs('admin.matters.index') && !request('type')?'active':'' }}" href="{{ route('admin.matters.index') }}"><span class="nav-icon">⚖</span>All Matters</a>
      <div class="menu-title">Modules</div>
      @php
        $contractMenuOpen = request('type')==='contract_agreement' || request()->routeIs('admin.matters.contract.*');
        $advisoryMenuOpen = request('type')==='advisory' || request()->routeIs('admin.matters.advisory.*');
        $disputeMenuOpen = request('type')==='dispute' || request()->routeIs('admin.matters.dispute.*');
      @endphp
      <div class="nav-group {{ $contractMenuOpen ? 'open' : '' }}">
        <a class="nav-btn nav-parent {{ $contractMenuOpen ? 'active' : '' }}" href="{{ route('admin.matters.index',['type'=>'contract_agreement']) }}"><span class="nav-icon">☷</span><span>Contract Agreement</span><span class="nav-caret">›</span></a>
        <div class="nav-submenu">
          <a class="nav-btn sub-nav {{ request()->routeIs('admin.matters.contract.library')?'active':'' }}" href="{{ route('admin.matters.contract.library') }}"><span class="nav-icon">□</span>Library Document</a>
          <a class="nav-btn sub-nav {{ request()->routeIs('admin.matters.contract.report')?'active':'' }}" href="{{ route('admin.matters.contract.report') }}"><span class="nav-icon">▥</span>Report CA</a>
        </div>
      </div>
      <div class="nav-group {{ $advisoryMenuOpen ? 'open' : '' }}">
        <a class="nav-btn nav-parent {{ $advisoryMenuOpen ? 'active' : '' }}" href="{{ route('admin.matters.index',['type'=>'advisory']) }}"><span class="nav-icon">?</span><span>Advisory</span><span class="nav-caret">›</span></a>
        <div class="nav-submenu">
          <a class="nav-btn sub-nav {{ request()->routeIs('admin.matters.advisory.report')?'active':'' }}" href="{{ route('admin.matters.advisory.report') }}"><span class="nav-icon">▤</span>Report Advisory</a>
          <a class="nav-btn sub-nav {{ request()->routeIs('admin.matters.advisory.documents')?'active':'' }}" href="{{ route('admin.matters.advisory.documents') }}"><span class="nav-icon">▣</span>Document</a>
        </div>
      </div>
      <div class="nav-group {{ $disputeMenuOpen ? 'open' : '' }}">
        <a class="nav-btn nav-parent {{ $disputeMenuOpen ? 'active' : '' }}" href="{{ route('admin.matters.index',['type'=>'dispute']) }}"><span class="nav-icon">⚑</span><span>Dispute</span><span class="nav-caret">›</span></a>
        <div class="nav-submenu">
          <a class="nav-btn sub-nav {{ request()->routeIs('admin.matters.dispute.report')?'active':'' }}" href="{{ route('admin.matters.dispute.report') }}"><span class="nav-icon">▧</span>Report Dispute</a>
        </div>
      </div>
      <div class="menu-title">Tracking</div>
      <a class="nav-btn {{ request()->routeIs('admin.obligations.*')?'active':'' }}" href="{{ route('admin.obligations.index') }}"><span class="nav-icon">⏱</span>Obligation Tracker</a>
      <a class="nav-btn {{ request()->routeIs('admin.email.*')?'active':'' }}" href="{{ route('admin.email.logs') }}"><span class="nav-icon">✉</span>Email Logs</a>
      <div class="menu-title">Settings</div>
      <a class="nav-btn {{ request()->routeIs('admin.settings.announcements.*')?'active':'' }}" href="{{ route('admin.settings.announcements.index') }}"><span class="nav-icon">!</span>Announcement</a>
      <a class="nav-btn {{ request()->routeIs('admin.settings.public-holidays.*')?'active':'' }}" href="{{ route('admin.settings.public-holidays.index') }}"><span class="nav-icon">☼</span>Public Holidays</a>
    @else
      <div class="menu-title">Client</div>
      <a class="nav-btn {{ request()->routeIs('client.dashboard')?'active':'' }}" href="{{ route('client.dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
      <a class="nav-btn {{ request()->routeIs('client.requests.create')?'active':'' }}" href="{{ route('client.requests.create') }}"><span class="nav-icon">＋</span>Submit Request</a>
      <a class="nav-btn {{ request()->routeIs('client.requests.index')?'active':'' }}" href="{{ route('client.requests.index') }}"><span class="nav-icon">☷</span>List of Requests</a>
      <a class="nav-btn {{ request()->routeIs('client.profile.*')?'active':'' }}" href="{{ route('client.profile.edit') }}"><span class="nav-icon">◎</span>Profile</a>
    @endif
    <form method="post" action="{{ route('logout') }}" class="mt">@csrf<button class="btn btn-light" style="width:100%">Logout</button></form>
  </aside>

  <main class="main full-main">
    <div class="page-heading"><div><h2>@yield('page_title')</h2><p>@yield('page_subtitle')</p></div></div>
    <section class="content">
      @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="alert alert-error"><strong>Fix this:</strong><br>@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
      @yield('content')
    </section>
  </main>

  <footer class="global-footer">Copyright © {{ now()->year }} Legal2U. All Rights Reserved.</footer>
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
  document.addEventListener('keydown', function(e){ if(e.key === 'Escape') { closeMenu(); closeNotifications(); } });

  const notificationBell = document.getElementById('notificationBell');
  const notificationDropdown = document.getElementById('notificationDropdown');
  const notificationList = document.getElementById('notificationList');
  const notificationCount = document.getElementById('notificationCount');
  const notificationTotalText = document.getElementById('notificationTotalText');

  function closeNotifications(){
    notificationDropdown && notificationDropdown.classList.remove('open');
  }

  function refreshNotificationCount(){
    const total = notificationList ? notificationList.querySelectorAll('.notification-item').length : 0;
    if(notificationCount){
      notificationCount.textContent = total;
      notificationCount.style.display = total ? '' : 'none';
    }
    if(notificationTotalText) notificationTotalText.textContent = total + ' unread';
    if(notificationList && total === 0 && !document.getElementById('notificationEmpty')){
      const empty = document.createElement('div');
      empty.className = 'notification-empty';
      empty.id = 'notificationEmpty';
      empty.textContent = 'No unread notifications.';
      notificationList.appendChild(empty);
    }
  }

  notificationBell && notificationBell.addEventListener('click', function(e){
    e.stopPropagation();
    notificationDropdown && notificationDropdown.classList.toggle('open');
  });
  document.addEventListener('click', function(e){
    if(notificationDropdown && !notificationDropdown.contains(e.target) && !notificationBell.contains(e.target)) closeNotifications();
  });

  notificationList && notificationList.addEventListener('click', async function(e){
    const item = e.target.closest('.notification-item');
    if(!item) return;
    const id = item.dataset.notificationId;
    const url = item.dataset.url;
    try {
      await fetch('{{ route('notifications.read', ['notification' => '__ID__']) }}'.replace('__ID__', id), {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        }
      });
    } catch(err) {}
    item.remove();
    refreshNotificationCount();
    if(url && url !== '#') window.location.href = url;
  });

  setInterval(function(){
    const d = new Date();
    const date = document.getElementById('globalDate');
    const time = document.getElementById('globalTime');
    if(date) date.textContent = d.toLocaleDateString('en-GB');
    if(time) time.textContent = d.toLocaleTimeString('en-GB', {hour12:false});
  }, 1000);
})();
</script>
@endsection
