@extends('layouts.app')
@section('body')
<div class="landing-page legal-home-page legal-public-home">
    <header class="landing-header">
        <a class="landing-logo legal-logo-link" href="{{ route('home') }}">
            <img src="{{ asset('assets/legal-department-logo.png') }}" alt="Legal Department" class="legal-logo-img auth-logo-img">
            <span><strong>Legal2U</strong><small>Legal Department System</small></span>
        </a>
        <div class="landing-clock">
            <span id="liveDate">{{ now()->format('d/m/Y') }}</span>
            <strong id="liveTime">{{ now()->format('H:i:s') }}</strong>
        </div>
        <a class="admin-icon" href="{{ route('admin.login') }}" title="Admin Login">👤</a>
    </header>

    <main class="legal-public-main">
        <section class="legal-public-hero">
            <h1>LEGAL2U</h1>
            <a class="legal-request-button" href="{{ route('client.login') }}">Legal Request</a>
        </section>

        <section class="legal-public-card legal-public-announcement">
            <h3>Announcement</h3>
            <div class="legal-announcement-list">
                @forelse($announcements as $announcement)
                    <div class="legal-announcement-item">
                        <div>
                            <strong>{{ $announcement->title }}</strong>
                            <p>{{ $announcement->message }}</p>
                        </div>
                        <span class="priority-badge {{ $announcement->urgency_level }}">{{ $announcement->urgencyLabel() }}</span>
                    </div>
                @empty
                    <div class="legal-announcement-item">
                        <div>
                            <strong>No announcement at the moment</strong>
                            <p>Please check again later for Legal Department updates.</p>
                        </div>
                        <span class="priority-badge medium">Medium</span>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="legal-public-card legal-public-contact">
            <h3>Contact Us</h3>
            <p>Email: legal@littlecaliphs.edu.my</p>
            <p>Phone: +60 19-383 6500</p>
        </section>
    </main>

    <footer class="landing-footer">
        Copyright © {{ now()->year }} Legal2U. All Rights Reserved.
    </footer>
</div>
<script>
setInterval(() => {
    const d = new Date();
    document.getElementById('liveDate').textContent = d.toLocaleDateString('en-GB');
    document.getElementById('liveTime').textContent = d.toLocaleTimeString('en-GB', {hour12:false});
}, 1000);
</script>
@endsection
