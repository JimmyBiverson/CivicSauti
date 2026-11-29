@extends('layouts.app')

@section('title', 'Report submitted — CivicSauti')

@section('content')
    <section class="receipt-wrap">
        <div class="receipt-icon" aria-hidden="true">✓</div>
        <p class="eyebrow">REPORT RECEIVED</p>
        <h1>Your report has been submitted</h1>
        <p class="receipt-intro">It is private and marked <strong>Submitted</strong>. This confirms receipt only; it does not mean the concern has been verified or investigated.</p>
        @if ($report->evidence()->exists())
            <p class="evidence-receipt">{{ $report->evidence()->count() }} evidence file(s) are in restricted private storage and are not available in public feeds.</p>
        @endif
        <div class="credential-card">
            <div class="credential-row">
                <div><span class="credential-label">Report reference</span><code>{{ $report->reference }}</code></div>
                <button class="copy-button" type="button" data-copy="{{ $report->reference }}">Copy reference</button>
            </div>
            <div class="credential-row">
                <div><span class="credential-label">One-time access code</span><code class="secret-code">{{ $trackingCode }}</code></div>
                <button class="copy-button" type="button" data-copy="{{ $trackingCode }}">Copy code</button>
            </div>
            <p class="copy-feedback" role="status" aria-live="polite"></p>
        </div>
        <div class="receipt-warning"><span aria-hidden="true">!</span><p><strong>Save both now.</strong> The access code is not stored in readable form and cannot be recovered. Anyone with both values can view this report.</p></div>
        <div class="receipt-actions">
            <a class="button button-primary" href="{{ route('reports.track') }}">Track report <span aria-hidden="true">→</span></a>
            <a class="button button-outline" href="{{ route('dashboard') }}">Return to dashboard</a>
        </div>
    </section>
@endsection
