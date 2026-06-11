@extends('layouts.authenticated')
@section('title','Add New Dispute Case')
@section('page_title', $parent ? 'Add Related Dispute Case' : 'Add New Dispute Case')
@section('page_subtitle', $parent ? 'Create a related child case under the same parent Matter ID.' : '')
@section('content')
<div class="panel">
  <div class="panel-header"><div><h3>Dispute Case Form</h3><p> </p></div></div>
  <div class="panel-body">
    <form method="post" action="{{ $parent ? route('admin.matters.dispute.related.store', $parent) : route('admin.matters.dispute.store') }}" enctype="multipart/form-data">
      @csrf
      @if($parent)
        <div class="alert alert-success"><strong>Parent Matter ID:</strong> {{ $parent->matter_id }}<br>This related case will share the same Matter ID and display as a child row in the dispute dashboard.</div>
        <div class="form-group mt"><label>Related Matter / Case Note</label><textarea name="dispute_relation_note" required placeholder="State how this case is related to the parent case.">{{ old('dispute_relation_note') }}</textarea></div>
      @endif
      <div class="grid-2 compact-grid">
        <div class="form-group"><label>Parties</label><textarea name="dispute_parties" required placeholder="Example: LCISB vs Vendor / Parent / External Party">{{ old('dispute_parties') }}</textarea></div>
        <div class="form-group"><label>Date Received</label><input type="date" name="dispute_date_received" value="{{ old('dispute_date_received', now('Asia/Kuala_Lumpur')->format('Y-m-d')) }}" required></div>
      </div>
      <div class="form-group mt"><label>Dispute</label><textarea name="dispute_summary" required placeholder="Summarise the dispute issue.">{{ old('dispute_summary') }}</textarea></div>
      <div class="form-group mt"><label>Remark</label><textarea name="dispute_remark" placeholder="Internal remark / background note.">{{ old('dispute_remark') }}</textarea></div>
      <div class="form-group mt"><label>Attachment Upload</label><input type="file" name="attachment"></div>

      <div class="choice-card mt-xl">
        <label class="choice-line"><input type="radio" name="dispute_case_kind" value="court" checked onchange="syncCaseKind()"> Court Case</label>
        <label class="choice-line"><input type="radio" name="dispute_case_kind" value="no_court" onchange="syncCaseKind()"> No Court Case</label>
      </div>

      <div id="courtCaseBlock" class="nested-card mt">
        <h3>Court Case Details</h3>
        <div class="grid-2 compact-grid mt">
          <div class="form-group"><label>Case Type</label><select name="dispute_case_type"><option value="civil" @selected(old('dispute_case_type')==='civil')>Civil</option><option value="criminal" @selected(old('dispute_case_type')==='criminal')>Criminal</option></select></div>
          <div class="form-group"><label>Court Case Number</label><input name="dispute_court_case_number" value="{{ old('dispute_court_case_number') }}" placeholder="Example: WA-A-23-01/2026"></div>
          <div class="form-group"><label>Judge Name</label><input name="dispute_judge_name" value="{{ old('dispute_judge_name') }}" placeholder="Example:  Judge Name"></div>
        </div>
        <div class="grid-2 compact-grid mt">
          <div class="form-group"><label>Jurisdiction</label><input value="COURT" readonly></div>
          <div class="form-group"><label>Status</label><select name="dispute_court_status"><option value="pending">Pending</option><option value="completed">Completed</option></select></div>
          <div class="form-group"><label>Court Type</label><select name="dispute_court_type" id="courtType" onchange="syncCourtType()"><option value="magistrate">Magistrate</option><option value="sessions">Sessions</option><option value="high_court">High Court</option><option value="custom">Add New Option</option></select></div>
        </div>
        <div class="form-group mt" id="customCourtTypeWrap" style="display:none"><label>New Court Type / Checkbox Option</label><input name="dispute_court_type_custom" placeholder="Example: Industrial Court / Tribunal"></div>
        <div class="grid-2 compact-grid mt">
          <div class="form-group"><label>Judge Name for This Log</label><input name="court_log_judge_name" value="{{ old('court_log_judge_name') }}" placeholder="Leave blank if same as current judge"></div>
          <div class="form-group"><label>Log Date</label><input type="date" name="court_log_date" value="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d') }}"><small> </small></div>
          </div>
        <div class="form-group mt"><label>Attachment Optional</label><input type="file" name="court_log_attachment"></div>
        <div class="form-group mt"><label>Remark Log</label><textarea name="court_log_remark" placeholder="Court update remark. Saved with date and time log."></textarea></div>
      </div>

      <div id="noCourtBlock" class="nested-card mt" style="display:none">
        <h3>No Court Case Details</h3>
        <div class="form-group mt"><label>Jurisdiction</label><input value="COMPANY" readonly></div>
        <p class="muted">Limitation deadline uses 7 working days.</p>
        <div class="choice-card mt">
          <label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="no_date" checked onchange="syncLimitationMode()"> No Date — count 7 working days from created date</label>
          <label class="choice-line"><input type="radio" name="dispute_limitation_mode" value="date" onchange="syncLimitationMode()"> Date — count 7 working days from selected date</label>
        </div>
        <div class="form-group mt" id="limitationDateWrap" style="display:none"><label>Selected Start Date</label><input type="date" name="dispute_limitation_start_date" value="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d') }}"></div>
      </div>

      <div class="actions-row mt-xl"><button class="btn btn-primary">Create Dispute Case</button><a class="btn btn-light" href="{{ route('admin.matters.index',['type'=>'dispute']) }}">Cancel</a></div>
    </form>
  </div>
</div>
<script>
function checkedValue(name){ const el = document.querySelector('input[name="'+name+'"]:checked'); return el ? el.value : null; }
function syncCaseKind(){
  const kind = checkedValue('dispute_case_kind');
  document.getElementById('courtCaseBlock').style.display = kind === 'court' ? 'block' : 'none';
  document.getElementById('noCourtBlock').style.display = kind === 'no_court' ? 'block' : 'none';
}
function syncCourtType(){ document.getElementById('customCourtTypeWrap').style.display = document.getElementById('courtType').value === 'custom' ? 'block' : 'none'; }
function syncLimitationMode(){ document.getElementById('limitationDateWrap').style.display = checkedValue('dispute_limitation_mode') === 'date' ? 'block' : 'none'; }
syncCaseKind(); syncCourtType(); syncLimitationMode();
</script>
@endsection
