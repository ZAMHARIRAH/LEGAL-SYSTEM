@extends('layouts.authenticated')
@section('title','Submit Legal Request')
@section('page_title','Submit Legal Request')
@section('page_subtitle','Client submits Contract Agreement or Advisory request. Dispute is managed internally by admin.')
@section('content')
@php
  $oldType = old('type', 'contract_agreement');
  $oldDeptCompanyType = old('department_company_type', 'department');
  $oldDeptCompany = old('department_company');
  $oldCompanyIsOther = $oldDeptCompanyType === 'company' && $oldDeptCompany && !in_array($oldDeptCompany, $companies, true);
@endphp
<div class="panel">
  <div class="panel-header"><div><h3>Request Form</h3><p>Question fields will change based on selected request type.</p></div></div>
  <div class="panel-body">
    <form method="post" action="{{ route('client.requests.store') }}" enctype="multipart/form-data">@csrf
      <div class="form-grid">
        <div class="form-group"><label>Type of Request</label><select name="type" id="requestType" required><option value="contract_agreement" @selected($oldType === 'contract_agreement')>Contract Agreement</option><option value="advisory" @selected($oldType === 'advisory')>Advisory</option></select></div>
        <div class="form-group"><label>Client Name</label><input value="{{ auth()->user()->name }}" readonly></div>

        <div class="form-group contract-only"><label>For Department / Company</label><select name="department_company_type" id="deptCompanyType"><option value="department" @selected($oldDeptCompanyType === 'department')>Department</option><option value="company" @selected($oldDeptCompanyType === 'company')>Company</option></select></div>
        <div class="form-group contract-only" id="departmentWrap"><label>Department</label><select id="departmentSelect" data-target="department_company"><option value="">Select Department</option>@foreach($departments as $department)<option value="{{ $department }}" @selected($oldDeptCompanyType === 'department' && $oldDeptCompany === $department)>{{ $department }}</option>@endforeach</select></div>
        <div class="form-group contract-only" id="companyWrap" style="display:none"><label>Company</label><select id="companySelect" data-target="department_company"><option value="">Select Company</option>@foreach($companies as $company)<option value="{{ $company }}" @selected($oldDeptCompanyType === 'company' && $oldDeptCompany === $company)>{{ $company }}</option>@endforeach<option value="__other__" @selected($oldCompanyIsOther)>Other PLT’s / Add New</option></select></div>
        <div class="form-group contract-only" id="companyOtherWrap" style="display:none"><label>Add New Company / PLT</label><input id="companyOtherInput" value="{{ $oldCompanyIsOther ? $oldDeptCompany : '' }}" placeholder="Insert company / PLT name"></div>
        <input type="hidden" name="department_company" id="departmentCompanyValue" value="{{ old('department_company') }}">

        <div class="form-group"><label>Deadline Urgency</label><select name="deadline_urgency" id="deadlineUrgency" required><option value="Normal" data-class="urgency-normal" @selected(old('deadline_urgency') === 'Normal')>Normal : more than 10 working days remaining</option><option value="Urgent" data-class="urgency-urgent" @selected(old('deadline_urgency') === 'Urgent')>Urgent : 5 to 10 working days remaining</option><option value="Critical" data-class="urgency-critical" @selected(old('deadline_urgency') === 'Critical')>Critical : 0 to 4 working days remaining</option></select><small class="muted contract-only">The request will continue to be processed according to the standard 14-working-day SLA.  </small></div>
        <div class="form-group full"><label>Description of Request</label><textarea name="description" required placeholder='Example: "sales and purchase agreement", "tenancy agreement"'>{{ old('description') }}</textarea></div>

        <div class="form-group full contract-only"><label>Remark for Clause / Relevant Information</label>
          <div class="relevant-box">
            <div class="form-grid">
              <div class="form-group"><label>Reference ID (Optional)</label><input name="reference_id" value="{{ old('reference_id') }}" placeholder="Optional"></div>
              <div class="form-group"><label>Name of Agreement</label><input name="agreement_name" value="{{ old('agreement_name') }}" placeholder="Example: Tenancy Agreement"></div>
              <div class="form-group full"><label>Parties</label><textarea name="contract_parties" placeholder="Example: LCISB and Vendor / Partner name">{{ old('contract_parties') }}</textarea></div>
              <div class="form-group"><label>Date of Agreement</label><input type="date" name="date_of_agreement" id="dateOfAgreement" value="{{ old('date_of_agreement') }}"></div>
              <div class="form-group"><label>Expiry Date</label><input type="date" name="expiry_date" id="expiryDate" value="{{ old('expiry_date') }}"></div>
              <div class="form-group"><label>Duration of Agreement</label><input id="agreementDurationDisplay" readonly placeholder="Auto calculated"></div>
              <div class="form-group"><label>Value (RM)</label><input type="number" step="0.01" name="contract_value" value="{{ old('contract_value') }}"></div>
              <div class="form-group full"><label>Additional Custom Fields</label><div id="customFields"></div><button class="btn btn-light mt" type="button" onclick="addCustomField()">+ Add Field</button><small>Use this when a specific agreement needs extra text, number or date information.</small></div>
              <div class="form-group full"><label>Other Terms and Conditions</label><textarea name="other_terms">{{ old('other_terms') }}</textarea></div>
            </div>
          </div>
          <textarea name="clause_remark" class="mt" placeholder="Insert clause instruction / clause remark if any.">{{ old('clause_remark') }}</textarea>
        </div>

        <div class="form-group full"><label>Attachment</label><input type="file" name="attachment"><small class="muted">File upload cannot be restored after validation error. Reattach the file before submitting again.</small></div>
      </div>
      <div class="actions-row mt"><button class="btn btn-primary">Submit Request</button><a class="btn btn-light" href="{{ route('client.dashboard') }}">Cancel</a></div>
    </form>
  </div>
