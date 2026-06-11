@extends('layouts.auth')
@section('title','Client Register')
@section('auth_content')
<div class="auth-page">
  <div class="auth-card register-card">
    <a class="landing-logo center legal-logo-link auth-card-logo" href="{{ route('home') }}"><img src="{{ asset('assets/legal-department-logo.png') }}" alt="Legal Department" class="legal-logo-img auth-card-logo-img"><span><strong>Legal2U</strong><small>Client Registration</small></span></a>
    <h1>Register Client Account</h1>
    <p> </p>
    @if($errors->any())<div class="alert alert-error">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
    <form method="post" action="{{ route('register.submit') }}">
      @csrf
      <div class="form-grid">
        <div class="form-group"><label>Name</label><input name="name" value="{{ old('name') }}" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
        <div class="form-group"><label>Department</label><input name="department" value="{{ old('department') }}"></div>
        <div class="form-group"><label>Phone</label><input name="phone" value="{{ old('phone') }}"></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
        <div class="form-group"><label>Confirm Password</label><input type="password" name="password_confirmation" required></div>
      </div>
      <button class="btn btn-primary wide mt">Register</button>
    </form>
    <div class="auth-switch"><a href="{{ route('client.login') }}">Back to Client Login</a></div>
  </div>
</div>
@endsection
