@extends('layouts.authenticated')
@section('title','Matter Management')
@section('page_title','Matter Management')
@section('page_subtitle','Request list separated by module: Contract Agreement, Advisory and Dispute.')
@section('content')
@php $activeType = request('type'); $showSlaColumn = !in_array($activeType, ['advisory','dispute'], true); @endphp
<div class="panel">
  <div class="panel-header"><div><h3>All Matters</h3><p>Use module filter to view request by type.</p></div>@if(request('type')==='advisory')<a class="btn btn-primary" href="{{ route('admin.matters.advisory.create') }}">Manual Advisory Input</a>@endif @if(request('type')==='dispute')<a class="btn btn-primary" href="{{ route('admin.matters.dispute.create') }}">Add New Case</a>@endif</div>
  <div class="panel-body">
    <form class="actions-row">
      <select name="type">
        <option value="">All Type</option>
        <option value="contract_agreement" @selected(request('type')==='contract_agreement')>Contract Agreement</option>
        <option value="advisory" @selected(request('type')==='advisory')>Advisory</option>
        <option value="dispute" @selected(request('type')==='dispute')>Dispute</option>
      </select>
      <button class="btn btn-primary">Filter</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      @if($activeType === 'dispute')
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Case Type</th><th>Court Case Number</th><th>Court Type</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
      @elseif($activeType === 'advisory')
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Admin Approval</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
      @else
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Management</th><th>Status</th>@if($showSlaColumn)<th>SLA Business Days</th>@endif<th>Created</th><th>Action</th></tr></thead>
      @endif
      <tbody>
      @foreach($matters as $matter)
        <tr>
          <td class="matter-id">{{ $matter->matter_id }}</td>
          <td>{{ $matter->client->name }}</td>
          <td>{{ $matter->typeLabel() }}</td>
          @if($activeType === 'dispute')
            <td>{{ $matter->dispute_is_court_case ? 'Court Case' : 'No Court Case' }}</td>
            <td>{{ $matter->dispute_is_court_case ? ($matter->dispute_court_case_number ?: '-') : '-' }}</td>
            <td>{{ $matter->dispute_is_court_case ? $matter->disputeCourtTypeLabel() : '-' }}</td>
          @elseif($activeType === 'advisory')
            <td>{{ $matter->coo_status === 'approved' ? 'Approved by Admin' : ucfirst($matter->coo_status) }}</td>
          @else
            <td>{{ ucfirst($matter->coo_status) }}</td>
          @endif
          <td>@include('partials.status',['matter'=>$matter])</td>
          @if($showSlaColumn)<td>@if($matter->isContract()) {{ $matter->sla_total_business_days }} @if($matter->sla_running_started_at)<span class="badge badge-pending">Running</span>@endif @else - @endif</td>@endif
          <td>{{ $matter->created_at->format('d/m/Y') }}</td>
          <td><a class="btn btn-light" href="{{ route('admin.matters.show',$matter) }}">Open</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="panel-body">{{ $matters->links() }}</div>
</div>
@endsection