</div>
<script>
function escapeAttr(value){
  return String(value ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
function syncCustomFieldValueType(row){
  const select = row.querySelector('[name="custom_field_type[]"]');
  const valueInput = row.querySelector('[name="custom_field_value[]"]');
  if(!select || !valueInput) return;
  const type = ['text','number','date'].includes(select.value) ? select.value : 'text';
  valueInput.type = type;
  valueInput.placeholder = type === 'date' ? 'Select date' : (type === 'number' ? 'Insert number' : 'Insert text');
}
function addCustomField(label='', type='text', value=''){
  const wrap = document.getElementById('customFields');
  const row = document.createElement('div');
  row.className = 'custom-field-row';
  row.innerHTML = `<input name="custom_field_label[]" placeholder="Field name" value="${escapeAttr(label)}"><select name="custom_field_type[]"><option value="text">Text</option><option value="number">Number</option><option value="date">Date</option></select><input name="custom_field_value[]" placeholder="Value" value="${escapeAttr(value)}"><button class="btn btn-danger" type="button" onclick="this.closest('.custom-field-row').remove()">Remove</button>`;
  wrap.appendChild(row);
  row.querySelector('select').value = ['text','number','date'].includes(type) ? type : 'text';
  row.querySelector('select').addEventListener('change', () => syncCustomFieldValueType(row));
  syncCustomFieldValueType(row);
}
(function(){
  const type = document.getElementById('requestType');
  const contractOnly = document.querySelectorAll('.contract-only');
  const deptType = document.getElementById('deptCompanyType');
  const departmentWrap = document.getElementById('departmentWrap');
  const companyWrap = document.getElementById('companyWrap');
  const companyOtherWrap = document.getElementById('companyOtherWrap');
  const departmentSelect = document.getElementById('departmentSelect');
  const companySelect = document.getElementById('companySelect');
  const companyOtherInput = document.getElementById('companyOtherInput');
  const hidden = document.getElementById('departmentCompanyValue');
  function syncType(){ contractOnly.forEach(el => el.style.display = type.value === 'contract_agreement' ? '' : 'none'); }
  function syncDeptCompany(){
    const isCompany = deptType.value === 'company';
    departmentWrap.style.display = isCompany ? 'none' : '';
    companyWrap.style.display = isCompany ? '' : 'none';
    companyOtherWrap.style.display = isCompany && companySelect.value === '__other__' ? '' : 'none';
    hidden.value = isCompany ? (companySelect.value === '__other__' ? companyOtherInput.value : companySelect.value) : departmentSelect.value;
  }
  [type, deptType, departmentSelect, companySelect, companyOtherInput].forEach(el => el && el.addEventListener('input', () => { syncType(); syncDeptCompany(); }));
  [type, deptType, departmentSelect, companySelect].forEach(el => el && el.addEventListener('change', () => { syncType(); syncDeptCompany(); }));
  syncType(); syncDeptCompany();
})();
(function(){
  const start = document.getElementById('dateOfAgreement');
  const end = document.getElementById('expiryDate');
  const out = document.getElementById('agreementDurationDisplay');
  function plural(n, word){ return n + ' ' + word + (n > 1 ? 's' : ''); }
  function sync(){
    if(!start.value || !end.value){ out.value=''; return; }
    const s = new Date(start.value+'T00:00:00'), e = new Date(end.value+'T00:00:00');
    if(e < s){ out.value='Invalid date range'; return; }
    let years=e.getFullYear()-s.getFullYear(), months=e.getMonth()-s.getMonth(), days=e.getDate()-s.getDate();
    if(days<0){ months--; days += new Date(e.getFullYear(), e.getMonth(), 0).getDate(); }
    if(months<0){ years--; months += 12; }
    const parts=[]; if(years) parts.push(plural(years,'year')); if(months) parts.push(plural(months,'month')); if(days) parts.push(plural(days,'day'));
    out.value = parts.length ? parts.join(' ') : '0 days';
  }
  start && start.addEventListener('change', sync); end && end.addEventListener('change', sync); sync();
})();
@foreach(old('custom_field_label', []) as $i => $label)
addCustomField(@json($label), @json(old('custom_field_type.'.$i, 'text')), @json(old('custom_field_value.'.$i, '')));
@endforeach
</script>
@endsection
