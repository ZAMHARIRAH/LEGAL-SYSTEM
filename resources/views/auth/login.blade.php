@extends('layouts.auth')
@section('title', ucfirst($portal ?? 'client').' Login')
@section('auth_content')
<div class="auth-page">
  <div class="auth-card">
    <a class="landing-logo center" href="{{ route('home') }}"><span class="brand-mark">§</span><span><strong>Legal2U</strong><small>{{ ucfirst($portal ?? 'client') }} Portal</small></span></a>
    <h1>{{ ($portal ?? 'client') === 'admin' ? 'Admin Login' : 'Client Login' }}</h1>
    <p>{{ ($portal ?? 'client') === 'admin' ? 'Legal department workspace.' : 'Requester workspace for legal request submission.' }}</p>
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-error">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
    <form method="post" action="{{ route('login.submit') }}">
      @csrf
      <input type="hidden" name="portal" value="{{ $portal ?? 'client' }}">
      <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? request('redirect')) }}">
      <div class="form-group"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus></div>
      <div class="form-group mt"><label>Password</label><input type="password" name="password" required></div>
      <button class="btn btn-primary wide mt">Login</button>
    </form>
    <div class="auth-switch">
      @if(($portal ?? 'client') === 'admin')
        <a href="{{ route('client.login') }}">Go to Client Login</a>
      @else
        <a href="{{ route('register') }}">Register Client Account</a>
        <span>·</span>
        <a href="{{ route('admin.login') }}">Admin Login</a>
      @endif
    </div>
  </div>
</div>
@endsection
