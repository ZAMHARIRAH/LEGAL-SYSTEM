@extends('layouts.authenticated')
@section('title',$matter->matter_id)
@section('page_title',$matter->matter_id)
@section('page_subtitle')
  @if($matter->isContract())
    Contract Agreement
  @elseif($matter->isAdvisory())
    Legal Advisory 
  @else
    Dispute 
  @endif

<script>
(function(){
  const start = document.getElementById('dateOfAgreement');
  const end = document.getElementById('expiryDate');
  const out = document.getElementById('agreementDurationDisplay');
  if (!start || !end || !out) return;
  function plural(n, word){ return n + ' ' + word + (n > 1 ? 's' : ''); }
  function syncAgreementDuration(){
    if (!start.value || !end.value) { out.value = ''; return; }
    const sDate = new Date(start.value + 'T00:00:00');
    const eDate = new Date(end.value + 'T00:00:00');
    if (eDate < sDate) { out.value = 'Invalid date range'; return; }
    let years = eDate.getFullYear() - sDate.getFullYear();
    let months = eDate.getMonth() - sDate.getMonth();
    let days = eDate.getDate() - sDate.getDate();
    if (days < 0) { months--; days += new Date(eDate.getFullYear(), eDate.getMonth(), 0).getDate(); }
    if (months < 0) { years--; months += 12; }
    const parts = [];
    if (years) parts.push(plural(years, 'year'));
    if (months) parts.push(plural(months, 'month'));
    if (days) parts.push(plural(days, 'day'));
    out.value = parts.length ? parts.join(' ') : '0 days';
  }
  start.addEventListener('change', syncAgreementDuration);
  end.addEventListener('change', syncAgreementDuration);
  syncAgreementDuration();
})();
function toggleDisputeLogEdit(id){
  const box = document.getElementById('disputeLogEdit' + id);
  if (box) box.style.display = box.style.display === 'none' || !box.style.display ? 'block' : 'none';
}
</script>
@endsection
@section('content')
@php
  $fileUrl = function($path){ return route('legal.files.show', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]); };
@endphp
@if($matter->status === 'closed_by_admin')
  <div class="alert alert-error job-closed-alert">
    <strong>Job Closed by Admin.</strong> This matter is locked and no further action is allowed.<br>
    <span>Remark: {{ $matter->job_closed_remark ?: '-' }}</span>
  </div>
