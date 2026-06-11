@extends('layouts.authenticated')
@section('title','Client Dashboard')
@section('page_title','Client Dashboard')
@section('page_subtitle', ($type ?? null) ? 'Filtered dashboard view for selected request type.' : 'Combined dashboard for all active and completed legal requests.')
@section('content')
<div class="stats-grid compact-stats">
  <div class="stat-card"><div class="stat-label">Active Request</div><div class="stat-value">{{ $active->count() }}</div><div class="stat-sub">Not completed yet</div></div>
  <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value">{{ $completed->count() }}</div><div class="stat-sub">Recent closed jobs</div></div>
  <div class="stat-card"><div class="stat-label">Submit</div><div class="stat-value">+</div><div class="stat-sub"><a href="{{ route('client.requests.create') }}">New Legal Request</a></div></div>
</div>

<div class="dashboard-module-grid client-module-overview">
  <a class="dashboard-module-card {{ !($type ?? null) ? 'active' : '' }}" href="{{ route('client.dashboard') }}">
    <span class="module-kicker">All Requests</span><strong>{{ $allRequestCount ?? ($active->count() + $completed->count()) }}</strong><small>Filter dashboard to all request types</small>
  </a>
  <a class="dashboard-module-card {{ ($type ?? null)==='contract_agreement' ? 'active' : '' }}" href="{{ route('client.dashboard',['type'=>'contract_agreement']) }}">
    <span class="module-kicker">Contract Agreement</span><strong>{{ $typeStats['contract_agreement'] ?? 0 }}</strong><small>Submitted CA matters</small>
  </a>
  <a class="dashboard-module-card {{ ($type ?? null)==='advisory' ? 'active' : '' }}" href="{{ route('client.dashboard',['type'=>'advisory']) }}">
    <span class="module-kicker">Advisory</span><strong>{{ $typeStats['advisory'] ?? 0 }}</strong><small>Submitted advisory matters</small>
  </a>
</div>

<div class="panel dashboard-queue-panel">
  <div class="panel-header">
    <div><h3>{{ ($type ?? null) ? ucfirst(str_replace('_', ' ', $type)).' - Active Requests' : 'Active Requests' }}</h3><p>{{ ($type ?? null) ? 'Filtered by selected request type.' : 'Request belum completed.' }}</p></div>
    <a class="btn btn-primary" href="{{ route('client.requests.create') }}">Submit Request</a>
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table">
      <thead><tr><th>Matter ID</th><th>Type</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($active as $matter)
          <tr>
            <td class="matter-id">{{ $matter->matter_id }}</td>
            <td>{{ $matter->typeLabel() }}</td>
            <td>@include('partials.status',['matter'=>$matter,'showType'=>false])</td>
            <td>{{ $matter->updated_at->format('d/m/Y H:i') }}</td>
            <td class="action-cell"><a class="btn btn-light" href="{{ route('client.requests.show',$matter) }}">View</a></td>
          </tr>
        @empty
          <tr><td colspan="5">No active request.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>


@if($completed->count())
<div class="panel dashboard-queue-panel mt-xl">
  <div class="panel-header">
    <div><h3>Recent Closed / Completed Requests</h3><p>Completed jobs are locked. Admin remark is shown here when available.</p></div>
    <a class="btn btn-light" href="{{ route('client.requests.index', ($type ?? null) ? ['type'=>$type] : []) }}">View All Requests</a>
  </div>
  <div class="table-wrap no-scroll-table">
    <table class="dashboard-table">
      <thead><tr><th>Matter ID</th><th>Type</th><th>Status</th><th>Admin Remark</th><th>Updated</th><th>Action</th></tr></thead>
      <tbody>
        @foreach($completed as $matter)
          <tr>
            <td class="matter-id">{{ $matter->matter_id }}</td>
            <td>{{ $matter->typeLabel() }}</td>
            <td>@include('partials.status',['matter'=>$matter,'showType'=>false])</td>
            <td>{{ $matter->job_closed_remark ?: '-' }}</td>
            <td>{{ $matter->updated_at->format('d/m/Y H:i') }}</td>
            <td class="action-cell"><a class="btn btn-light" href="{{ route('client.requests.show',$matter) }}">View</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@endsection
