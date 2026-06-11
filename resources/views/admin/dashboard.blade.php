@extends('layouts.authenticated')
@section('title','Admin Dashboard')
@section('page_title','Legal Admin Dashboard')
@section('page_subtitle',' ')
@section('content')
@php $showSlaColumn = !in_array($type, ['advisory','dispute'], true); @endphp
<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Open Matters</div><div class="stat-value">{{ $stats['open'] }}</div><div class="stat-sub">Pending</div></div>
  <div class="stat-card"><div class="stat-label">Management Pending</div><div class="stat-value">{{ $stats['management_pending'] }}</div><div class="stat-sub">Need approval/reject</div></div>
  <div class="stat-card"><div class="stat-label">Contract Pending</div><div class="stat-value">{{ $stats['contract_pending'] }}</div><div class="stat-sub">Contract Agreement</div></div>
  <div class="stat-card"><div class="stat-label">Advisory + Dispute</div><div class="stat-value">{{ $stats['advisory_pending'] + $stats['dispute_pending'] }}</div><div class="stat-sub">Reserved modules</div></div>
</div>

<div class="dashboard-module-grid">
  <a class="dashboard-module-card {{ !$type ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
    <span class="module-kicker">All Modules</span><strong>{{ $stats['open'] }}</strong><small>All legal requests</small>
  </a>
  <a class="dashboard-module-card {{ $type==='contract_agreement' ? 'active' : '' }}" href="{{ route('admin.dashboard',['type'=>'contract_agreement']) }}">
    <span class="module-kicker">Contract Agreement</span><strong>{{ $stats['contract_pending'] }}</strong><small>Open CA matters</small>
  </a>
  <a class="dashboard-module-card {{ $type==='advisory' ? 'active' : '' }}" href="{{ route('admin.dashboard',['type'=>'advisory']) }}">
    <span class="module-kicker">Advisory</span><strong>{{ $stats['advisory_pending'] }}</strong><small>Open advisory matters</small>
  </a>
  <a class="dashboard-module-card {{ $type==='dispute' ? 'active' : '' }}" href="{{ route('admin.dashboard',['type'=>'dispute']) }}">
    <span class="module-kicker">Dispute</span><strong>{{ $stats['dispute_pending'] }}</strong><small>Open dispute matters</small>
  </a>
</div>

<div class="module-filter-bar compact-module-filter">
    <a class="module-filter {{ !$type ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">All Pending <strong>{{ $stats['open'] }}</strong></a>
    <a class="module-filter {{ $type==='contract_agreement' ? 'active' : '' }}" href="{{ route('admin.dashboard',['type'=>'contract_agreement']) }}">Contract Agreement <strong>{{ $stats['contract_pending'] }}</strong></a>
    <a class="module-filter {{ $type==='advisory' ? 'active' : '' }}" href="{{ route('admin.dashboard',['type'=>'advisory']) }}">Advisory <strong>{{ $stats['advisory_pending'] }}</strong></a>
    <a class="module-filter {{ $type==='dispute' ? 'active' : '' }}" href="{{ route('admin.dashboard',['type'=>'dispute']) }}">Dispute <strong>{{ $stats['dispute_pending'] }}</strong></a>
</div>

<div class="panel dashboard-queue-panel">
  <div class="panel-header">
    <div><h3>Pending Work Queue</h3><p> </p></div>
    @if($type==='advisory')<a class="btn btn-primary" href="{{ route('admin.matters.advisory.create') }}">Manual Advisory Input</a>@elseif($type==='dispute')<a class="btn btn-primary" href="{{ route('admin.matters.dispute.create') }}">Add New Case</a>@else<a class="btn btn-primary" href="{{ route('admin.matters.index') }}">View All Matters</a>@endif
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table dashboard-table-with-sla">
      <thead><tr><th>Matter ID</th>@if($type==='contract_agreement')<th>Reference ID</th><th>Name of Agreement</th>@endif<th>Client</th><th>Status</th>@if($showSlaColumn)<th>SLA</th>@endif<th>Submitted</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($open as $matter)
          <tr>
            <td class="matter-id">{{ $matter->matter_id }}</td>
            @if($type==='contract_agreement')<td>{{ $matter->reference_id ?: '-' }}</td><td>{{ $matter->agreement_name ?: '-' }}</td>@endif
            <td><strong>{{ $matter->requesterName() }}</strong><br><span class="muted mini">{{ $matter->requesterEmail() }}</span></td>
            <td>@include('partials.status',['matter'=>$matter,'showType'=>false,'usePublicStatus'=>false])</td>
            @if($showSlaColumn)
            <td>
              @if($matter->isContract())
                <div class="sla-live-mini" data-sla-url="{{ route('admin.matters.sla',$matter) }}" data-sla-running="{{ ($matter->sla_snapshot['running'] ?? false) ? 'Running' : 'Stopped' }}">
                  <div class="sla-count-line"><strong data-sla-total>{{ $matter->sla_snapshot['total_used'] ?? 0 }}</strong>/<span data-sla-target>{{ $matter->sla_snapshot['target'] ?? 14 }}</span> working day(s)</div>
                  <small data-sla-meta><span data-sla-running-label>{{ ($matter->sla_snapshot['running'] ?? false) ? 'Running' : 'Stopped' }}</span> · MYT <span data-sla-time>{{ $matter->sla_snapshot['malaysia_time'] ?? now('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s') }}</span></small>
                </div>
              @else
                <span class="muted">-</span>
              @endif
            </td>
            @endif
            <td>{{ $matter->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }}</td>
            <td class="action-cell"><a class="btn btn-light" href="{{ route('admin.matters.show',$matter) }}">Open</a></td>
          </tr>
        @empty
          <tr><td colspan="{{ $showSlaColumn ? ($type==='contract_agreement' ? 8 : 6) : 5 }}">No pending request.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="panel expiry-alert-panel mt-xl">
  <div class="panel-header">
    <div><h3>Contract Expiry Alert</h3><p>Shows completed contract agreements due in 5 days, and expired contracts for 5 days after expiry.</p></div>
    <a class="btn btn-light" href="{{ route('admin.obligations.index') }}">View Obligations</a>
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table expiry-table">
      <thead><tr><th>Matter ID</th><th>Client</th><th>Agreement</th><th>Expiry Date</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($expiryAlerts as $obligation)
          @php
            $days = now('Asia/Kuala_Lumpur')->startOfDay()->diffInDays($obligation->expiry_date->copy()->startOfDay(), false);
            $matter = $obligation->legalRequest;
          @endphp
          @if($matter)
          <tr class="{{ $days < 0 ? 'expired-row' : 'due-row' }}">
            <td class="matter-id">{{ $matter->matter_id }}</td>
            <td>{{ $matter->requesterName() }}</td>
            <td>{{ $matter->agreement_name ?: $obligation->company_name }}</td>
            <td>{{ $obligation->expiry_date->format('d/m/Y') }}</td>
            <td>
              @if($days > 0)
                {{ $days }} day(s) left
              @elseif($days === 0)
                Due today
              @else
                Expired {{ abs($days) }} day(s) ago
              @endif
            </td>
            <td><span class="badge {{ $days <= 0 ? 'badge-expiry' : 'badge-pending' }}">{{ $days <= 0 ? 'Expired' : 'Expiring Soon' }}</span></td>
            <td><a class="btn btn-light" href="{{ route('admin.matters.show',$matter) }}">Open</a></td>
          </tr>
          @endif
        @empty
          <tr><td colspan="7">No contract expiry alert within 5 days.</td></tr>
        @endforelse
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
@endsection
