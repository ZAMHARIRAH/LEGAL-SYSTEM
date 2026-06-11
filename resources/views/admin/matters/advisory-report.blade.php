@extends('layouts.authenticated')
@section('title','Legal Advisory Report')
@section('page_title','Legal Advisory Report')
@section('page_subtitle',' ')
@section('content')
@php
  $categoryColors = [
    'contract_agreement' => '#0b2545',
    'compliance_regulatory' => '#4b5563',
    'disputes' => '#7c2d12',
    'ip' => '#0f766e',
    'others' => '#7c3aed',
    'not_set' => '#cbd5e1',
  ];
  $riskClass = ['low'=>'risk-low','medium'=>'risk-medium','serious'=>'risk-serious','high'=>'risk-high','not_set'=>'risk-none'];
  $riskName = ['low'=>'LOW (ISO Green)','medium'=>'MEDIUM (ISO Yellow)','serious'=>'SERIOUS (ISO Orange)','high'=>'HIGH (ISO Red)','not_set'=>'Not Set'];
  $maxDept = max(1, count($departmentTotals) ? max($departmentTotals) : 1);
  // Always show the full month cycle in the report so yearly reporting stays consistent.
  $displayMonths = $monthKeys;
@endphp
<div class="report-toolbar no-print">
  <form method="get" class="filter-form">
    <label>Archive Year</label>
    <select name="year" onchange="this.form.submit()">
      @foreach($availableYears as $year)
        <option value="{{ $year }}" @selected((string)$year === (string)$selectedYear)>{{ $year }}</option>
      @endforeach
      <option value="all" @selected($selectedYear === 'all')>All Year Archive</option>
    </select>
  </form>
  <button class="btn btn-primary" onclick="window.print()">Print Advisory Report</button>
</div>

