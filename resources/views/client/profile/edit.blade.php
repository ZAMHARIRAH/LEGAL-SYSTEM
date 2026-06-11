@extends('layouts.authenticated')
@section('title','Client Profile')
@section('page_title','Client Profile')
@section('page_subtitle','View and update your client account details.')
@section('content')
<div class="panel">
  <div class="panel-header">
    <div><h3>Profile Details</h3><p>Update account information used in Legal2U.</p></div>
  </div>
  <div class="panel-body">
    <form method="post" action="{{ route('client.profile.update') }}">
      @csrf
      @method('PUT')
      <div class="form-grid">
        <div class="form-group"><label>Name</label><input name="name" value="{{ old('name', $user->name) }}" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        <div class="form-group"><label>Department</label><input name="department" value="{{ old('department', $user->department) }}" placeholder="Optional"></div>
        <div class="form-group"><label>Phone</label><input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Optional"></div>
      </div>

      <hr class="soft-divider">

      <h3>Password</h3>
      <p class="muted mt-sm">Fill this section only when changing password.</p>
      <div class="form-grid mt">
        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" autocomplete="current-password"></div>
        <div class="form-group"><label>New Password</label><input type="password" name="password" autocomplete="new-password"></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
      </div>

      <div class="actions-row mt"><button class="btn btn-primary">Save Profile</button><a class="btn btn-light" href="{{ route('client.dashboard') }}">Back</a></div>
    </form>
  </div>
</div>
@endsection
