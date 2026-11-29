@extends('layouts.app')

@section('title', 'Track a report — CivicSauti')

@section('content')
    <section class="track-page">
        <div class="track-heading">
            <p class="eyebrow">PRIVATE REPORT TRACKING</p>
            <h1>Follow your report</h1>
            <p>Enter the reference and one-time access code you received after submitting. We never list anonymous reports publicly.</p>
        </div>

        <div class="track-layout">
            <article class="panel track-form-panel">
                <div class="panel-heading">
                    <div class="panel-title-icon" aria-hidden="true">▤</div>
                    <div><h2>Track a report</h2><p>Your details are checked privately.</p></div>
                </div>
                <form action="{{ route('reports.lookup') }}" method="post" class="report-form">
                    @csrf
                    <div class="form-field">
                        <label for="reference">Report reference</label>
                        <input id="reference" name="reference" type="text" maxlength="32" value="{{ $reference }}" autocomplete="off" placeholder="e.g. CS-2026-AB12CD34" required>
                    </div>
                    <div class="form-field">
                        <label for="tracking_code">One-time access code</label>
                        <input id="tracking_code" name="tracking_code" type="password" minlength="32" maxlength="64" autocomplete="off" placeholder="Enter your private access code" required>
                    </div>
                    @if (isset($lookupError))
                        <p class="lookup-error" role="alert">{{ $lookupError }}</p>
                    @endif
                    <button class="button button-primary submit-button" type="submit">View report status <span aria-hidden="true">→</span></button>
                    <p class="form-legal">Do not enter your access code on a shared device. CivicSauti staff will never ask you to share it.</p>
                </form>
            </article>

            @if ($report)
                <article class="panel report-result">
                    <div class="result-topline"><span class="eyebrow">PRIVATE REPORT</span><span class="status-pill status-{{ $report->status }}">{{ str($report->status)->replace('_', ' ')->title() }}</span></div>
                    <p class="result-reference">{{ $report->reference }} <span>·</span> {{ $report->category }}</p>
                    <h2>{{ $report->title }}</h2>
                    <p class="result-description">{{ $report->description }}</p>
                    <dl class="result-meta">
                        <div><dt>Submitted</dt><dd>{{ $report->created_at->format('d M Y, H:i') }} UTC</dd></div>
                        @if ($report->evidence()->exists())
                            <div><dt>Evidence</dt><dd>{{ $report->evidence()->count() }} private file(s)</dd></div>
                        @endif
                        @if ($report->region)<div><dt>Region</dt><dd>{{ $report->region }}, Uganda</dd></div>@endif
                        @if ($report->incident_date)<div><dt>Incident date</dt><dd>{{ $report->incident_date->format('d M Y') }}</dd></div>@endif
                    </dl>
                    @if ($report->statusHistory->isNotEmpty())
                        <section class="status-history" aria-labelledby="status-history-heading">
                            <h3 id="status-history-heading">Progress history</h3>
                            <ol>
                                @foreach ($report->statusHistory as $entry)
                                    <li>
                                        <span class="status-history-dot" aria-hidden="true"></span>
                                        <div>
                                            <strong>{{ str($entry->status)->replace('_', ' ')->title() }}</strong>
                                            <time datetime="{{ $entry->created_at->toISOString() }}">{{ $entry->created_at->format('d M Y, H:i') }} UTC</time>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @endif
                    <p class="result-note">Status reflects the platform's current record only. It does not confirm investigation by a public authority.</p>
                </article>
            @else
                <aside class="track-help panel">
                    <span class="track-help-icon" aria-hidden="true">?</span>
                    <h2>Keep your details safe</h2>
                    <p>The reference identifies the report. The access code proves you are allowed to view it. Both are required.</p>
                    <ul>
                        <li>Store them separately in a secure place.</li>
                        <li>Do not send them through public chat or social media.</li>
                        <li>If you lose the access code, the report cannot be retrieved.</li>
                    </ul>
                    <a href="{{ route('dashboard') }}#report-form">Submit a new report <span aria-hidden="true">→</span></a>
                </aside>
            @endif
        </div>
    </section>
@endsection
