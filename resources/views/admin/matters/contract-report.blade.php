@extends('layouts.authenticated')
@section('title','Contract Agreement Report')
@section('page_title','Contract Agreement Report')
@section('page_subtitle',' ')
@section('content')
@php
  $reportTitle = $selectedYear === 'all' ? 'All Year Contract Agreement Performance' : 'Contract Agreement Performance - '.$selectedYear;
  $activeMonthKeys = collect($monthKeys)->filter(fn($key) => ($monthTotals[$key] ?? 0) > 0)->values()->all();
  $displayMonthKeys = $selectedYear === 'all' ? (count($activeMonthKeys) ? $activeMonthKeys : $monthKeys) : $monthKeys;
@endphp

<div class="report-toolbar no-print">
  <div>
    <h3>{{ $reportTitle }}</h3>
    <p>Total agreement: <strong>{{ $grandTotal }}</strong>.  </p>
  </div>
  <form class="actions-row" method="get">
    <select name="year" onchange="this.form.submit()">
      @foreach($availableYears as $year)
        <option value="{{ $year }}" @selected((string)$selectedYear === (string)$year)>{{ $year }}</option>
      @endforeach
      <option value="all" @selected($selectedYear === 'all')>All Year Archive</option>
    </select>
    <button class="btn btn-light" type="button" onclick="window.print()">Print Report</button>
    <a class="btn btn-light" href="{{ route('admin.matters.index',['type'=>'contract_agreement']) }}">Back</a>
  </form>
</div>