@endif
<div class="grid-2">
  <div class="panel">
    <div class="panel-header">
      <div>
        <h3>{{ $matter->isContract() ? 'Contract Agreement Detail' : ($matter->isAdvisory() ? 'Legal Advisory Detail' : 'Dispute Case Detail') }}</h3>
        
      </div>
      <div class="actions-row">
        @include('partials.status',['matter'=>$matter,'showType'=>false,'usePublicStatus'=>false])
        <a class="btn btn-light" target="_blank" href="{{ route('admin.matters.print',$matter) }}">
          @if($matter->isContract()) Print Contract Report + Duly Stamp
          @elseif($matter->isAdvisory()) Print Advisory Report
          @else Print Dispute Report
          @endif
        </a>
        @if($matter->isContract() && $matter->dulyStamps->first())<a class="btn btn-gold" target="_blank" href="{{ $fileUrl($matter->dulyStamps->first()->path) }}">Open Duly Stamp</a>@endif
      </div>
    </div>
    <div class="panel-body">
      <p><strong>Type:</strong> {{ $matter->typeLabel() }}</p>
      <p class="mt"><strong>Description:</strong><br>{{ $matter->description }}</p>
      @if($matter->isContract())
        <div class="detail-grid mt">
          <p><strong>Client Name:</strong><br>{{ $matter->requesterName() }}</p>
          <p><strong>For Department / Company:</strong><br>{{ $matter->department_company ?: '-' }}</p>
          <p><strong>Reference ID (Optional):</strong><br>{{ $matter->reference_id ?: '-' }}</p>
          <p><strong>Name of Agreement:</strong><br>{{ $matter->agreement_name ?: '-' }}</p>
          <p><strong>Public Status:</strong><br>{{ $matter->publicStatusGroup() }}</p>
          <p><strong>Urgency:</strong><br><span class="urgency-pill urgency-{{ strtolower($matter->deadline_urgency ?: 'normal') }}">{{ $matter->deadline_urgency ?: '-' }}</span></p>
        </div>
        <p class="mt"><strong>Client Initial Clause Remark:</strong><br>{{ $matter->clause_remark ?: '-' }}</p>
        @if($matter->job_closed_remark)<p class="mt"><strong>Job Closed Remark:</strong><br>{{ $matter->job_closed_remark }}</p>@endif
      @endif
      @if($matter->isAdvisory())
        <div class="detail-grid mt advisory-client-detail-grid">
          <p><strong>Client Name:</strong><br>{{ $matter->requesterName() }}</p>
          <p><strong>Client Email:</strong><br><span class="muted">{{ $matter->requesterEmail() }}</span></p>
          <p><strong>For Department / Company:</strong><br>{{ $matter->department_company ?: ($matter->requesterDepartment() ?: '-') }}</p>
          <p><strong>Deadline Urgency:</strong><br><span class="urgency-pill urgency-{{ strtolower($matter->deadline_urgency ?: 'normal') }}">{{ $matter->deadline_urgency ?: '-' }}</span></p>
          <p><strong>Public Status:</strong><br>{{ $matter->publicStatusGroup() }}</p>
          <p><strong>Admin Stage:</strong><br>{{ $matter->statusLabel() }}</p>
          <p><strong>Category Issue:</strong><br>{{ $matter->advisoryCategoryLabel() }} @if($matter->advisory_category==='others' && $matter->advisory_other_category) - {{ $matter->advisory_other_category }} @endif</p>
          <p><strong>Risk Level:</strong><br><span class="risk-badge risk-{{ $matter->risk_level ?: 'none' }}">{{ $matter->riskLevelLabel() }}</span></p>
        </div>
        <div class="advisory-client-attachments mt">
          <div class="section-line-head">
            <div>
              <strong>Client File Upload</strong>
              <span> </span>
            </div>
          </div>
          @forelse($matter->attachments as $a)
            <div class="compact-attachment-row">
              <div>
                <strong>{{ $a->original_name }}</strong>
                <span>{{ $a->label }} · {{ $a->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }}</span>
              </div>
              <div class="actions-row">
                <a class="btn btn-light small" target="_blank" href="{{ $fileUrl($a->path) }}">View</a>
                <a class="btn btn-primary small" href="{{ $fileUrl($a->path) }}" download>Download</a>
              </div>
            </div>
          @empty
            <div class="compact-empty">No attachment submitted by client.</div>
          @endforelse
        </div>
      @endif
      @if($matter->isDispute())
        <p class="mt"><strong>Parties:</strong><br>{{ $matter->dispute_parties ?: '-' }}</p>
        <p class="mt"><strong>Date Received:</strong> {{ optional($matter->dispute_date_received)->format('d/m/Y') ?: '-' }}</p>
        <p class="mt"><strong>Jurisdiction:</strong><br><span class="badge {{ $matter->dispute_is_court_case ? 'badge-info' : 'badge-contract' }}">{{ $matter->disputeJurisdictionLabel() }}</span></p>
        <p class="mt"><strong>Case Type:</strong><br>{{ $matter->dispute_is_court_case ? $matter->disputeCaseTypeLabel() : '-' }}</p>
        @if($matter->isRelatedDispute())<p class="mt"><strong>Related Parent Matter:</strong><br>{{ $matter->matter_id }}</p>@endif
        @if($matter->dispute_relation_note)<p class="mt"><strong>Related Case Note:</strong><br>{{ $matter->dispute_relation_note }}</p>@endif
        @if($matter->dispute_attachment_path)<p class="mt"><strong>Initial Attachment:</strong><br><a class="file-link" target="_blank" href="{{ $fileUrl($matter->dispute_attachment_path) }}">{{ $matter->dispute_attachment_original_name }}</a></p>@endif
      @endif
      @if($matter->isContract())
      <div class="sla-admin-box mt" data-sla-url="{{ route('admin.matters.sla',$matter) }}">
        <div class="sla-clock-head">
          <strong>SLA Clock</strong>
          <span data-sla-status>{{ $matter->sla_running_started_at ? 'Running' : 'Stopped' }}</span>
        </div>
        <p>Target: <span data-sla-target>{{ $matter->sla_target_business_days }}</span> working days · Current cycle: SLA <span data-sla-cycle>{{ $matter->sla_cycle }}</span></p>
        <p>Total used: <strong data-sla-total>{{ $matter->sla_total_business_days + $currentSlaDays }}</strong> working day(s) · Remaining: <strong data-sla-remaining>{{ max(0, $matter->sla_target_business_days - ($matter->sla_total_business_days + $currentSlaDays)) }}</strong> working day(s)</p>
        <p class="sla-live-stamp">Malaysia time: <span data-sla-time>{{ now('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s') }}</span></p>
      </div>
      @endif
    </div>
  </div>

  @if($matter->isAdvisory())
  <div class="panel advisory-side-panel">
    <div class="panel-header">
      <div>
        <h3>Select Category Issue</h3>
        <p> </p>
      </div>
    </div>
    <div class="panel-body">
      <div class="advisory-card-head clean-head">
        <div>
          <span class="mini muted">CURRENT CATEGORY</span>
          <h3>{{ $matter->advisoryCategoryLabel() ?: 'Not Selected' }}</h3>
          @if($matter->advisory_category==='others' && $matter->advisory_other_category)
            <p class="muted mt-small">{{ $matter->advisory_other_category }}</p>
          @endif
        </div>
        <button class="btn btn-light small" type="button" onclick="toggleAdvisoryBox('advisoryCategoryBox')">{{ $matter->advisory_category_locked ? 'Edit Category' : 'Select Category' }}</button>
      </div>
      <div id="advisoryCategoryBox" class="advisory-collapse-box mt" style="display:none">
        @if($matter->advisory_category_locked)
          <form method="post" action="{{ route('admin.matters.advisory.category.edit',$matter) }}">
            @csrf
            <p class="muted mini mb">Unlock this category before making an amendment.</p>
            <button class="btn btn-light" type="submit">Unlock Category</button>
          </form>
        @else
          <form method="post" action="{{ route('admin.matters.advisory.category',$matter) }}" id="advisoryCategoryForm">
            @csrf
            <div class="form-group">
              <label>Category Issue</label>
              <select name="advisory_category" id="advisoryCategory" required>
                <option value="">Select category</option>
                <option value="contract_agreement" @selected($matter->advisory_category==='contract_agreement')>Contract / Agreement</option>
                <option value="compliance_regulatory" @selected($matter->advisory_category==='compliance_regulatory')>Compliance / Regulatory</option>
                <option value="ip" @selected($matter->advisory_category==='ip')>IP (Intellectual Properties)</option>
                <option value="disputes" @selected($matter->advisory_category==='disputes')>Disputes</option>
                <option value="others" @selected($matter->advisory_category==='others')>Others</option>
              </select>
            </div>
            <div class="form-group mt" id="advisoryOtherWrap" style="display:none">
              <label>Others Remark</label>
              <input name="advisory_other_category" value="{{ $matter->advisory_other_category }}" placeholder="State category issue">
            </div>
            <p class="muted mini mt">Category will be saved after selection.</p>
          </form>
          <div id="advisoryCategorySaved" class="alert alert-success mt" style="display:none">Category saved.</div>
        @endif
      </div>
    </div>
  </div>
  @else
  <div class="panel">
    <div class="panel-header">
      <div>
        <h3>{{ $matter->isDispute() ? 'Dispute Documents' : 'Client Attachments' }}</h3>
        <p>{{ $matter->isDispute() ? 'Manual dispute uploads and response documents.' : ' ' }}</p>
      </div>
    </div>
    <div class="panel-body">
      @if($matter->isDispute())
        @if($matter->dispute_attachment_path)
          <div class="attachment-row">
            <div><strong>{{ $matter->dispute_attachment_original_name }}</strong><span>Initial Dispute Attachment</span></div>
            <div class="actions-row"><a class="btn btn-light" target="_blank" href="{{ $fileUrl($matter->dispute_attachment_path) }}">View</a><a class="btn btn-primary" href="{{ $fileUrl($matter->dispute_attachment_path) }}" download>Download</a></div>
          </div>
        @endif
        @if($matter->dispute_response_attachment_path)
          <div class="attachment-row">
            <div><strong>{{ $matter->dispute_response_attachment_original_name }}</strong><span>Response Attachment</span></div>
            <div class="actions-row"><a class="btn btn-light" target="_blank" href="{{ $fileUrl($matter->dispute_response_attachment_path) }}">View</a><a class="btn btn-primary" href="{{ $fileUrl($matter->dispute_response_attachment_path) }}" download>Download</a></div>
          </div>
        @endif
        @if(!$matter->dispute_attachment_path && !$matter->dispute_response_attachment_path)<p class="muted">No dispute document uploaded.</p>@endif
      @else
        @forelse($matter->attachments as $a)
          <div class="attachment-row">
            <div><strong>{{ $a->original_name }}</strong><span>{{ $a->label }} · {{ $a->created_at->format('d/m/Y H:i') }}</span></div>
            <div class="actions-row">
              <a class="btn btn-light" target="_blank" href="{{ $fileUrl($a->path) }}">View</a>
              <a class="btn btn-light" target="_blank" onclick="window.open('{{ $fileUrl($a->path) }}').print(); return false;" href="#">Print</a>
              <a class="btn btn-primary" href="{{ $fileUrl($a->path) }}" download>Download</a>
            </div>
          </div>
        @empty
          <p class="muted">No attachment submitted by client.</p>
        @endforelse
      @endif
    </div>
  </div>
  @endif
