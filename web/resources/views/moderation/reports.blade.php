@extends('layouts.app')

@section('title', 'Report review — CivicSauti')

@section('content')
    <section class="track-page">
        <div class="track-heading">
            <p class="eyebrow">RESTRICTED MODERATION WORKSPACE</p>
            <h1>Report review</h1>
            <p>Review submitted reports, record a status change, and keep internal notes encrypted. Review activity is audited.</p>
        </div>

        @if (session('status'))
            <p class="moderation-flash" role="status">{{ session('status') }}</p>
        @endif

        @if ($reports->isEmpty())
            <article class="panel mine-empty">
                <div class="track-help-icon" aria-hidden="true">✓</div>
                <h2>No reports to review</h2>
                <p>New submissions will appear here when received.</p>
            </article>
        @else
            <div class="moderation-report-list">
                @foreach ($reports as $report)
                    <article class="panel moderation-report-card">
                        <div class="moderation-report-heading">
                            <div>
                                <span class="result-reference">{{ $report->reference }} · {{ $report->category }}</span>
                                <h2>{{ $report->title }}</h2>
                            </div>
                            <span class="status-pill status-{{ $report->status }}">{{ str($report->status)->replace('_', ' ')->title() }}</span>
                        </div>
                        <p class="moderation-report-description">{{ $report->description }}</p>
                        <div class="moderation-report-meta">
                            <span>Submitted {{ $report->created_at->format('d M Y, H:i') }} UTC</span>
                            @if ($report->user)
                                <span>Account-linked submission from {{ $report->user->name }}</span>
                            @else
                                <span>Anonymous submission</span>
                            @endif
                            @if ($report->region)
                                <span>{{ $report->region }}, {{ $report->country_code }}</span>
                            @endif
                            <span>{{ $report->evidence_count }} evidence file(s) in quarantine</span>
                            @if ($report->publication_requested)
                                <span>Redacted publication requested</span>
                            @endif
                        </div>

                        <details class="moderation-history">
                            <summary>View audit history ({{ $report->statusHistory->count() }})</summary>
                            <ol>
                                @foreach ($report->statusHistory as $entry)
                                    <li>
                                        <strong>{{ str($entry->status)->replace('_', ' ')->title() }}</strong>
                                        <time datetime="{{ $entry->created_at->toISOString() }}">{{ $entry->created_at->format('d M Y, H:i') }} UTC</time>
                                        <span>{{ $entry->actor?->name ?? ($entry->actor_user_id ? 'Account #'.$entry->actor_user_id : 'System') }}</span>
                                        @if ($entry->note)
                                            <p>{{ $entry->note }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </details>

                        @if ($transitions[$report->status] ?? [])
                            <form action="{{ route('moderation.reports.status', $report) }}" method="post" class="moderation-form">
                                @csrf
                                @method('PATCH')
                                <div class="form-field">
                                    <label for="status-{{ $report->id }}">Update status</label>
                                    <select id="status-{{ $report->id }}" name="status" required>
                                        <option value="">Choose a valid next status</option>
                                        @foreach ($transitions[$report->status] as $status)
                                            <option value="{{ $status }}" @selected(old('status') === $status)>
                                                {{ str($status)->replace('_', ' ')->title() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <span class="lookup-error" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="form-field">
                                    <label for="note-{{ $report->id }}">Internal note <span class="optional-label">Optional; encrypted at rest</span></label>
                                    <textarea id="note-{{ $report->id }}" name="note" rows="3" maxlength="2000">{{ old('note') }}</textarea>
                                    @error('note')
                                        <span class="lookup-error" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>
                                <button class="button button-primary" type="submit">Save status update</button>
                            </form>
                        @else
                            <p class="moderation-closed">This report is closed. No further status changes are available.</p>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $reports->links() }}</div>
        @endif
    </section>
@endsection
