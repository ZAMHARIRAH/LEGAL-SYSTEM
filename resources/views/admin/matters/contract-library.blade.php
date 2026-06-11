@extends('layouts.authenticated')
@section('title','Library Document')
@section('page_title','Library Document')
@section('page_subtitle',' ')
@section('content')
@php $fileUrl = function($path){ return route('legal.files.show', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]); }; @endphp
<div class="panel">
  <div class="panel-header"><div><h3>Library Document</h3><p> </p></div><div class="actions-row"><a class="btn btn-light" href="{{ route('admin.matters.index',['type'=>'contract_agreement']) }}">Back to Contract Agreement</a><a class="btn btn-light" href="{{ route('admin.matters.contract.report') }}">Report CA</a></div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Matter ID</th><th>Reference ID</th><th>Name of Agreement</th><th>Department / Company</th><th>Admin Faircopy Attachment</th><th>Client Faircopy / Duly Stamped</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($matters as $matter)
          @php $faircopy = $matter->faircopies->first(); $duly = $matter->dulyStamps->first(); @endphp
          <tr>
            <td class="matter-id">{{ $matter->matter_id }}</td>
            <td>{{ $matter->reference_id ?: '-' }}</td>
            <td>{{ $matter->agreement_name ?: '-' }}</td>
            <td>{{ $matter->department_company ?: '-' }}</td>
            <td>@if($faircopy)<a class="btn btn-light" target="_blank" href="{{ $fileUrl($faircopy->path) }}">Open</a><div class="mini muted mt">{{ $faircopy->original_name }}</div>@else - @endif</td>
            <td>@if($duly)<a class="btn btn-light" target="_blank" href="{{ $fileUrl($duly->path) }}">Open</a><div class="mini muted mt">{{ $duly->original_name }}</div>@else - @endif</td>
            <td><a class="btn btn-primary" href="{{ route('admin.matters.show',$matter) }}">Open Matter</a></td>
          </tr>
        @empty
          <tr><td colspan="7">No library document available yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="panel-body">{{ $matters->links() }}</div>
</div>
@endsection
