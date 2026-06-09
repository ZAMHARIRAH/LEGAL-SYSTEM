@extends('layouts.authenticated')
@section('page_title','Public Holidays')
@section('page_subtitle','Admin-managed holiday dates used to exclude days from Contract Agreement SLA calculation.')

@section('content')
<div class="settings-grid">
  <section class="settings-card">
    <div class="section-head">
      <div>
        <h3>Add Public Holiday</h3>
        <p>Use this when Malaysia public holiday changes, or when an ad-hoc holiday is announced.</p>
      </div>
    </div>

    <div class="settings-body">
    <form method="post" action="{{ route('admin.settings.public-holidays.store') }}" class="settings-form">
      @csrf
      <label>Holiday Date
        <input type="date" name="holiday_date" value="{{ old('holiday_date') }}" required>
      </label>
      <label>Holiday Name
        <input type="text" name="name" value="{{ old('name') }}" placeholder="Example: Special Public Holiday" required>
      </label>
      <label class="full">Remark
        <textarea name="remark" rows="4" placeholder="Example: Announced by government / replacement holiday / state-specific note">{{ old('remark') }}</textarea>
      </label>
      <div class="full settings-actions">
        <button class="btn btn-primary" type="submit">Save Public Holiday</button>
      </div>
    </form>
    </div>
  </section>

  <section class="settings-card info-card">
    <div class="section-head">
      <div>
        <h3>SLA Rule</h3>
        <p>Contract Agreement SLA counts 14 working days only.</p>
      </div>
    </div>
    <div class="settings-body">
    <div class="rule-list">
      <div><strong>Skipped automatically:</strong><span>Saturday and Sunday</span></div>
      <div><strong>Skipped by admin setting:</strong><span>Any date saved in this Public Holidays list</span></div>
      <div><strong>Effect:</strong><span>SLA calculation excludes these dates when counting working days.</span></div>
    </div>
    </div>
  </section>
</div>

<section class="settings-list-card mt">
  <div class="section-head split-head">
    <div>
      <h3>Public Holiday List</h3>
      <p>Filter by year and update dates without touching code.</p>
    </div>
    <form method="get" action="{{ route('admin.settings.public-holidays.index') }}" class="inline-filter">
      <label>Year</label>
      <select name="year" onchange="this.form.submit()">
        @foreach($years as $optionYear)
          <option value="{{ $optionYear }}" @selected((int)$optionYear === (int)$year)>{{ $optionYear }}</option>
        @endforeach
        @for($extraYear = now()->year + 1; $extraYear <= now()->year + 5; $extraYear++)
          @if(!$years->contains($extraYear))
            <option value="{{ $extraYear }}" @selected((int)$extraYear === (int)$year)>{{ $extraYear }}</option>
          @endif
        @endfor
      </select>
    </form>
  </div>

  <div class="table-wrap no-scroll-table">
    <table class="data-table settings-table">
      <thead>
        <tr>
          <th style="width:150px">Date</th>
          <th style="width:220px">Holiday</th>
          <th>Remark</th>
          <th style="width:260px">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($holidays as $holiday)
          <tr>
            <td>{{ $holiday->holiday_date?->format('d/m/Y') }}</td>
            <td>{{ $holiday->name }}</td>
            <td>{{ $holiday->remark ?: '—' }}</td>
            <td>
              <details class="inline-edit">
                <summary class="btn btn-light small">Edit</summary>
                <form method="post" action="{{ route('admin.settings.public-holidays.update', $holiday) }}" class="mini-edit-form">
                  @csrf
                  @method('PUT')
                  <input type="date" name="holiday_date" value="{{ $holiday->holiday_date?->format('Y-m-d') }}" required>
                  <input type="text" name="name" value="{{ $holiday->name }}" required>
                  <textarea name="remark" rows="2">{{ $holiday->remark }}</textarea>
                  <button class="btn btn-primary small" type="submit">Update</button>
                </form>
              </details>
              <form method="post" action="{{ route('admin.settings.public-holidays.destroy', $holiday) }}" class="inline-delete" onsubmit="return confirm('Delete this public holiday? SLA will no longer skip this date.');">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger small" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="empty-cell">No public holiday saved for {{ $year }}.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="pagination-row">{{ $holidays->links() }}</div>
</section>
@endsection
