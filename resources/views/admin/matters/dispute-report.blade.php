@extends('layouts.authenticated')
@section('title','Dispute Report')
@section('page_title','Dispute Report')
@section('page_subtitle',' ')
@section('content')
<div class="report-toolbar no-print">
  <form class="actions-row" method="get">
    <label>Archive Year</label>
    <select name="year" onchange="this.form.submit()">
      @foreach($availableYears as $year)
        <option value="{{ $year }}" @selected((string)$selectedYear === (string)$year)>{{ $year }}</option>
      @endforeach
      <option value="all" @selected($selectedYear === 'all')>All Year Archive</option>
    </select>
    <button class="btn btn-light" type="button" onclick="window.print()">Print Report</button>
  </form>
</div>

<div class="dispute-report-shell">
  <div class="dispute-report-title">
    <div class="report-icon">⚖</div>
    <div>
      <h1>LEGAL DISPUTES</h1>
      <p>Monthly dispute summary for {{ $selectedYear === 'all' ? 'All Year Archive' : $selectedYear }}</p>
    </div>
    <div class="report-icon">▤</div>
  </div>

  <div class="dispute-kpi-grid">
    <div><span>Total Disputes</span><strong>{{ $totalDisputes }}</strong></div>
    <div><span>Active Disputes</span><strong>{{ $activeTotal }}</strong></div>
    <div><span>Court Jurisdiction</span><strong>{{ $courtTotal }}</strong></div>
    <div><span>Company Jurisdiction</span><strong>{{ $companyTotal }}</strong></div>
    <div><span>Completed</span><strong>{{ $completedTotal }}</strong></div>
  </div>

  <div class="panel dispute-report-panel">
    <div class="panel-header"><div><h3>Monthly Legal Disputes</h3><p> </p></div></div>
    <div class="table-wrap">
      <table class="dispute-report-table">
        <thead>
          <tr>
            <th>Months</th>
            <th>Active Disputes</th>
            <th>Jurisdiction</th>
            <th>Case Type</th>
            <th>Parties</th>
          </tr>
        </thead>
        <tbody>
          @foreach($monthly as $month)
            @php $rowCount = max(1, count($month['parties'])); @endphp
            @if($rowCount === 1 && count($month['parties']) === 0)
              <tr>
                <td class="month-cell">{{ strtoupper(date('F', strtotime($month['label']))) }}</td>
                <td class="count-cell">0</td>
                <td>-</td>
                <td>-</td>
                <td class="muted">No dispute recorded.</td>
              </tr>
            @else
              @foreach($month['parties'] as $i => $entry)
                <tr>
                  @if($i === 0)
                    <td class="month-cell" rowspan="{{ $rowCount }}">{{ strtoupper(date('F', strtotime($month['label']))) }}</td>
                    <td class="count-cell" rowspan="{{ $rowCount }}">
                      <strong>{{ $month['total'] }}</strong>
                      <div class="mini-bars">
                        <span title="Court">Court {{ $month['court'] }}</span>
                        <span title="Company">Company {{ $month['company'] }}</span>
                      </div>
                    </td>
                  @endif
                  <td><span class="jurisdiction-pill {{ strtolower($entry['jurisdiction']) }}">{{ $entry['jurisdiction'] }}</span></td>
                  <td>{{ $entry['case_type'] }}</td>
                  <td>{{ $entry['parties'] }} @if($entry['child'])<br><span class="muted">Related child case · {{ $entry['matter_id'] }}</span>@endif</td>
                </tr>
              @endforeach
            @endif
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="grid-2 dispute-report-bottom">
    <div class="panel">
      <div class="panel-header"><div><h3>Jurisdiction Summary</h3><p> </p></div></div>
      <div class="panel-body">
        <div class="horizontal-stat"><span>COURT</span><strong>{{ $courtTotal }}</strong><div><i style="width:{{ $totalDisputes ? round(($courtTotal/$totalDisputes)*100) : 0 }}%"></i></div></div>
        <div class="horizontal-stat"><span>COMPANY</span><strong>{{ $companyTotal }}</strong><div><i style="width:{{ $totalDisputes ? round(($companyTotal/$totalDisputes)*100) : 0 }}%"></i></div></div>
      </div>
    </div>
    <div class="panel">
      <div class="panel-header"><div><h3>Archive Year Summary</h3><p></p></div></div>
      <div class="table-wrap"><table><thead><tr><th>Year</th><th>Total Dispute</th></tr></thead><tbody>@forelse($yearRows as $row)<tr><td>{{ $row->report_year }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">No dispute record.</td></tr>@endforelse</tbody></table></div>
    </div>
  </div>
</div>
@endsection
