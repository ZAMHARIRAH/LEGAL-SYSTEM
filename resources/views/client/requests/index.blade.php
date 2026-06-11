@extends('layouts.authenticated')
@section('title','Client Requests')
@section('page_title','List of Requests')
@section('page_subtitle','All request types are displayed here. Completed requests remain in this list.')
@section('content')
<div class="panel">
  <div class="panel-header"><div><h3>All Requests</h3><p>Contract Agreement and advisory request list.</p></div><a class="btn btn-primary" href="{{ route('client.requests.create') }}">New Request</a></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Matter ID</th><th>Type</th><th>Status</th><th>Urgency</th><th>Expiry Date</th><th>Submitted</th><th>Action</th></tr></thead>
      <tbody>
      @foreach($requests as $matter)
        <tr>
          <td class="matter-id">{{ $matter->matter_id }}</td>
          <td>{{ $matter->typeLabel() }}</td>
          <td>@include('partials.status',['matter'=>$matter,'showType'=>false])</td>
          <td>{{ $matter->deadline_urgency }}</td>
          <td>{{ optional($matter->expiry_date)->format('d/m/Y') ?: '-' }}</td>
          <td>{{ $matter->created_at->format('d/m/Y H:i') }}</td>
          <td><a class="btn btn-light" href="{{ route('client.requests.show',$matter) }}">View</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="panel-body">{{ $requests->links() }}</div>
</div>
@endsection
