@extends('layouts.authenticated')
@section('title','Announcements')
@section('page_title','Announcements')
@section('page_subtitle','Create and manage homepage announcements with urgency level.')
@section('content')
<div class="grid-2">
  <div class="panel">
    <div class="panel-header">
      <div>
        <h3>Add Announcement</h3>
        <p>Create announcement for homepage display.</p>
      </div>
    </div>
    <form method="post" action="{{ route('admin.settings.announcements.store') }}" class="settings-form announcement-form">
      @csrf
      <div class="form-group full">
        <label>Title</label>
        <input type="text" name="title" value="{{ old('title') }}" placeholder="Example: LEGAL2U – Request Type Selection" required>
      </div>
      <div class="form-group full">
        <label>Message</label>
        <textarea name="message" rows="5" placeholder="Announcement details..." required>{{ old('message') }}</textarea>
      </div>
      <div class="form-group">
        <label>Urgency Level</label>
        <select name="urgency_level" required>
          <option value="low" @selected(old('urgency_level')==='low')>Low</option>
          <option value="medium" @selected(old('urgency_level','medium')==='medium')>Medium</option>
          <option value="high" @selected(old('urgency_level')==='high')>High</option>
        </select>
      </div>
      <div class="form-group">
        <label>Start Date</label>
        <input type="date" name="start_date" value="{{ old('start_date') }}">
      </div>
      <div class="form-group">
        <label>End Date</label>
        <input type="date" name="end_date" value="{{ old('end_date') }}">
      </div>
      <div class="announcement-active-row full">
        <label class="check-line">
          <input type="checkbox" name="is_active" value="1" checked>
          <span>Active</span>
        </label>
      </div>
      <div class="form-actions full">
        <button class="btn btn-primary">Save Announcement</button>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div>
        <h3>Display Rule</h3>
        <p>Homepage shows active announcements only.</p>
      </div>
    </div>
    <div class="announcement-rule-list">
      <div class="announcement-rule-item">
        <span class="rule-dot high"></span>
        <div>
          <strong>Urgency Level</strong>
          <p>Choose Low, Medium or High. The badge color will follow the urgency level.</p>
        </div>
      </div>
      <div class="announcement-rule-item">
        <span class="rule-dot homepage"></span>
        <div>
          <strong>Homepage Display</strong>
          <p>All announcements created here are fixed to display on the public homepage only.</p>
        </div>
      </div>
      <div class="announcement-rule-item">
        <span class="rule-dot date"></span>
        <div>
          <strong>Date Range</strong>
          <p>Start date and end date are optional. Leave blank to keep the announcement visible while active.</p>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="panel mt">
  <div class="panel-header">
    <div>
      <h3>Announcement List</h3>
      <p>Existing announcement records.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Title</th>
          <th>Urgency</th>
          <th>Scope</th>
          <th>Status</th>
          <th>Date Range</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($announcements as $announcement)
          <tr>
            <td>
              <strong>{{ $announcement->title }}</strong>
              <div class="mini muted">{{ \Illuminate\Support\Str::limit($announcement->message, 110) }}</div>
            </td>
            <td><span class="priority-badge inline {{ $announcement->urgency_level }}">{{ $announcement->urgencyLabel() }}</span></td>
            <td>Homepage</td>
            <td>{{ $announcement->is_active ? 'Active' : 'Inactive' }}</td>
            <td>
              {{ $announcement->start_date?->format('d/m/Y') ?? '-' }}
              to
              {{ $announcement->end_date?->format('d/m/Y') ?? '-' }}
            </td>
            <td>
              <details class="settings-details">
                <summary class="btn btn-light">Edit</summary>
                <form method="post" action="{{ route('admin.settings.announcements.update', $announcement) }}" class="mini-edit-form">
                  @csrf
                  @method('PUT')
                  <label>Title</label>
                  <input type="text" name="title" value="{{ $announcement->title }}" required>
                  <label>Message</label>
                  <textarea name="message" rows="4" required>{{ $announcement->message }}</textarea>
                  <label>Urgency Level</label>
                  <select name="urgency_level" required>
                    <option value="low" @selected($announcement->urgency_level==='low')>Low</option>
                    <option value="medium" @selected($announcement->urgency_level==='medium')>Medium</option>
                    <option value="high" @selected($announcement->urgency_level==='high')>High</option>
                  </select>
                  <label>Start Date</label>
                  <input type="date" name="start_date" value="{{ $announcement->start_date?->format('Y-m-d') }}">
                  <label>End Date</label>
                  <input type="date" name="end_date" value="{{ $announcement->end_date?->format('Y-m-d') }}">
                  <label class="check-line">
                    <input type="checkbox" name="is_active" value="1" @checked($announcement->is_active)>
                    <span>Active</span>
                  </label>
                  <button class="btn btn-primary">Update</button>
                </form>
              </details>
              <form method="post" action="{{ route('admin.settings.announcements.destroy', $announcement) }}" style="display:inline" onsubmit="return confirm('Delete this announcement?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="muted">No announcements yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="panel-body">{{ $announcements->links() }}</div>
</div>
@endsection
