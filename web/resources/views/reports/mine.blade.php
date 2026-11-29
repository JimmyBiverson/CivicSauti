@extends('layouts.app')

@section('title', 'My Reports — CivicSauti')

@section('content')
    <section class="track-page">
        <div class="track-heading">
            <p class="eyebrow">YOUR PRIVATE SUBMISSIONS</p>
            <h1>My Reports</h1>
            <p>Reports you submitted while signed in. Anonymous reports are not connected to your account.</p>
        </div>

        @if ($reports->isEmpty())
            <article class="panel mine-empty">
                <div class="track-help-icon" aria-hidden="true">▤</div>
                <h2>No account-linked reports yet</h2>
                <p>Reports submitted while you are signed in appear here. You can also submit without an account and keep your access code private.</p>
                <a class="button button-primary" href="{{ route('dashboard') }}#report-form">Submit a report <span aria-hidden="true">→</span></a>
                <a class="text-link" href="{{ route('reports.track') }}">Track an anonymous report</a>
            </article>
        @else
            <div class="mine-report-list">
                @foreach ($reports as $report)
                    <article class="panel mine-report-card">
                        <div class="mine-report-icon" aria-hidden="true">▤</div>
                        <div class="mine-report-copy">
                            <div class="mine-report-meta">
                                <span>{{ $report->reference }}</span>
                                <span class="status-pill status-{{ $report->status }}">{{ str($report->status)->replace('_', ' ')->title() }}</span>
                            </div>
                            <h2>{{ $report->title }}</h2>
                            <p>{{ $report->category }} · Submitted {{ $report->created_at->format('d M Y') }}</p>
                            @if ($report->statusHistory->isNotEmpty())
                                <ol class="mine-status-history" aria-label="Report status history">
                                    @foreach ($report->statusHistory as $entry)
                                        <li>{{ str($entry->status)->replace('_', ' ')->title() }} · {{ $entry->created_at->format('d M Y') }}</li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $reports->links() }}</div>
        @endif
    </section>
@endsection
