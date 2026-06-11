@extends('layouts.authenticated')
@section('title','Advisory Documents')
@section('page_title','Advisory Documents')
@section('page_subtitle','Final advisory document list by matter and client.')
@section('content')
@php
  $fileUrl = function($path){ return route('legal.files.show', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]); };
@endphp

<div class="panel">
  <div class="panel-header">
    <div>
      <h3>Document</h3>
      <p>Table of advisory matter IDs, client details and final advisory document access.</p>
    </div>
  </div>
  <div class="panel-body">
    <form method="get" class="form-grid mb">
      <div class="form-group">
        <label>Matter ID</label>
        <input name="matter_id" value="{{ request('matter_id') }}" placeholder="Search matter ID">
      </div>
      <div class="form-group">
        <label>Client / Email</label>
        <input name="client" value="{{ request('client') }}" placeholder="Search client name or email">
      </div>
      <div class="form-group">
        <label>Document Status</label>
        <select name="document_status">
          <option value="">All</option>
          <option value="available" @selected(request('document_status')==='available')>Available</option>
          <option value="pending" @selected(request('document_status')==='pending')>Pending</option>
        </select>
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button class="btn btn-primary">Filter</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Matter ID</th>
            <th>Client</th>
            <th>Email</th>
            <th>Status</th>
            <th>Final Advisory Document</th>
            <th>Updated</th>
          </tr>
        </thead>
        <tbody>
          @forelse($matters as $matter)
            <tr>
              <td class="matter-id">{{ $matter->matter_id }}</td>
              <td>{{ $matter->requesterName() ?? '-' }}</td>
              <td><span class="muted">{{ $matter->requesterEmail() ?? '-' }}</span></td>
              <td>@include('partials.status',['matter'=>$matter,'mode'=>'admin','showType'=>false])</td>
              <td>
                @if($matter->advisory_final_attachment_path)
                  <a class="btn btn-light" target="_blank" href="{{ $fileUrl($matter->advisory_final_attachment_path) }}">Open Final Advisory</a>
                @else
                  <span class="muted">No final advisory uploaded</span>
                @endif
              </td>
              <td>{{ $matter->updated_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="muted">No advisory document records found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt">{{ $matters->links() }}</div>
  </div>
</div>
@endsection
