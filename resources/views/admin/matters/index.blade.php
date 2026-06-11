@extends('layouts.authenticated')
@section('title','Matter Management')
@section('page_title','Matter Management')
@section('page_subtitle',' ')
@section('content')
@php $activeType = request('type'); $showSlaColumn = !in_array($activeType, ['advisory','dispute'], true); @endphp
<div class="panel">
  <div class="panel-header"><div><h3>All Matters</h3><p> </p></div><div class="actions-row">@if(request('type')==='contract_agreement')<a class="btn btn-light" href="{{ route('admin.matters.contract.library') }}">Library Document</a><a class="btn btn-light" href="{{ route('admin.matters.contract.report') }}">Report CA</a>@endif @if(request('type')==='advisory')<a class="btn btn-primary" href="{{ route('admin.matters.advisory.create') }}">Manual Advisory Input</a>@endif @if(request('type')==='dispute')<a class="btn btn-light" href="{{ route('admin.matters.dispute.report') }}">Report Dispute</a><a class="btn btn-primary" href="{{ route('admin.matters.dispute.create') }}">Add New Case</a>@endif</div></div>
  <div class="panel-body">
    <form class="actions-row">
      <select name="type">
        <option value="">All Type</option>
        <option value="contract_agreement" @selected(request('type')==='contract_agreement')>Contract Agreement</option>
        <option value="advisory" @selected(request('type')==='advisory')>Advisory</option>
        <option value="dispute" @selected(request('type')==='dispute')>Dispute</option>
      </select>
      <input name="matter_id" value="{{ request('matter_id') }}" placeholder="Matter ID">
      <input name="client" value="{{ request('client') }}" placeholder="Client">
      @if(request('type')==='contract_agreement')
        <input name="reference_id" value="{{ request('reference_id') }}" placeholder="Reference ID">
        <input name="agreement_name" value="{{ request('agreement_name') }}" placeholder="Name of Agreement">
        <input name="department_company" value="{{ request('department_company') }}" placeholder="Department / Company">
        <select name="urgency"><option value="">All Urgency</option><option value="Normal" @selected(request('urgency')==='Normal')>Normal</option><option value="Urgent" @selected(request('urgency')==='Urgent')>Urgent</option><option value="Critical" @selected(request('urgency')==='Critical')>Critical</option></select>
      @endif
      <button class="btn btn-primary">Filter</button>
      <a class="btn btn-light" href="{{ route('admin.matters.index', request('type') ? ['type'=>request('type')] : []) }}">Reset</a>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      @if($activeType === 'dispute')
        <thead><tr><th>Matter ID</th><th>Parties</th><th>Jurisdiction</th><th>Case Type</th><th>Court Case Number</th><th>Court Type</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
      @elseif($activeType === 'advisory')
        <thead><tr><th>Matter ID</th><th>Client</th><th>Type</th><th>Admin Approval</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
      @else
        <thead><tr><th>Matter ID</th><th>Reference ID</th><th>Name of Agreement</th><th>Department / Company</th><th>Client</th><th>Management</th><th>Status</th>@if($showSlaColumn)<th>SLA</th>@endif<th>Created</th><th>Action</th></tr></thead>
      @endif
      <tbody>
      @foreach($matters as $matter)
        <tr>
          <td class="matter-id">@if($activeType === 'dispute' && $matter->isRelatedDispute())<span class="muted">Related Case</span>@else{{ $matter->matter_id }}@endif</td>
          @if($activeType !== 'advisory' && $activeType !== 'dispute')
            <td>{{ $matter->reference_id ?: '-' }}</td>
            <td>{{ $matter->agreement_name ?: '-' }}</td>
            <td>{{ $matter->department_company ?: '-' }}</td>
          @endif
          @if($activeType === 'dispute')
            <td>{{ $matter->dispute_parties ?: '-' }} @if($matter->isRelatedDispute())<br><span class="muted">Under {{ $matter->matter_id }}</span>@endif</td>
            <td><span class="badge {{ $matter->dispute_is_court_case ? 'badge-info' : 'badge-contract' }}">{{ $matter->disputeJurisdictionLabel() }}</span></td>
            <td>{{ $matter->dispute_is_court_case ? $matter->disputeCaseTypeLabel() : '-' }}</td>
            <td>{{ $matter->dispute_is_court_case ? ($matter->dispute_court_case_number ?: '-') : '-' }}</td>
            <td>{{ $matter->dispute_is_court_case ? $matter->disputeCourtTypeLabel() : '-' }}</td>
          @else
            <td>{{ $matter->requesterName() }}</td>
            @if($activeType === 'advisory')<td>{{ $matter->typeLabel() }}</td>@endif
          @endif
          @if($activeType === 'dispute')
          @elseif($activeType === 'advisory')
            <td>{{ $matter->coo_status === 'approved' ? 'Approved by Admin' : ucfirst($matter->coo_status) }}</td>
          @else
            <td>{{ ucfirst($matter->coo_status) }}</td>
          @endif
          <td>@include('partials.status',['matter'=>$matter,'showType'=>false,'usePublicStatus'=>false])</td>
          @if($showSlaColumn)<td>@if($matter->isContract())<div class="sla-table-cell"><strong>{{ $matter->sla_total_business_days }}</strong><span>working day(s)</span>@if($matter->sla_running_started_at)<small class="badge badge-pending">Running</small>@endif</div>@else - @endif</td>@endif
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
