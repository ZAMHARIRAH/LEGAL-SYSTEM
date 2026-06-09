@extends('layouts.authenticated')
@section('title','Client Dashboard')
@section('page_title','Client Dashboard')
@section('page_subtitle','Active requests display here until completed. Completed jobs move to List of Requests.')
@section('content')
<div class="stats-grid compact-stats">
  <div class="stat-card"><div class="stat-label">Active Request</div><div class="stat-value">{{ $active->count() }}</div><div class="stat-sub">Not completed yet</div></div>
  <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value">{{ $completed->count() }}</div><div class="stat-sub">Recent closed jobs</div></div>
  <div class="stat-card"><div class="stat-label">Submit</div><div class="stat-value">+</div><div class="stat-sub"><a href="{{ route('client.requests.create') }}">New Legal Request</a></div></div>
</div>

<div class="panel dashboard-queue-panel">
  <div class="panel-header">
    <div><h3>Active Requests</h3><p>Request belum completed.</p></div>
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
            <td>@include('partials.status',['matter'=>$matter])</td>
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
@endsection
