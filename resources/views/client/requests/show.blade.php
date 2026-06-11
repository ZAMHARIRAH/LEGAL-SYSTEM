@extends('layouts.authenticated')
@section('title',$matter->matter_id)
@section('page_title',$matter->matter_id)
@section('page_subtitle',' ')
@section('content')
@php
  $fileUrl = function($path){ return route('legal.files.show', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]); };
@endphp
<div class="grid-2">
  <div class="panel">
    <div class="panel-header"><div><h3>Request Detail</h3><p>{{ $matter->typeLabel() }}</p></div>@include('partials.status',['matter'=>$matter,'showType'=>false])</div>
    <div class="panel-body">
      <p><strong>Description:</strong><br>{{ $matter->description }}</p>
      @if($matter->isContract())
        <div class="detail-grid mt">
          <p><strong>Client Name:</strong><br>{{ $matter->client->name }}</p>
          <p><strong>For Department / Company:</strong><br>{{ $matter->department_company ?: '-' }}</p>
          <p><strong>Reference ID (Optional):</strong><br>{{ $matter->reference_id ?: '-' }}</p>
          <p><strong>Name of Agreement:</strong><br>{{ $matter->agreement_name ?: '-' }}</p>
          <p><strong>Status:</strong><br>{{ $matter->publicStatusGroup() }}</p>
          <p><strong>Urgency:</strong><br><span class="urgency-pill urgency-{{ strtolower($matter->deadline_urgency ?: 'normal') }}">{{ $matter->deadline_urgency ?: '-' }}</span></p>
        </div>
        <p class="mt"><strong>Clause Remark:</strong><br>{{ $matter->clause_remark ?: '-' }}</p>
        @if($matter->contract_parties || $matter->date_of_agreement || $matter->expiry_date || $matter->contract_value || $matter->other_terms || $matter->relevant_custom_fields)
          <div class="card pad-card mt">
            <h3>Relevant Information</h3>
            <p class="mt"><strong>Parties:</strong><br>{{ $matter->contract_parties ?: '-' }}</p>
            <p class="mt"><strong>Date of Agreement:</strong><br>{{ optional($matter->date_of_agreement)->format('d/m/Y') ?: '-' }}</p>
            <p class="mt"><strong>Expiry Date:</strong><br>{{ optional($matter->expiry_date)->format('d/m/Y') ?: '-' }}</p>
            <p class="mt"><strong>Duration of Agreement:</strong><br>{{ $matter->agreement_duration ?: '-' }}</p>
            <p class="mt"><strong>Value (RM):</strong><br>{{ $matter->contract_value !== null ? number_format((float)$matter->contract_value,2) : '-' }}</p>
            <p class="mt"><strong>Other Terms and Conditions:</strong><br>{{ $matter->other_terms ?: '-' }}</p>
            @foreach(($matter->relevant_custom_fields ?? []) as $field)<p class="mt"><strong>{{ $field['label'] ?? '-' }}:</strong><br>{{ $field['value'] ?? '-' }}</p>@endforeach
            @if($matter->relevant_attachment_path)<p class="mt"><strong>Relevant Attachment:</strong><br><a class="file-link" target="_blank" href="{{ $fileUrl($matter->relevant_attachment_path) }}">{{ $matter->relevant_attachment_original_name }}</a></p>@endif
          </div>
        @endif
        @if($matter->job_closed_remark)<p class="mt"><strong>Admin Remark:</strong><br>{{ $matter->job_closed_remark }}</p>@endif
      @endif
      @if($matter->isAdvisory())
        <p class="mt"><strong>Category Issue:</strong><br>{{ $matter->advisoryCategoryLabel() }} @if($matter->advisory_category==='others' && $matter->advisory_other_category) - {{ $matter->advisory_other_category }} @endif</p>
        <p class="mt"><strong>Risk Level:</strong><br><span class="risk-badge risk-{{ $matter->risk_level ?: 'none' }}">{{ $matter->riskLevelLabel() }}</span></p>
      @endif
      <p class="mt"><strong>Urgency:</strong> {{ $matter->deadline_urgency }}</p>
      @if($matter->coo_reject_remark)<p class="mt"><strong>Reject Remark:</strong><br>{{ $matter->coo_reject_remark }}</p>@endif
      <div class="progress-wrap mt"><div class="progress-label"><span>Progress</span><strong>{{ $matter->clientProgressPercent() }}%</strong></div><div class="progress-track"><div class="progress-fill" style="width:{{ $matter->clientProgressPercent() }}%"></div></div></div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div><h3>Action Required</h3><p>Only current stage action will appear.</p></div></div>
    <div class="panel-body">

      @if($matter->status === 'closed_by_admin')
        <div class="card pad-card mb">
          <h3>Completed</h3>
          <p class="mt">This request is locked. No further action is allowed.</p>
          <p class="mt"><strong>Admin Remark:</strong><br>{{ $matter->job_closed_remark ?: '-' }}</p>
        </div>
      @endif

      @if($matter->isAdvisory())
        <div class="card pad-card mb">
          <h3>Legal Advisory Update</h3>
          <p class="mt"><strong>Category Issue:</strong><br>{{ $matter->advisoryCategoryLabel() }} @if($matter->advisory_category==='others' && $matter->advisory_other_category) - {{ $matter->advisory_other_category }} @endif</p>
          <p class="mt"><strong>Consultation Remark:</strong><br>{{ $matter->consultation_remark ?: '-' }}</p>
          <p class="mt"><strong>Risk Level:</strong><br><span class="risk-badge risk-{{ $matter->risk_level ?: 'none' }}">{{ $matter->riskLevelLabel() }}</span></p>
          @if($matter->consultation_attachment_path)<p class="mt"><strong>Consultation Attachment:</strong><br><a class="file-link" target="_blank" href="{{ $fileUrl($matter->consultation_attachment_path) }}">{{ $matter->consultation_attachment_original_name }}</a></p>@endif
          @if($matter->advisory_final_attachment_path)<p class="mt"><strong>Final Advisory Document:</strong><br><a class="file-link" target="_blank" href="{{ $fileUrl($matter->advisory_final_attachment_path) }}">{{ $matter->advisory_final_attachment_original_name }}</a></p>@endif
        </div>
      @endif

      @foreach($matter->status === 'closed_by_admin' ? collect() : $matter->infoRequests->where('status','pending') as $info)
      <form method="post" action="{{ route('client.requests.info.reply',[$matter,$info]) }}" enctype="multipart/form-data" class="card pad-card mb">
        @csrf
        <label>Admin Request</label>
        <p class="mt">{{ $info->message }}</p>
        @if($info->attachment_path)<p class="mt"><a class="file-link" target="_blank" href="{{ $fileUrl($info->attachment_path) }}">{{ $info->attachment_original_name }}</a></p>@endif
        <div class="form-group mt"><label>Your Reply</label><textarea name="client_reply" required></textarea></div>
        <div class="form-group mt"><label>Upload Document Optional</label><input type="file" name="attachment"></div>
        <button class="btn btn-primary mt">Submit Reply</button>
      </form>
      @endforeach

      @php $pendingDraft=$matter->status === 'closed_by_admin' ? null : $matter->finalDrafts->firstWhere('client_status','pending'); $approvedDraft=$matter->finalDrafts->firstWhere('client_status','approved'); @endphp
      @if($pendingDraft)
      <div class="card pad-card mb">
        <h3>Final Draft Received</h3>
        <p class="mt"><a class="file-link" target="_blank" href="{{ $fileUrl($pendingDraft->path) }}">{{ $pendingDraft->original_name }}</a></p>
        @if($pendingDraft->remark)<p class="mt"><strong>Admin Remark:</strong><br>{{ $pendingDraft->remark }}</p>@endif
        <div class="actions-row mt">
          <form method="post" action="{{ route('client.requests.final.approve',$matter) }}">@csrf<button class="btn btn-gold">Approve Final Draft</button></form>
          <button class="btn btn-danger" type="button" onclick="toggleRejectRemark()">Reject Final Draft</button>
        </div>
        <form method="post" action="{{ route('client.requests.final.reject',$matter) }}" class="mt" id="clientRejectFinalForm" style="display:none">
          @csrf
          <div class="form-group"><label>Reject Remark</label><textarea name="remark" required></textarea></div>
          <button class="btn btn-danger mt">Submit Reject Remark</button>
        </form>
      </div>
      @endif

      @if($approvedDraft)
      <div class="card pad-card mb approved-card">
        <h3>Approved Final Draft</h3>
        <p class="mt"><a class="file-link" target="_blank" href="{{ $fileUrl($approvedDraft->path) }}">{{ $approvedDraft->original_name }}</a></p>
        @if($approvedDraft->remark)<p class="mt"><strong>Admin Remark:</strong><br>{{ $approvedDraft->remark }}</p>@endif
      </div>
      @endif

      @if($matter->status !== 'closed_by_admin' && $matter->status==='faircopy_uploaded_waiting_duly_stamped')
      <form method="post" action="{{ route('client.requests.duly.upload',$matter) }}" enctype="multipart/form-data" class="card pad-card">
        @csrf
        <h3>Faircopy Received</h3>
        @foreach($matter->faircopies as $f)<p class="mt"><a class="file-link" target="_blank" href="{{ $fileUrl($f->path) }}">{{ $f->original_name }}</a></p>@endforeach
        <div class="form-group mt"><label>Upload Duly Stamped</label><input type="file" name="duly_stamped" required></div>
        <button class="btn btn-primary mt">Submit Duly Stamped</button>
      </form>
      @endif

      @if($matter->status !== 'closed_by_admin' && $matter->infoRequests->where('status','pending')->isEmpty() && !$pendingDraft && $matter->status!=='faircopy_uploaded_waiting_duly_stamped')
        <p class="muted">No action required from you right now.</p>
      @endif
    </div>
  </div>
</div>
<script>
function toggleRejectRemark(){
  const form = document.getElementById('clientRejectFinalForm');
  if(form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>
@endsection