</div>

@if($matter->isContract())
<div class="panel">
  <div class="panel-header"><div><h3>Management Approval</h3><p> </p></div></div>
  <div class="panel-body">
    @if($matter->coo_status==='pending' && !$matter->isClosed())
      <div class="actions-row management-action-row">
        <form method="post" action="{{ route('admin.matters.coo.approve',$matter) }}">@csrf<button class="btn btn-gold" type="submit">Approve</button></form>
        <button class="btn btn-danger" type="button" onclick="toggleManagementReject()">Reject</button>
      </div>
      <form method="post" action="{{ route('admin.matters.coo.reject',$matter) }}" class="mt management-reject-form" id="managementRejectForm" style="display:none">
        @csrf
        <div class="form-group"><label>Reject Remark</label><textarea name="remark" required placeholder="State management rejection reason here."></textarea></div>
        <button class="btn btn-danger mt" type="submit">Submit Reject & Terminate</button>
      </form>
    @else
      <p>Management status: <strong>{{ ucfirst($matter->coo_status) }}</strong></p>
      @if($matter->coo_reject_remark)<p class="mt">{{ $matter->coo_reject_remark }}</p>@endif
    @endif
  </div>
</div>
@endif


@if($matter->isAdvisory() && $matter->coo_status==='pending')
<div class="panel">
  <div class="panel-header"><div><h3>Admin Approval</h3><p>Advisory request only needs admin approval or rejection. No management approval is required.</p></div></div>
  <div class="panel-body">
    <div class="actions-row management-action-row">
      <form method="post" action="{{ route('admin.matters.coo.approve',$matter) }}">@csrf<button class="btn btn-gold" type="submit">Approve Advisory</button></form>
      <button class="btn btn-danger" type="button" onclick="toggleManagementReject()">Reject Advisory</button>
    </div>
    <form method="post" action="{{ route('admin.matters.coo.reject',$matter) }}" class="mt management-reject-form" id="managementRejectForm" style="display:none">
      @csrf
      <div class="form-group"><label>Reject Remark</label><textarea name="remark" required placeholder="State admin rejection reason here."></textarea></div>
      <button class="btn btn-danger mt" type="submit">Submit Reject & Close</button>
    </form>
  </div>
</div>
@endif

