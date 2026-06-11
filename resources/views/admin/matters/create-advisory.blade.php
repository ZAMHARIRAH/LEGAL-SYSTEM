@extends('layouts.authenticated')
@section('title','Create Manual Advisory')
@section('page_title','Manual Advisory Input')
@section('page_subtitle',' ')
@section('content')
<div class="panel">
  <div class="panel-header"><div><h3>Create Advisory Matter</h3><p> </p></div></div>
  <div class="panel-body">
    <form method="post" action="{{ route('admin.matters.advisory.store') }}" enctype="multipart/form-data">@csrf
      <div class="form-grid">
        <div class="form-group full">
          <label>Existing Client Account (Optional)</label>
          <select name="client_id" id="manualClientSelect">
            <option value="">Select existing client if available</option>
            @foreach($clients as $client)
              <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->name }} - {{ $client->email }}</option>
            @endforeach
          </select>
          <small class="muted"> </small>
        </div>

        <div class="form-group"><label>Client Name (For unregistered client)</label><input name="pending_client_name" id="pendingClientName" value="{{ old('pending_client_name') }}" placeholder="Insert client name if account does not exist"></div>
        <div class="form-group"><label>Client Email (For future account matching)</label><input type="email" name="pending_client_email" id="pendingClientEmail" value="{{ old('pending_client_email') }}" placeholder="Email to be matched when client registers"></div>
        <div class="form-group full"><label>Department / Company (Optional)</label><input name="pending_client_department" value="{{ old('pending_client_department') }}" placeholder="Example: Business Department"></div>

        <div class="form-group"><label>Deadline Urgency</label><select name="deadline_urgency" id="manualDeadlineUrgency" required><option value="Normal" @selected(old('deadline_urgency') === 'Normal')>Normal : more than 10 working days remaining</option><option value="Urgent" @selected(old('deadline_urgency') === 'Urgent')>Urgent : 5 to 10 working days remaining</option><option value="Critical" @selected(old('deadline_urgency') === 'Critical')>Critical : 0 to 4 working days remaining</option></select></div>
        <div class="form-group full"><label>Description of Request</label><textarea name="description" required placeholder="Manual advisory request description.">{{ old('description') }}</textarea></div>
        <div class="form-group full"><label>Initial Attachment Optional</label><input type="file" name="attachment"></div>
      </div>

      <div class="section-divider"><strong>Advisory Review Details</strong><span>Optional during creation</span></div>
      <div class="form-grid">
        <div class="form-group"><label>Category Issue</label><select name="advisory_category" id="manualAdvisoryCategory"><option value="">Select later</option><option value="contract_agreement" @selected(old('advisory_category') === 'contract_agreement')>Contract / Agreement</option><option value="compliance_regulatory" @selected(old('advisory_category') === 'compliance_regulatory')>Compliance / Regulatory</option><option value="ip" @selected(old('advisory_category') === 'ip')>IP (Intellectual Properties)</option><option value="disputes" @selected(old('advisory_category') === 'disputes')>Disputes</option><option value="others" @selected(old('advisory_category') === 'others')>Others</option></select></div>
        <div class="form-group" id="manualOtherWrap" style="display:none"><label>Others Remark</label><input name="advisory_other_category" value="{{ old('advisory_other_category') }}" placeholder="State category issue"></div>
        <div class="form-group"><label>Risk Level</label><select name="risk_level"><option value="">Select later</option><option value="low" @selected(old('risk_level') === 'low')>LOW (1-4) - ISO Green</option><option value="medium" @selected(old('risk_level') === 'medium')>MEDIUM (5-9) - ISO Yellow</option><option value="serious" @selected(old('risk_level') === 'serious')>SERIOUS (10-12) - ISO Orange</option><option value="high" @selected(old('risk_level') === 'high')>HIGH (15-25) - ISO Red</option></select><small class="urgency-hint"> </small></div>
        <div class="form-group full"><label>Consultation Remark Optional</label><textarea name="consultation_remark">{{ old('consultation_remark') }}</textarea></div>
        <div class="form-group full"><label>Consultation Attachment Optional</label><input type="file" name="consultation_attachment"></div>
        <div class="form-group full"><label>Final Advisory Attachment Optional</label><input type="file" name="advisory_final"></div>
      </div>
      <div class="actions-row mt"><button class="btn btn-primary">Create Advisory Matter</button><a class="btn btn-light" href="{{ route('admin.matters.index',['type'=>'advisory']) }}">Cancel</a></div>
    </form>
  </div>
</div>
<script>
(function(){
  const cat=document.getElementById('manualAdvisoryCategory');
  const wrap=document.getElementById('manualOtherWrap');
  const clientSelect=document.getElementById('manualClientSelect');
  const pendingName=document.getElementById('pendingClientName');
  const pendingEmail=document.getElementById('pendingClientEmail');
  function sync(){wrap.style.display=cat.value==='others'?'block':'none';}
  function syncClientMode(){
    const disabled = !!clientSelect.value;
    pendingName.disabled = disabled;
    pendingEmail.disabled = disabled;
    if(disabled){ pendingName.classList.add('is-disabled'); pendingEmail.classList.add('is-disabled'); }
    else { pendingName.classList.remove('is-disabled'); pendingEmail.classList.remove('is-disabled'); }
  }
  cat.addEventListener('change',sync); sync();
  clientSelect.addEventListener('change', syncClientMode); syncClientMode();
})();
</script>
@endsection
