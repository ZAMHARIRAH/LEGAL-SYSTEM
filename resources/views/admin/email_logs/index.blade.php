@extends('layouts.authenticated')
@section('title','Email Logs')
@section('page_title','Email Logs')
@section('page_subtitle',' ')
@section('content')
<div class="panel"><div class="panel-header"><div><h3>Email Notification Logs</h3><p> </p></div></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Recipient</th><th>Subject</th><th>Status</th><th>Error</th></tr></thead><tbody>@foreach($logs as $log)<tr><td>{{ $log->created_at->format('d/m/Y H:i') }}</td><td>{{ $log->recipient_email }}</td><td>{{ $log->subject }}</td><td><span class="badge {{ $log->status==='sent'?'badge-approved':($log->status==='failed'?'badge-rejected':'badge-pending') }}">{{ $log->status }}</span></td><td class="mini">{{ $log->error }}</td></tr>@endforeach</tbody></table></div><div class="panel-body email-log-pagination">{{ $logs->links() }}</div></div>
@endsection