@if($matter->isAdvisory() && $matter->coo_status==='approved')
<div class="panel advisory-admin-panel">
  <div class="panel-header">
    <div>
      <h3>Legal Advisory Process</h3>
      <p></p>
    </div>
  </div>
  <div class="panel-body">
    <div class="advisory-process-grid">
      <div class="card pad-card advisory-control-card advisory-consultation-card">
        <div class="advisory-card-head">
          <div>
            <span class="mini muted">ADMIN CONSULTATION UPDATE</span>
            <h3>{{ $matter->consultation_remark ? 'Remark Updated' : 'Pending Remark' }}</h3>
            <p class="muted mt-small">Risk Level: <span class="badge risk-badge risk-{{ $matter->risk_level ?: 'none' }}">{{ $matter->riskLevelLabel() }}</span></p>
          </div>
          <button class="btn btn-primary small" type="button" onclick="toggleAdvisoryBox('advisoryConsultationBox')">{{ $matter->consultation_remark ? 'Update Remark' : 'Add Remark' }}</button>
        </div>
        <div class="advisory-summary-box advisory-inline-log mt">
          <strong>Advisory Remark Log</strong>
          <p class="muted mini mt-small"></p>
          <div class="remark-stack mt">
            @forelse($matter->advisoryLogs as $log)
              <div class="remark-card admin {{ $loop->first && $log->log_type === 'consultation_update' ? 'current' : '' }}">
                <div class="remark-log-head">
                  <strong>{{ ucwords(str_replace('_',' ', $log->log_type)) }}</strong>
                  @if($loop->first && $log->log_type === 'consultation_update')
                    <span class="mini-current-badge">Current Update</span>
                  @endif
                </div>
                @if($log->risk_level)
                  <p class="mt-small"><span class="muted">Risk captured for this remark:</span> <span class="badge risk-badge risk-{{ $log->risk_level }}">{{ $log->riskLevelLabel() }}</span></p>
                @endif
                <p>{{ $log->remark ?: '-' }}</p>
                @if($log->attachment_path)
                  <p><a class="file-link" target="_blank" href="{{ $fileUrl($log->attachment_path) }}">{{ $log->attachment_original_name }}</a></p>
                @endif
                <span>{{ optional($log->user)->name ?: 'Admin' }} · {{ $log->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s') }}</span>
              </div>
            @empty
              <div class="remark-card"><p>No advisory remark log yet.</p></div>
            @endforelse
          </div>
        </div>
        <div id="advisoryConsultationBox" class="advisory-collapse-box mt" style="display:none">
          <form method="post" action="{{ route('admin.matters.advisory.consultation',$matter) }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group"><label>Consultation Remark</label><textarea name="consultation_remark" required>{{ $matter->consultation_remark }}</textarea></div>
            <div class="form-group mt"><label>Risk Level</label><select name="risk_level" required><option value="">Select risk level</option><option value="low" @selected($matter->risk_level==='low')>LOW (1-4)</option><option value="medium" @selected($matter->risk_level==='medium')>MEDIUM (5-9)</option><option value="serious" @selected($matter->risk_level==='serious')>SERIOUS (10-12)</option><option value="high" @selected($matter->risk_level==='high')>HIGH (15-25)</option></select></div>
            <div class="form-group mt"><label>Attachment Upload</label><input type="file" name="consultation_attachment"></div>
            <button class="btn btn-primary mt">Save Consultation Update</button>
          </form>
        </div>
      </div>

      <div class="advisory-right-stack">
        <div class="card pad-card advisory-control-card">
          <div class="advisory-card-head">
            <div>
              <span class="mini muted">FINAL ADVISORY</span>
              <h3>{{ $matter->advisory_final_attachment_path ? 'Document Uploaded' : 'Pending Upload' }}</h3>
              <p class="muted mt-small"></p>
            </div>
            <button class="btn btn-gold small" type="button" onclick="toggleAdvisoryBox('advisoryFinalBox')">{{ $matter->advisory_final_attachment_path ? 'Replace Document' : 'Upload Document' }}</button>
          </div>
          @if($matter->advisory_final_attachment_path)
            <div class="advisory-summary-box mt">
              <strong>Final Advisory Document</strong>
              <p><a class="file-link" target="_blank" href="{{ $fileUrl($matter->advisory_final_attachment_path) }}">{{ $matter->advisory_final_attachment_original_name }}</a></p>
            </div>
          @endif
          <div id="advisoryFinalBox" class="advisory-collapse-box mt" style="display:none">
            <form method="post" action="{{ route('admin.matters.advisory.final',$matter) }}" enctype="multipart/form-data">
              @csrf
              <div class="form-group"><label>{{ $matter->advisory_final_attachment_path ? 'Replace Final Advisory Document' : 'Final Advisory Attachment' }}</label><input type="file" name="advisory_final" required></div>
              <button class="btn btn-gold mt">{{ $matter->advisory_final_attachment_path ? 'Upload Replacement' : 'Submit Final Advisory & Complete Advisory' }}</button>
            </form>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
@endif


@if($matter->isDispute())
<div class="panel">
  <div class="panel-header"><div><h3>Dispute Process</h3><p>No SLA clock. Court case closes by Case Closed button. No court case closes after response attachment upload.</p></div><div class="actions-row"><a class="btn btn-light" href="{{ route('admin.matters.dispute.related.create',$matter) }}">Add Related Matter / Case</a></div></div>
  <div class="panel-body">
    <div class="grid-2">
      <div class="card pad-card">
        <h3>Case Summary</h3>
        <p class="mt"><strong>Dispute:</strong><br>{{ $matter->dispute_summary ?: $matter->description }}</p>
        <p class="mt"><strong>Remark:</strong><br>{{ $matter->dispute_remark ?: '-' }}</p>
        <p class="mt"><strong>Jurisdiction:</strong><br>{{ $matter->disputeJurisdictionLabel() }}</p>
        @if($matter->dispute_is_court_case)
          <p class="mt"><strong>Case Type:</strong><br>{{ $matter->disputeCaseTypeLabel() }}</p>
          <p class="mt"><strong>Court Case Number:</strong><br>{{ $matter->dispute_court_case_number ?: '-' }}</p>
          <p class="mt"><strong>Judge Name:</strong><br>{{ $matter->dispute_judge_name ?: '-' }}</p>
          <p class="mt"><strong>Court Type:</strong><br>{{ $matter->disputeCourtTypeLabel() }}</p>
          <p class="mt"><strong>Status:</strong><br><span class="badge {{ $matter->dispute_court_status === 'completed' ? 'badge-info' : 'badge-approved' }}">{{ $matter->disputeCourtStatusLabel() }}</span></p>
        @else
          @php $left = $matter->disputeLimitationDaysLeft(); @endphp
          <p class="mt"><strong>Created Date:</strong><br>{{ $matter->created_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }}</p>
          <p class="mt"><strong>Limitation Start Date:</strong><br>{{ optional($matter->dispute_limitation_start_date)->format('d/m/Y') ?: '-' }}</p>
          <p class="mt"><strong>Limitation Deadline:</strong><br>{{ optional($matter->dispute_limitation_due_date)->format('d/m/Y') ?: '-' }}</p>
          <p class="mt"><strong>Balance:</strong><br>@if($left === null)-@elseif($left > 0)<span class="badge badge-pending">{{ $left }} day(s) left</span>@elseif($left === 0)<span class="badge badge-rejected">Due today</span>@else<span class="badge badge-rejected">Overdue {{ abs($left) }} day(s)</span>@endif</p>
        @endif
      </div>

      <div class="card pad-card">
        @if($matter->dispute_is_court_case)
          <h3>Court Case Update</h3>
          @if(!$matter->closed_at)
          <form method="post" action="{{ route('admin.matters.dispute.court.update',$matter) }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group"><label>Status</label><select name="dispute_court_status" required><option value="pending" @selected($matter->dispute_court_status==='pending')>Pending</option><option value="completed" @selected($matter->dispute_court_status==='completed')>Completed</option></select></div>
            <div class="form-group mt"><label>Judge Name</label><input name="dispute_judge_name" value="{{ $matter->dispute_judge_name }}" placeholder="Update current judge name"></div>
            <div class="form-group mt"><label>Date</label><input type="date" name="log_date" value="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d') }}" required><small>System saves current timestamp when submitted.</small></div>
            <div class="form-group mt"><label>Remark</label><textarea name="remark" required></textarea></div>
            <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="attachment"></div>
            <button class="btn btn-primary mt">Save Court Update</button>
          </form>
          <form method="post" action="{{ route('admin.matters.dispute.close',$matter) }}" class="mt" onsubmit="return confirm('Close this dispute case as completed?')">@csrf<button class="btn btn-gold">Case Closed</button></form>
          @else
            <p class="muted">This court dispute case is completed.</p>
          @endif
        @else
          <h3>No Court Case Response</h3>
          @if(!$matter->closed_at)
          <form method="post" action="{{ route('admin.matters.dispute.limitation',$matter) }}">
            @csrf
            <div class="choice-card"><label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="no_date" @checked($matter->dispute_limitation_mode!=='date') onchange="syncDisputeLimitation()"> No Date — count from today</label><label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="date" @checked($matter->dispute_limitation_mode==='date') onchange="syncDisputeLimitation()"> Date — count from selected date</label></div>
            <div class="form-group mt" id="disputeLimitationDateWrap" style="display:{{ $matter->dispute_limitation_mode==='date' ? 'block' : 'none' }}"><label>Selected Start Date</label><input type="date" name="dispute_limitation_start_date" value="{{ optional($matter->dispute_limitation_start_date)->format('Y-m-d') ?: now('Asia/Kuala_Lumpur')->format('Y-m-d') }}"></div>
            <button class="btn btn-light mt">Update Limitation Deadline</button>
          </form>
          <form method="post" action="{{ route('admin.matters.dispute.response',$matter) }}" enctype="multipart/form-data" class="mt-xl">
            @csrf
            <div class="form-group"><label>Response Attachment</label><input type="file" name="response_attachment" required></div>
            <div class="form-group mt"><label>Remark Optional</label><textarea name="remark"></textarea></div>
            <button class="btn btn-gold mt">Submit Attachment & Close Job</button>
          </form>
          @else
            <p><strong>Response Attachment:</strong><br>@if($matter->dispute_response_attachment_path)<a class="file-link" target="_blank" href="{{ $fileUrl($matter->dispute_response_attachment_path) }}">{{ $matter->dispute_response_attachment_original_name }}</a>@else - @endif</p>
          @endif
        @endif
      </div>
    </div>

    <div class="panel mt">
      <div class="panel-header"><div><h3>Dispute Logs</h3><p>Date, timestamp, remark and attachment evidence.</p></div></div>
      <div class="panel-body">
        @forelse($matter->disputeLogs as $log)
          <div class="remark-card admin dispute-log-card">
            <div class="section-line-head">
              <div>
                <strong>{{ ucwords(str_replace('_',' ', $log->log_type)) }} @if($log->court_status) · {{ ucfirst($log->court_status) }} @endif</strong>
                <span>{{ optional($log->log_date)->format('d/m/Y') }} · {{ $log->created_at->timezone('Asia/Kuala_Lumpur')->format('H:i:s') }}</span>
              </div>
              <button class="btn btn-light small" type="button" onclick="toggleDisputeLogEdit({{ $log->id }})">Edit Log</button>
            </div>
            <p>{{ $log->remark ?: '-' }}</p>
            @if($log->judge_name)<p><strong>Judge:</strong> {{ $log->judge_name }}</p>@endif
            @if($log->attachment_path)<p><a class="file-link" target="_blank" href="{{ $fileUrl($log->attachment_path) }}">{{ $log->attachment_original_name }}</a></p>@endif
            <form method="post" action="{{ route('admin.matters.dispute.logs.update',$log) }}" enctype="multipart/form-data" id="disputeLogEdit{{ $log->id }}" class="nested-card mt" style="display:none">
              @csrf
              @method('PUT')
              @if($matter->dispute_is_court_case)
                <div class="grid-2 compact-grid">
                  <div class="form-group"><label>Court Status</label><select name="court_status"><option value="pending" @selected($log->court_status==='pending')>Pending</option><option value="completed" @selected($log->court_status==='completed')>Completed</option></select></div>
                  <div class="form-group"><label>Judge Name</label><input name="judge_name" value="{{ $log->judge_name }}"></div>
                </div>
              @endif
              <div class="form-group mt"><label>Log Date</label><input type="date" name="log_date" value="{{ optional($log->log_date)->format('Y-m-d') ?: now('Asia/Kuala_Lumpur')->format('Y-m-d') }}" required></div>
              <div class="form-group mt"><label>Remark</label><textarea name="remark" required>{{ $log->remark }}</textarea></div>
              <div class="form-group mt"><label>Replace Attachment Optional</label><input type="file" name="attachment"></div>
              <button class="btn btn-primary mt" type="submit">Save Edited Log</button>
            </form>
          </div>
        @empty
          <p class="muted">No dispute log yet.</p>
        @endforelse
      </div>
    </div>

    @if($matter->relatedDisputes->count())
    <div class="panel mt">
      <div class="panel-header"><div><h3>Related Matters / Cases</h3><p>Child dispute cases sharing this parent Matter ID.</p></div></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Sequence</th><th>Parties</th><th>Jurisdiction</th><th>Case Type</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            @foreach($matter->relatedDisputes as $child)
              <tr><td>Related {{ $child->dispute_related_sequence }}</td><td>{{ $child->dispute_parties ?: '-' }}</td><td>{{ $child->disputeJurisdictionLabel() }}</td><td>{{ $child->dispute_is_court_case ? $child->disputeCaseTypeLabel() : '-' }}</td><td>{{ $child->statusLabel() }}</td><td><a class="btn btn-light" href="{{ route('admin.matters.show',$child) }}">Open</a></td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif
  </div>
</div>
@endif

@if($matter->isContract() && $matter->coo_status==='approved')
<div class="panel">
  <div class="panel-header"><div><h3>Contract Agreement Process Table</h3><p> </p></div><span class="badge {{ $matter->clause_locked?'badge-approved':'badge-pending' }}">{{ $matter->clause_locked?'Clause Locked':'Clause Open' }}</span></div>
  <div class="workflow-table-wrap">
    <table class="workflow-table">
      <thead>
        <tr>
          <th>Remark Clause</th>
          <th>Internal Approve</th>
          <th>Final Draft</th>
          <th>Upload Faircopy</th>
          <th>Duly Stamp</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            @if(!$matter->clause_locked && !$matter->isClosed())
            <form method="post" action="{{ route('admin.matters.clause.store',$matter) }}" enctype="multipart/form-data" id="clauseRemarkForm">
              @csrf
              <label>Admin Clause Remark</label>
              <textarea name="content" required placeholder="Type admin clause remark here. Click Save Remark to log it with date and time."></textarea>
              <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="attachment"></div>
            </form>
            <form method="post" action="{{ route('admin.matters.clause.proceed',$matter) }}" id="clauseProceedForm">@csrf</form>
            <div class="actions-row mt clause-action-row">
              <button class="btn btn-gold" type="submit" form="clauseRemarkForm">Save Remark</button>
              <button class="btn btn-light" type="button" onclick="openRequestModal()">Request</button>
              <button class="btn btn-primary" type="submit" form="clauseProceedForm">Proceed</button>
            </div>
            @else
              <p class="muted">Clause remark area locked. Rejected final draft or internal rejection will reopen this section.</p>
            @endif

            <div class="remark-stack mt">
              @foreach($matter->clauseLogs as $log)
                <div class="remark-card {{ $log->role==='admin'?'admin':'client' }}">
                  <strong>{{ strtoupper($log->role) }} · {{ str_replace('_',' ', $log->type) }}</strong>
                  <p>{{ $log->content }}</p>
                  @if($log->attachment_path)<a class="file-link" target="_blank" href="{{ $fileUrl($log->attachment_path) }}">{{ $log->attachment_original_name }}</a>@endif
                  <span>{{ $log->created_at->format('d/m/Y H:i') }}</span>
                </div>
              @endforeach
              @foreach($matter->infoRequests as $info)
                <div class="remark-card request">
                  <strong>ADMIN REQUEST TO CLIENT</strong>
                  <p>{{ $info->message }}</p>
                  @if($info->attachment_path)<a class="file-link" target="_blank" href="{{ $fileUrl($info->attachment_path) }}">{{ $info->attachment_original_name }}</a>@endif
                  <span>{{ $info->created_at->format('d/m/Y H:i') }}</span>
                  @if($info->status==='replied')
                    <div class="reply-inside"><strong>CLIENT REPLY</strong><p>{{ $info->client_reply }}</p>@if($info->client_attachment_path)<a class="file-link" target="_blank" href="{{ $fileUrl($info->client_attachment_path) }}">{{ $info->client_attachment_original_name }}</a>@endif</div>
                  @endif
                </div>
              @endforeach
            </div>
          </td>
          <td>
            @if($matter->clause_locked && $matter->internal_status!=='approved' && !$matter->isClosed())
              <form method="post" action="{{ route('admin.matters.internal.approve',$matter) }}">@csrf<button class="btn btn-gold">Approved</button></form>
              <button class="btn btn-danger mt" type="button" onclick="openInternalRejectModal()">Rejected</button>
              <button class="btn btn-light mt" type="button" onclick="openJobCloseModal()">Job Closed</button>
            @elseif($matter->internal_status==='approved')
              <span class="badge badge-approved">Approved</span>
            @else
              <p class="muted">Click Proceed first.</p>
            @endif
            @foreach($matter->clauseLogs->whereIn('type',['internal_reject_remark','job_closed_remark']) as $rejectLog)
              <div class="remark-card internal mt"><strong>{{ $rejectLog->type === 'job_closed_remark' ? 'Job Closed' : 'Internal Reject' }}</strong><p>{{ $rejectLog->content }}</p><span>{{ $rejectLog->created_at->format('d/m/Y H:i') }}</span></div>
            @endforeach
          </td>
          <td>
            @php $canUploadFinalDraft = $matter->internal_status==='approved' && !in_array($matter->client_final_status, ['pending','approved'], true); @endphp
            @if($canUploadFinalDraft)
              <form method="post" action="{{ route('admin.matters.final.upload',$matter) }}" enctype="multipart/form-data" class="mb">
                @csrf
                <label>Final Draft Attachment</label>
                <input type="file" name="final_draft" required>
                <label class="mt">Remark Optional</label>
                <textarea name="remark" placeholder="This remark will display to client."></textarea>
                <button class="btn btn-primary mt">Upload Final Draft & Stop SLA</button>
              </form>
            @elseif($matter->internal_status!=='approved')
              <p class="muted">Internal approve required.</p>
            @elseif($matter->client_final_status==='pending')
              <p class="muted">Final draft already uploaded. Waiting for client response.</p>
            @elseif($matter->client_final_status==='approved')
              <p class="muted">Client approved final draft. Final draft upload is closed.</p>
            @endif
            @foreach($matter->finalDrafts as $draft)
              <div class="final-card {{ $draft->client_status }}">
                <strong>SLA {{ $draft->sla_cycle }} · Final Draft v{{ $draft->version }}</strong>
                <p><a class="file-link" target="_blank" href="{{ $fileUrl($draft->path) }}">{{ $draft->original_name }}</a></p>
                @if($draft->remark)<p>{{ $draft->remark }}</p>@endif
                <p>SLA used: {{ $draft->sla_business_days_used }} working day(s)</p>
                <span>Status: {{ ucfirst($draft->client_status) }}</span>
                @if($draft->client_reject_remark)<p class="mt"><strong>Client reject remark:</strong><br>{{ $draft->client_reject_remark }}</p>@endif
              </div>
            @endforeach
          </td>
          <td>
            @php $hasFaircopy = $matter->faircopies->count() > 0; @endphp
            @if($matter->client_final_status==='approved' && !$hasFaircopy)
              <form method="post" action="{{ route('admin.matters.faircopy.upload',$matter) }}" enctype="multipart/form-data">
                @csrf
                <label>Faircopy</label>
                <input type="file" name="faircopy" required>
                <button class="btn btn-primary mt">Upload Faircopy</button>
              </form>
            @elseif($matter->client_final_status==='approved' && $hasFaircopy)
              <button class="btn btn-light" type="button" onclick="toggleFaircopyEdit()">Edit Faircopy</button>
              <form method="post" action="{{ route('admin.matters.faircopy.upload',$matter) }}" enctype="multipart/form-data" id="faircopyEditForm" class="mt" style="display:none">
                @csrf
                <label>Replace / Upload Updated Faircopy</label>
                <input type="file" name="faircopy" required>
                <button class="btn btn-primary mt">Submit Updated Faircopy</button>
              </form>
            @else
              <p class="muted">Waiting client approved final draft.</p>
            @endif
            @foreach($matter->faircopies as $faircopy)
              <div class="remark-card admin mt"><strong>Faircopy</strong><p><a class="file-link" target="_blank" href="{{ $fileUrl($faircopy->path) }}">{{ $faircopy->original_name }}</a></p><span>{{ $faircopy->created_at->format('d/m/Y H:i') }}</span></div>
            @endforeach
          </td>
          <td>
            @forelse($matter->dulyStamps as $duly)
              <div class="remark-card client"><strong>Duly Stamped</strong><p><a class="file-link" target="_blank" href="{{ $fileUrl($duly->path) }}">{{ $duly->original_name }}</a></p><span>{{ $duly->created_at->format('d/m/Y H:i') }}</span></div>
            @empty
              <p class="muted">Waiting client upload duly stamp.</p>
            @endforelse
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-3">
  <div class="panel">
    <div class="panel-header"><div><h3>Relevant Information</h3><p> </p></div></div>
    <div class="panel-body">
      @if(!$matter->isClosed())
      <form method="post" action="{{ route('admin.matters.contract.complete',$matter) }}" enctype="multipart/form-data" id="relevantInfoForm">
        @csrf
        <input type="hidden" name="complete_job" id="completeJobInput" value="0">
        <div class="form-group"><label>Reference ID (Optional)</label><input name="reference_id" value="{{ $matter->reference_id }}" placeholder="Optional reference ID"></div>
        <div class="form-group mt"><label>For Department / Company</label><select name="department_company_type"><option value="department" @selected($matter->department_company_type==='department')>Department</option><option value="company" @selected($matter->department_company_type==='company')>Company</option></select></div>
        <div class="form-group mt"><label>Department / Company Name</label><input name="department_company" value="{{ $matter->department_company }}"></div>
        <div class="form-group mt"><label>Parties</label><textarea name="contract_parties" required placeholder="Example: LCISB and Vendor / Partner name">{{ $matter->contract_parties }}</textarea></div>
        <div class="form-group mt"><label>Date of Agreement</label><input type="date" name="date_of_agreement" id="dateOfAgreement" value="{{ optional($matter->date_of_agreement)->format('Y-m-d') ?: now('Asia/Kuala_Lumpur')->format('Y-m-d') }}" required></div>
        <div class="form-group mt"><label>Expiry Date</label><input type="date" name="expiry_date" id="expiryDate" value="{{ optional($matter->expiry_date)->format('Y-m-d') }}" required></div>
        <div class="form-group mt"><label>Name of Agreement</label><input name="agreement_name" value="{{ $matter->agreement_name }}" required></div>
        <div class="form-group mt"><label>Duration of Agreement</label><input id="agreementDurationDisplay" value="{{ $matter->agreement_duration }}" readonly placeholder="Auto calculated from Date of Agreement and Expiry Date"><small>System auto calculates this duration.</small></div>
        <div class="form-group mt"><label>Value (RM)</label><input type="number" step="0.01" name="contract_value" value="{{ $matter->contract_value }}"></div>
        <div class="mt"><label>Additional Custom Fields</label><div id="adminCustomFields">@foreach(($matter->relevant_custom_fields ?? []) as $field)<div class="custom-field-row"><input name="custom_field_label[]" value="{{ $field['label'] ?? '' }}" placeholder="Field name"><select name="custom_field_type[]"><option value="text" @selected(($field['type'] ?? 'text')==='text')>Text</option><option value="number" @selected(($field['type'] ?? 'text')==='number')>Number</option><option value="date" @selected(($field['type'] ?? 'text')==='date')>Date</option></select><input name="custom_field_value[]" value="{{ $field['value'] ?? '' }}" placeholder="Value"><button class="btn btn-danger" type="button" onclick="this.closest('.custom-field-row').remove()">Remove</button></div>@endforeach</div><button class="btn btn-light mt" type="button" onclick="addAdminCustomField()">+ Add Field</button></div>
        <div class="form-group mt"><label>Other Terms and Conditions</label><textarea name="other_terms">{{ $matter->other_terms }}</textarea></div>
        <div class="form-group mt"><label>Attachment Uploads</label><input type="file" name="attachment"></div>
        @if($matter->relevant_attachment_path)<p class="mt"><a class="file-link" target="_blank" href="{{ $fileUrl($matter->relevant_attachment_path) }}">{{ $matter->relevant_attachment_original_name }}</a></p>@endif
        <div class="actions-row mt"><button class="btn btn-light" type="submit" onclick="document.getElementById('completeJobInput').value='0'">Save Relevant Info</button><button class="btn btn-gold" type="submit" onclick="return confirmCompleteJob(event)">Submit / Edit Relevant Info</button></div>
      </form>
      @else
        <p><strong>Reference ID (Optional):</strong><br>{{ $matter->reference_id ?: '-' }}</p>
        <p class="mt"><strong>Department / Company:</strong><br>{{ $matter->department_company ?: '-' }}</p>
        <p class="mt"><strong>Parties:</strong><br>{{ $matter->contract_parties ?: '-' }}</p>
        <p class="mt"><strong>Name of Agreement:</strong><br>{{ $matter->agreement_name ?: '-' }}</p>
        <p class="mt"><strong>Date of Agreement:</strong><br>{{ optional($matter->date_of_agreement)->format('d/m/Y') ?: '-' }}</p>
        <p class="mt"><strong>Expiry Date:</strong><br>{{ optional($matter->expiry_date)->format('d/m/Y') ?: '-' }}</p>
        <p class="mt"><strong>Duration:</strong><br>{{ $matter->agreement_duration ?: '-' }}</p>
      @endif
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div><h3>Documents Received</h3><p> </p></div></div>
    <div class="panel-body">
      @foreach($matter->attachments as $a)<p><a class="file-link" target="_blank" href="{{ $fileUrl($a->path) }}">{{ $a->original_name }}</a></p>@endforeach
      @foreach($matter->infoRequests->where('client_attachment_path','!=',null) as $info)<p><a class="file-link" target="_blank" href="{{ $fileUrl($info->client_attachment_path) }}">{{ $info->client_attachment_original_name }}</a></p>@endforeach
      @foreach($matter->dulyStamps as $d)<p><a class="file-link" target="_blank" href="{{ $fileUrl($d->path) }}">{{ $d->original_name }}</a></p>@endforeach
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div><h3>Final Report</h3><p> </p></div></div>
    <div class="panel-body">
      @php $approvedDraft = $matter->finalDrafts->firstWhere('client_status','approved'); @endphp
      <p><strong>Approved Final Draft:</strong><br>@if($approvedDraft)<a class="file-link" target="_blank" href="{{ $fileUrl($approvedDraft->path) }}">{{ $approvedDraft->original_name }}</a>@else - @endif</p>
      <p class="mt"><strong>Duly Stamp:</strong><br>{{ $matter->dulyStamps->first()?->original_name ?: '-' }}</p>
      <p class="mt"><strong>Agreement Name:</strong><br>{{ $matter->agreement_name ?: '-' }}</p>
      <p class="mt"><strong>Parties:</strong><br>{{ $matter->contract_parties ?: '-' }}</p>
      <p class="mt"><strong>Date of Agreement:</strong><br>{{ optional($matter->date_of_agreement)->format('d/m/Y') ?: '-' }}</p>
      <p class="mt"><strong>Expiry Contract:</strong><br>{{ optional($matter->expiry_date)->format('d/m/Y') ?: '-' }}</p>
      <p class="mt"><strong>Duration of Agreement:</strong><br>{{ $matter->agreement_duration ?: '-' }}</p>
      <p class="mt"><strong>SLA Log:</strong></p>
      @forelse($matter->finalDrafts->sortBy('sla_cycle') as $draft)<p>SLA {{ $draft->sla_cycle }}: {{ $draft->sla_business_days_used }} working day(s)</p>@empty<p>-</p>@endforelse
    </div>
  </div>
</div>
@endif

<div class="modal-backdrop" id="requestModal">
  <div class="modal"><div class="modal-header"><h3>Request Client Details</h3><button type="button" class="close-btn" onclick="closeRequestModal()">×</button></div><div class="modal-body">
    <form method="post" action="{{ route('admin.matters.info.request',$matter) }}" enctype="multipart/form-data">
      @csrf
      <div class="form-group"><label>Request Remark</label><textarea name="message" required></textarea></div>
      <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="attachment"></div>
      <div class="actions-row mt"><button class="btn btn-primary">Submit Request</button><button class="btn btn-light" type="button" onclick="closeRequestModal()">Undo / Close</button></div>
    </form>
  </div></div>
</div>

<div class="modal-backdrop" id="jobCloseModal">
  <div class="modal"><div class="modal-header"><h3>Job Closed Remark</h3><button type="button" class="close-btn" onclick="closeJobCloseModal()">×</button></div><div class="modal-body">
    <form method="post" action="{{ route('admin.matters.contract.close-job',$matter) }}">
      @csrf
      <div class="form-group"><label>Remark To Client</label><textarea name="remark" required placeholder="State why this contract job is closed. Client can view this remark."></textarea></div>
      <div class="actions-row mt"><button class="btn btn-danger">Submit Job Closed</button><button class="btn btn-light" type="button" onclick="closeJobCloseModal()">Cancel</button></div>
    </form>
  </div></div>
</div>

<div class="modal-backdrop" id="internalRejectModal">
  <div class="modal"><div class="modal-header"><h3>Internal Reject Remark</h3><button type="button" class="close-btn" onclick="closeInternalRejectModal()">×</button></div><div class="modal-body">
    <form method="post" action="{{ route('admin.matters.internal.reject',$matter) }}">
      @csrf
      <div class="form-group"><label>Reject Remark</label><textarea name="remark" required></textarea></div>
      <div class="actions-row mt"><button class="btn btn-danger">Submit Rejected</button><button class="btn btn-light" type="button" onclick="closeInternalRejectModal()">Cancel</button></div>
    </form>
  </div></div>
</div>

<script>
function openRequestModal(){ document.getElementById('requestModal').classList.add('active'); }
function closeRequestModal(){ document.getElementById('requestModal').classList.remove('active'); }
function openInternalRejectModal(){ document.getElementById('internalRejectModal').classList.add('active'); }
function closeInternalRejectModal(){ document.getElementById('internalRejectModal').classList.remove('active'); }
function openJobCloseModal(){ document.getElementById('jobCloseModal').classList.add('active'); }
function closeJobCloseModal(){ document.getElementById('jobCloseModal').classList.remove('active'); }
function syncAdminCustomFieldValueType(row){
  const select = row.querySelector('[name="custom_field_type[]"]');
  const valueInput = row.querySelector('[name="custom_field_value[]"]');
  if(!select || !valueInput) return;
  const type = ['text','number','date'].includes(select.value) ? select.value : 'text';
  valueInput.type = type;
  valueInput.placeholder = type === 'date' ? 'Select date' : (type === 'number' ? 'Insert number' : 'Insert text');
}
function wireAdminCustomFieldRows(){
  document.querySelectorAll('#adminCustomFields .custom-field-row').forEach(row => {
    const select = row.querySelector('[name="custom_field_type[]"]');
    if(select && !select.dataset.wired){
      select.dataset.wired = '1';
      select.addEventListener('change', () => syncAdminCustomFieldValueType(row));
    }
    syncAdminCustomFieldValueType(row);
  });
}
function addAdminCustomField(){
  const wrap = document.getElementById('adminCustomFields'); if(!wrap) return;
  const row = document.createElement('div'); row.className = 'custom-field-row';
  row.innerHTML = `<input name="custom_field_label[]" placeholder="Field name"><select name="custom_field_type[]"><option value="text">Text</option><option value="number">Number</option><option value="date">Date</option></select><input name="custom_field_value[]" placeholder="Value"><button class="btn btn-danger" type="button" onclick="this.closest('.custom-field-row').remove()">Remove</button>`;
  wrap.appendChild(row);
  wireAdminCustomFieldRows();
}
wireAdminCustomFieldRows();
function confirmCompleteJob(event){
  const input = document.getElementById('completeJobInput');
  if(!input) return true;
  input.value = confirm('Complete this job? Click OK to complete. Click Cancel to save only.') ? '1' : '0';
  return true;
}
function toggleFaircopyEdit(){
  const form = document.getElementById('faircopyEditForm');
  if(form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
function toggleManagementReject(){
  const form = document.getElementById('managementRejectForm');
  if(form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
function syncDisputeLimitation(){
  const checked = document.querySelector('input[name="dispute_limitation_mode"]:checked');
  const wrap = document.getElementById('disputeLimitationDateWrap');
  if(wrap && checked) wrap.style.display = checked.value === 'date' ? 'block' : 'none';
}
async function refreshMatterSla(){
  const box = document.querySelector('[data-sla-url]');
  if(!box) return;
  try{
    const res = await fetch(box.dataset.slaUrl, {headers:{'Accept':'application/json'}});
    if(!res.ok) return;
    const data = await res.json();
    const map = {
      '[data-sla-status]': data.running ? 'Running' : 'Stopped',
      '[data-sla-target]': data.target,
      '[data-sla-cycle]': data.cycle,
      '[data-sla-total]': data.total_used,
      '[data-sla-remaining]': data.remaining,
      '[data-sla-time]': data.malaysia_time,
    };
    Object.entries(map).forEach(([selector,value]) => {
      const el = box.querySelector(selector);
      if(el) el.textContent = value;
    });
  }catch(e){}
}

function malaysiaNowString(){
  return new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Kuala_Lumpur',
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit',
    hour12: false
  }).format(new Date()).replace(',', '');
}
function tickMatterMalaysiaClock(){
  const timeEl = document.querySelector('[data-sla-time]');
  if(timeEl) timeEl.textContent = malaysiaNowString();
}

(function(){
  const cat = document.getElementById('advisoryCategory');
  const wrap = document.getElementById('advisoryOtherWrap');
  const form = document.getElementById('advisoryCategoryForm');
  const saved = document.getElementById('advisoryCategorySaved');
  if(!cat || !form) return;
  function syncOther(){ if(wrap) wrap.style.display = cat.value === 'others' ? 'block' : 'none'; }
  async function autosave(){
    syncOther();
    if(!cat.value) return;
    try{
      const fd = new FormData(form);
      const res = await fetch(form.action, {method:'POST', body:fd, headers:{'Accept':'application/json'}});
      if(res.ok && saved){ saved.style.display='block'; setTimeout(()=>location.reload(), 700); }
    }catch(e){}
  }
  cat.addEventListener('change', autosave);
  syncOther();
})();


function toggleAdvisoryBox(id){
  const el = document.getElementById(id);
  if(!el) return;
  el.style.display = el.style.display === 'none' || el.style.display === '' ? 'block' : 'none';
}

setInterval(tickMatterMalaysiaClock, 1000);
setInterval(refreshMatterSla, 30000);
tickMatterMalaysiaClock();
refreshMatterSla();
</script>

<script>
(function(){
  const start = document.getElementById('dateOfAgreement');
  const end = document.getElementById('expiryDate');
  const out = document.getElementById('agreementDurationDisplay');
  if (!start || !end || !out) return;
  function plural(n, word){ return n + ' ' + word + (n > 1 ? 's' : ''); }
  function syncAgreementDuration(){
    if (!start.value || !end.value) { out.value = ''; return; }
    const sDate = new Date(start.value + 'T00:00:00');
    const eDate = new Date(end.value + 'T00:00:00');
    if (eDate < sDate) { out.value = 'Invalid date range'; return; }
    let years = eDate.getFullYear() - sDate.getFullYear();
    let months = eDate.getMonth() - sDate.getMonth();
    let days = eDate.getDate() - sDate.getDate();
    if (days < 0) { months--; days += new Date(eDate.getFullYear(), eDate.getMonth(), 0).getDate(); }
    if (months < 0) { years--; months += 12; }
    const parts = [];
    if (years) parts.push(plural(years, 'year'));
    if (months) parts.push(plural(months, 'month'));
    if (days) parts.push(plural(days, 'day'));
    out.value = parts.length ? parts.join(' ') : '0 days';
  }
  start.addEventListener('change', syncAgreementDuration);
  end.addEventListener('change', syncAgreementDuration);
  syncAgreementDuration();
})();
function toggleDisputeLogEdit(id){
  const box = document.getElementById('disputeLogEdit' + id);
  if (box) box.style.display = box.style.display === 'none' || !box.style.display ? 'block' : 'none';
}
</script>
@endsection