<div class="advisory-report print-report">
  <div class="advice-hero panel">
    <div>
      <h2>LEGAL ADVICE – Monthly Request Summary{{ $selectedYear !== 'all' ? ' '.$selectedYear : '' }}</h2>
      <p> </p>
    </div>
    <div class="advice-hero-icon">⚖</div>
  </div>

  <div class="advice-top-grid">
    <div class="panel advice-overview">
      <h3>Monthly Overview</h3>
      <p> </p>
      <div class="month-count-grid">
        @foreach($displayMonths as $key)
          <div class="month-count-card">
            <span>{{ $monthLabels[$key] ?? $key }}</span>
            <strong>{{ $monthTotals[$key] ?? 0 }}</strong>
          </div>
        @endforeach
      </div>
    </div>
    <div class="panel advice-insights">
      <h3>Key Insights Panel</h3>
      @foreach($insights as $insight)
        <div class="insight-card">
          <div class="insight-icon">⚖</div>
          <div><strong>{{ $insight['title'] }}</strong><p>{{ $insight['body'] }}</p></div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="advice-main-grid">
    <div class="panel advice-category-panel">
      <h3>Category Breakdown</h3>
      <p> </p>
      <div class="advice-category-grid">
        @foreach($displayMonths as $key)
          @php
            $total = max(0, $monthTotals[$key] ?? 0);
            $rows = $categoryBuckets[$key] ?? [];
            $cursor = 0;
            $segments = [];
            foreach ($categoryLabels as $catKey => $catLabel) {
              $count = $rows[$catKey] ?? 0;
              if ($count <= 0) continue;
              $start = $cursor;
              $end = $cursor + (($count / max(1, $total)) * 100);
              $segments[] = ($categoryColors[$catKey] ?? '#94a3b8').' '.$start.'% '.$end.'%';
              $cursor = $end;
            }
            $gradient = count($segments) ? implode(', ', $segments) : '#d6d3d1 0 100%';
          @endphp
          <div class="advice-month-card">
            <div class="advice-month-title">{{ $monthLabels[$key] ?? $key }}</div>
            <div class="advice-month-content">
              <div class="advice-donut" style="background: conic-gradient({{ $gradient }});"><span>{{ $total }}</span></div>
              <div class="advice-category-list">
                @foreach($categoryLabels as $catKey => $catLabel)
                  @php $count = $rows[$catKey] ?? 0; @endphp
                  @if($count > 0 || $total === 0 && $catKey === 'not_set')
                    <div class="advice-legend-row">
                      <span class="legend-dot" style="background:{{ $categoryColors[$catKey] ?? '#94a3b8' }}"></span>
                      <span>{{ $total === 0 && $catKey === 'not_set' ? 'No data' : $catLabel }}</span>
                      <strong>{{ $total === 0 && $catKey === 'not_set' ? 0 : $count }}</strong>
                    </div>
                  @endif
                @endforeach
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="panel advice-dept-panel">
      <h3>Department Contribution</h3>
      <p> </p>
      <div class="dept-bars">
        @forelse($departmentTotals as $dept => $count)
          <div class="dept-bar-row">
            <span>{{ $dept }}</span>
            <div class="dept-bar-track"><div class="dept-bar-fill" style="width:{{ round(($count / $maxDept) * 100) }}%"></div></div>
            <strong>{{ $count }}</strong>
          </div>
        @empty
          <p class="muted">No department data yet.</p>
        @endforelse
      </div>
    </div>
  </div>

  <div class="report-grid-2">
    <div class="panel">
      <h3>Risk Level Summary</h3>
      <p> </p>
      <table class="table report-table compact-table">
        <thead><tr><th>Risk Level</th><th>Total</th><th>Percentage</th></tr></thead>
        <tbody>
          @foreach($riskLabels as $riskKey => $label)
            @php $count = $riskTotals[$riskKey] ?? 0; @endphp
            <tr>
              <td><span class="risk-badge {{ $riskClass[$riskKey] ?? 'risk-none' }}">{{ $riskName[$riskKey] ?? $label }}</span></td>
              <td>{{ $count }}</td>
              <td>{{ $grandTotal ? round(($count / $grandTotal) * 100) : 0 }}%</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="panel">
      <h3>Admin Response Summary</h3>
      <p> </p>
      <table class="table report-table compact-table">
        <tbody>
          <tr><th>Total Advisory Requests</th><td>{{ $grandTotal }}</td></tr>
          <tr><th>Admin Responded / Updated</th><td>{{ $adminRespondedCount }} / {{ $grandTotal }} ({{ $responseRate }}%)</td></tr>
          <tr><th>Completed Advisory</th><td>{{ $completedCount }} / {{ $grandTotal }} ({{ $completionRate }}%)</td></tr>
          <tr><th>Client Requests</th><td>{{ $sourceTotals['client_request'] ?? 0 }}</td></tr>
          <tr><th>Admin Created</th><td>{{ $sourceTotals['admin_created'] ?? 0 }}</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h3>Monthly Category Table</h3>
    <p> </p>
    <table class="table report-table compact-table">
      <thead>
        <tr><th>Month</th>@foreach($categoryLabels as $label)<th>{{ $label }}</th>@endforeach<th>Total</th></tr>
      </thead>
      <tbody>
        @foreach($displayMonths as $key)
          <tr>
            <td>{{ $monthLabels[$key] ?? $key }}</td>
            @foreach($categoryLabels as $catKey => $label)<td>{{ $categoryBuckets[$key][$catKey] ?? 0 }}</td>@endforeach
            <td><strong>{{ $monthTotals[$key] ?? 0 }}</strong></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="panel no-print">
    <h3>Archive Year Summary</h3>
    <p> </p>
    <table class="table report-table compact-table">
      <thead><tr><th>Year</th><th>Total Advisory</th><th>Open Report</th></tr></thead>
      <tbody>
        @foreach($archiveYears as $row)
          <tr><td>{{ $row['year'] }}</td><td>{{ $row['total'] }}</td><td><a class="btn btn-light" href="{{ route('admin.matters.advisory.report',['year'=>$row['year']]) }}">Open</a></td></tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
