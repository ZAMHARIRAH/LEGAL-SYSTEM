@extends('layouts.authenticated')
@section('title','Obligation Tracker')
@section('page_title','Obligation Tracker')
@section('page_subtitle','Tracks expiry date and sends 90 / 60 / 30 / 3 days reminders.')
@section('content')
<div class="panel"><div class="panel-header"><div><h3>Contract Obligations</h3><p>Run php artisan legal2u:send-obligation-reminders or server scheduler.</p></div></div><div class="table-wrap"><table><thead><tr><th>Contract Ref</th><th>Matter</th><th>Client</th><th>Company</th><th>Expiry</th><th>Days Left</th><th>Status</th></tr></thead><tbody>@foreach($obligations as $o)<tr><td class="matter-id">{{ $o->contract_ref }}</td><td><a class="file-link" href="{{ route('admin.matters.show',$o->legalRequest) }}">{{ $o->legalRequest->matter_id }}</a></td><td>{{ $o->legalRequest->client->name }}</td><td>{{ $o->company_name }}</td><td>{{ $o->expiry_date->format('d/m/Y') }}</td><td>{{ now()->startOfDay()->diffInDays($o->expiry_date->copy()->startOfDay(), false) }}</td><td><span class="badge {{ $o->status==='expired'?'badge-expiry':'badge-approved' }}">{{ ucfirst($o->status) }}</span></td></tr>@endforeach</tbody></table></div><div class="panel-body">{{ $obligations->links() }}</div></div>
@endsection