<div class="contract-report-print-head print-only">
  <h2>{{ $reportTitle }}</h2>
  <p>Generated on {{ now('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }} · Total Contract Agreements: {{ $grandTotal }}</p>
</div>

<div class="report-visual-grid">
  <div class="report-card report-card-main">
    <div class="report-card-head">
      <div>
        <h3>Contract Turnaround Time Performance</h3>
        <p> </p>
      </div>
      <div class="report-total-pill">{{ $grandTotal }} Agreements</div>
    </div>
    <div class="chart-scroll"><canvas id="turnaroundChart" height="360"></canvas></div>
    <div class="legend-row" id="turnaroundLegend"></div>
  </div>

  <div class="report-card report-card-monthly">
    <div class="report-card-head report-card-head-keep">
      <div>
        <h3>Monthly Departmental Distribution</h3>
        <p> </p>
      </div>
    </div>
    <div class="month-distribution-grid">
      @forelse($displayMonthKeys as $monthKey)
        @php
          $rows = $departmentBuckets[$monthKey] ?? [];
          arsort($rows);
          $total = $monthTotals[$monthKey] ?? 0;
        @endphp
        <div class="month-report-card">
          <div class="month-title">{{ $monthLabels[$monthKey] ?? $monthKey }}</div>
          <div class="mini-chart-wrap"><canvas class="deptDonut" data-month="{{ $monthKey }}" width="120" height="120"></canvas></div>
          <div class="dept-mini-list">
            @forelse($rows as $dept => $count)
              @php $deptIndex = array_search($dept, $departmentNames, true); $deptColorIndex = $deptIndex === false ? $loop->index : $deptIndex; @endphp
              <div>
                <span><i class="dept-color-dot dept-color-{{ $deptColorIndex % 10 }}"></i>{{ $dept }}</span>
                <strong>{{ $count }} / {{ $total }} <em>{{ $total ? round(($count / $total) * 100) : 0 }}%</em></strong>
              </div>
            @empty
              <div><span><i class="dept-color-dot dept-color-empty"></i>No data</span><strong>0</strong></div>
            @endforelse
          </div>
          <div class="month-total">Total {{ $monthLabels[$monthKey] ?? $monthKey }}: <strong>{{ $total }}</strong></div>
        </div>
      @empty
        <div class="empty-card">No Contract Agreement data.</div>
      @endforelse
    </div>
  </div>
</div>

<div class="report-table-grid">
  <div class="panel report-panel">
    <div class="panel-header"><div><h3>Turnaround Time Table</h3><p></p></div></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Month</th>
            @foreach($bucketLabels as $label)<th>{{ $label }}</th>@endforeach
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          @forelse($displayMonthKeys as $monthKey)
            <tr>
              <td>{{ $monthLabels[$monthKey] ?? $monthKey }}</td>
              @foreach(array_keys($bucketLabels) as $bucketKey)
                <td>{{ $turnaroundBuckets[$monthKey][$bucketKey] ?? 0 }}</td>
              @endforeach
              <td><strong>{{ $monthTotals[$monthKey] ?? 0 }}</strong></td>
            </tr>
          @empty
            <tr><td colspan="5">No data.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel report-panel">
    <div class="panel-header"><div><h3>Department / Company Table</h3><p> </p></div></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Month</th><th>Department / Company</th><th>Total Agreement</th></tr></thead>
        <tbody>
          @forelse($displayMonthKeys as $monthKey)
            @php
              $rows = $departmentBuckets[$monthKey] ?? [];
              arsort($rows);
              $rowCount = max(1, count($rows));
            @endphp
            @forelse($rows as $dept => $count)
              <tr>
                @if($loop->first)
                  <td rowspan="{{ $rowCount }}" class="merged-month-cell">{{ $monthLabels[$monthKey] ?? $monthKey }}</td>
                @endif
                <td>{{ $dept }}</td>
                <td><strong>{{ $count }}</strong></td>
              </tr>
            @empty
              <tr><td class="merged-month-cell">{{ $monthLabels[$monthKey] ?? $monthKey }}</td><td>No data</td><td>0</td></tr>
            @endforelse
          @empty
            <tr><td colspan="3">No data.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel report-panel archive-year-summary-panel no-print">
  <div class="panel-header"><div><h3>Archive Year Summary</h3><p> </p></div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Year</th><th>Total Agreement</th><th>Open Report</th></tr></thead>
      <tbody>
        @forelse($archiveYears as $archive)
          <tr>
            <td>{{ $archive['year'] }}</td>
            <td><strong>{{ $archive['total'] }}</strong></td>
            <td class="no-print"><a class="btn btn-light small" href="{{ route('admin.matters.contract.report',['year'=>$archive['year']]) }}">View</a></td>
          </tr>
        @empty
          <tr><td colspan="3">No archive data.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script>
const reportData = {
  months: @json($displayMonthKeys),
  monthLabels: @json($monthLabels),
  bucketLabels: @json($bucketLabels),
  turnaround: @json($turnaroundBuckets),
  departments: @json($departmentBuckets),
  totals: @json($monthTotals),
  departmentNames: @json($departmentNames),
};
const reportPalette = ['#0f766e','#c79329','#24425f','#9f6a7a','#557a3d','#6d5a99','#8a4f22','#607080','#b08968','#4d908e'];

function setupCanvas(canvas, logicalHeight){
  const ratio = window.devicePixelRatio || 1;
  const width = Math.max(760, canvas.parentElement.clientWidth || 760);
  canvas.style.width = '100%';
  canvas.style.height = logicalHeight + 'px';
  canvas.width = width * ratio;
  canvas.height = logicalHeight * ratio;
  const ctx = canvas.getContext('2d');
  ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
  return {ctx, width, height: logicalHeight};
}

function drawTurnaroundChart(){
  const canvas = document.getElementById('turnaroundChart');
  if(!canvas) return;
  const {ctx, width, height} = setupCanvas(canvas, 360);
  const pad = {left:58, right:22, top:36, bottom:72};
  const bucketKeys = Object.keys(reportData.bucketLabels);
  const values = reportData.months.flatMap(month => bucketKeys.map(key => Number(reportData.turnaround[month]?.[key] || 0)));
  const rawMaxValue = Math.max(1, ...values);
  const stepValue = Math.max(1, Math.ceil(rawMaxValue / 5));
  const maxValue = stepValue * 5;
  const chartW = width - pad.left - pad.right;
  const chartH = height - pad.top - pad.bottom;
  const monthCount = Math.max(1, reportData.months.length);
  const groupW = chartW / monthCount;
  const barGap = Math.max(2, Math.min(7, groupW * 0.06));
  const barW = Math.max(7, Math.min(22, (groupW - (barGap * 4)) / 3));
  const totalBarW = (barW * bucketKeys.length) + (barGap * (bucketKeys.length - 1));
  const startOffset = 0;

  ctx.clearRect(0,0,width,height);
  ctx.font = '700 12px Arial, sans-serif';
  ctx.strokeStyle = '#d7e4e7';
  ctx.fillStyle = '#344054';
  ctx.lineWidth = 1;

  for(let i=0; i<=5; i++){
    const y = pad.top + chartH - (chartH * i / 5);
    const val = stepValue * i;
    ctx.beginPath(); ctx.moveTo(pad.left, y); ctx.lineTo(width-pad.right, y); ctx.stroke();
    ctx.fillText(String(val), 22, y + 4);
  }

  ctx.strokeStyle = '#344054';
  ctx.beginPath(); ctx.moveTo(pad.left, pad.top); ctx.lineTo(pad.left, pad.top + chartH); ctx.lineTo(width-pad.right, pad.top + chartH); ctx.stroke();

  reportData.months.forEach((month, i) => {
    const startX = pad.left + startOffset + i * groupW + Math.max(2, (groupW - totalBarW) / 2);
    bucketKeys.forEach((key, j) => {
      const val = Number(reportData.turnaround[month]?.[key] || 0);
      const barH = (val / maxValue) * (chartH - 8);
      const x = startX + j * (barW + barGap);
      const y = pad.top + chartH - barH;
      ctx.fillStyle = reportPalette[j];
      ctx.fillRect(x, y, barW, barH);
      ctx.strokeStyle = reportPalette[j];
      ctx.strokeRect(x, y, barW, barH);
      if(val){
        ctx.fillStyle = '#111827';
        ctx.font = '900 15px Arial, sans-serif';
        ctx.fillText(String(val), x + 3, Math.max(18, y - 7));
      }
    });
    ctx.fillStyle = '#111827';
    ctx.font = '800 12px Arial, sans-serif';
    ctx.save();
    ctx.translate(pad.left + startOffset + i * groupW + groupW / 2 - 22, height - 38);
    ctx.rotate(-0.32);
    ctx.fillText(reportData.monthLabels[month] || month, 0, 0);
    ctx.restore();
  });

  const legend = document.getElementById('turnaroundLegend');
  if(legend){
    legend.innerHTML = bucketKeys.map((key, i) => `<span><i style="background:${reportPalette[i]}"></i>${reportData.bucketLabels[key]}</span>`).join('');
  }
}

function drawDonut(canvas){
  const month = canvas.dataset.month;
  const rows = reportData.departments[month] || {};
  const entries = Object.entries(rows).sort((a,b)=>b[1]-a[1]).slice(0, 8);
  const total = entries.reduce((sum, item) => sum + Number(item[1]), 0);
  const ctx = canvas.getContext('2d');
  const cx = 60, cy = 60, radius = 45;
  ctx.clearRect(0,0,120,120);
  if(!total){
    ctx.strokeStyle = '#d7d1c6'; ctx.lineWidth = 16; ctx.beginPath(); ctx.arc(cx,cy,radius,0,Math.PI*2); ctx.stroke();
    ctx.fillStyle = '#6b7280'; ctx.font = '900 16px Arial'; ctx.textAlign = 'center'; ctx.fillText('0', cx, cy+6); ctx.textAlign = 'left';
    return;
  }
  let start = -Math.PI / 2;
  entries.forEach(([label, value], i) => {
    const slice = (Number(value) / total) * Math.PI * 2;
    const colorIndex = (reportData.departmentNames || []).indexOf(label);
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.fillStyle = reportPalette[(colorIndex < 0 ? i : colorIndex) % reportPalette.length];
    ctx.arc(cx, cy, radius, start, start + slice);
    ctx.closePath();
    ctx.fill();
    start += slice;
  });
  ctx.globalCompositeOperation = 'destination-out';
  ctx.beginPath(); ctx.arc(cx,cy,24,0,Math.PI*2); ctx.fill();
  ctx.globalCompositeOperation = 'source-over';
  ctx.fillStyle = '#111827'; ctx.font = '900 18px Arial'; ctx.textAlign = 'center'; ctx.fillText(String(total), cx, cy+7); ctx.textAlign = 'left';
}

function drawAllCharts(){
  drawTurnaroundChart();
  document.querySelectorAll('.deptDonut').forEach(drawDonut);
}
window.addEventListener('load', drawAllCharts);
window.addEventListener('resize', drawAllCharts);
window.addEventListener('beforeprint', drawAllCharts);
</script>
@endsection
