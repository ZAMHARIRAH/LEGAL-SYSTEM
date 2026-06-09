@extends('layouts.authenticated')
@section('title','Email Logs')
@section('page_title','Email Logs')
@section('page_subtitle','If LEGAL2U_EMAIL_ENABLED=false, notifications are logged here only.')
@section('content')
<div class="panel"><div class="panel-header"><div><h3>Email Notification Logs</h3><p>Use this to verify local notification flow before SMTP setup.</p></div></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Recipient</th><th>Subject</th><th>Status</th><th>Error</th></tr></thead><tbody>@foreach($logs as $log)<tr><td>{{ $log->created_at->format('d/m/Y H:i') }}</td><td>{{ $log->recipient_email }}</td><td>{{ $log->subject }}</td><td><span class="badge {{ $log->status==='sent'?'badge-approved':($log->status==='failed'?'badge-rejected':'badge-pending') }}">{{ $log->status }}</span></td><td class="mini">{{ $log->error }}</td></tr>@endforeach</tbody></table></div><div class="panel-body">{{ $logs->links() }}</div></div>
@endsection
