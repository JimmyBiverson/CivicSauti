@extends('layouts.app')

@section('title', 'Dashboard — CivicSauti')

@section('content')
    <section class="welcome-row">
        <div>
            <p class="eyebrow">UGANDA · CITIZEN ACCOUNTABILITY</p>
            <h1>Welcome{{ $user ? ', '.$user->name : ' to CivicSauti' }} <span aria-hidden="true">👋</span></h1>
            <p class="welcome-copy">Report public concerns, follow progress and help your community be heard.</p>
        </div>
        <a class="button button-primary welcome-action" href="#report-form">
            <span aria-hidden="true">＋</span> Submit a report
        </a>
    </section>

    <section class="hero-banner" aria-labelledby="hero-title">
        <div class="hero-content">
            <span class="hero-kicker"><span class="hero-spark" aria-hidden="true">✦</span> YOUR VOICE. YOUR NATION. YOUR FUTURE.</span>
            <h2 id="hero-title">Speak up. Report.<br>Hold power accountable.</h2>
            <p>CivicSauti is an independent platform for public-interest reporting and constructive civic participation.</p>
            <a class="button button-light" href="#report-form">Report a public concern <span aria-hidden="true">→</span></a>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="hero-orbit orbit-one"></div>
            <div class="hero-orbit orbit-two"></div>
            <div class="hero-badge"><span>CS</span><small>UGANDA</small></div>
            <div class="flag-stripe stripe-black"></div>
            <div class="flag-stripe stripe-yellow"></div>
            <div class="flag-stripe stripe-red"></div>
        </div>
    </section>

    <section class="stats-grid" aria-label="CivicSauti report statistics">
        <article class="stat-card stat-green">
            <span class="stat-icon" aria-hidden="true">▤</span>
            <div><strong>{{ number_format($totalReports) }}</strong><span>Total reports</span></div>
            <span class="stat-caption">All submissions</span>
        </article>
        <article class="stat-card stat-blue">
            <span class="stat-icon" aria-hidden="true">◷</span>
            <div><strong>{{ number_format($submittedReports) }}</strong><span>Submitted</span></div>
            <span class="stat-caption">Awaiting review</span>
        </article>
        <article class="stat-card stat-amber">
            <span class="stat-icon" aria-hidden="true">↻</span>
            <div><strong>{{ number_format($inProgressReports) }}</strong><span>In progress</span></div>
            <span class="stat-caption">Status updates</span>
        </article>
        <article class="stat-card stat-teal">
            <span class="stat-icon" aria-hidden="true">✓</span>
            <div><strong>{{ number_format($resolvedReports) }}</strong><span>Resolved</span></div>
            <span class="stat-caption">Marked resolved</span>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel report-panel" id="report-form">
            <div class="panel-heading">
                <div class="panel-title-icon" aria-hidden="true">＋</div>
                <div><h2>Submit a report</h2><p>Tell us what happened. Required fields are marked.</p></div>
                <span class="private-chip"><span aria-hidden="true">◉</span> Private by default</span>
            </div>
            <form action="{{ route('reports.store') }}" method="post" enctype="multipart/form-data" class="report-form">
                @csrf
                <div class="form-field">
                    <label for="category">Issue category <span aria-hidden="true">*</span></label>
                    <select id="category" name="category" required>
                        <option value="">Choose a category</option>
                        @foreach (\App\Models\Report::CATEGORIES as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="title">Report title <span aria-hidden="true">*</span></label>
                    <input id="title" name="title" type="text" maxlength="120" minlength="5" value="{{ old('title') }}" placeholder="Briefly describe the concern" required>
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-row">
                    <div class="form-field">
                        <label for="region">District or region</label>
                        <input id="region" name="region" type="text" maxlength="120" value="{{ old('region') }}" placeholder="e.g. Kampala">
                        @error('region')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="incident_date">Approximate date</label>
                        <input id="incident_date" name="incident_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('incident_date') }}">
                        @error('incident_date')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="form-field">
                    <label for="description">Describe the issue <span aria-hidden="true">*</span></label>
                    <textarea id="description" name="description" rows="5" minlength="30" maxlength="10000" placeholder="Include what happened and where. Avoid sharing unnecessary personal or identifying details." required>{{ old('description') }}</textarea>
                    <div class="field-foot"><span>Keep it factual and avoid publishing anyone's private information.</span><span>30–10,000 characters</span></div>
                    @error('description')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="evidence">Add evidence <span class="optional-label">Optional</span></label>
                    <label class="evidence-dropzone" for="evidence">
                        <span class="evidence-upload-icon" aria-hidden="true">↑</span>
                        <span><strong>Choose photos, videos, audio or PDF files</strong><small>Up to 5 files · 20 MB each · stored privately and kept out of public feeds</small></span>
                        <input id="evidence" name="evidence[]" type="file" accept=".jpg,.jpeg,.png,.pdf,.mp4,.webm,.mp3,.m4a,.wav" multiple>
                    </label>
                    @error('evidence')<p class="field-error">{{ $message }}</p>@enderror
                    @error('evidence.*')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <label class="publication-choice">
                    <input type="checkbox" name="publication_requested" value="1" @checked(old('publication_requested'))>
                    <span class="custom-check" aria-hidden="true"></span>
                    <span><strong>Request public consideration</strong><small>This is only a request. Reports and evidence remain private unless a moderator verifies and approves a separate public version.</small></span>
                </label>
                <div class="form-notice" id="privacy-note">
                    <span class="notice-icon" aria-hidden="true">i</span>
                    <p><strong>Anonymous reporting</strong> does not ask for your name or email. Network and device information may still be visible to your internet provider or device. Your report text is encrypted in the database.</p>
                </div>
                <button class="button button-primary submit-button" type="submit">Submit report <span aria-hidden="true">→</span></button>
                <p class="form-legal">Submitting does not mean an authority has investigated or confirmed the concern. Do not use this service for emergencies.</p>
            </form>
        </article>

        <div class="insights-column">
            <article class="panel accountability-panel" id="accountability">
                <div class="panel-heading compact-heading">
                    <div class="mini-chart-icon" aria-hidden="true">◔</div>
                    <div><h2>Public accountability</h2><p>Live totals from submitted reports</p></div>
                </div>
                <div class="accountability-total">
                    <div class="donut-chart {{ $totalReports === 0 ? 'is-empty' : '' }}" style="--submitted-share: {{ $statusPercentages['submitted'] }}%; --progress-share: {{ $statusPercentages['inProgress'] }}%" role="img" aria-label="{{ $resolvedReports }} of {{ $totalReports }} reports marked resolved">
                        <div><strong>{{ number_format($totalReports) }}</strong><span>reports</span></div>
                    </div>
                    <ul class="status-legend">
                        <li><span class="legend-dot dot-submitted"></span><span>Submitted</span><strong>{{ number_format($submittedReports) }}</strong></li>
                        <li><span class="legend-dot dot-progress"></span><span>In progress</span><strong>{{ number_format($inProgressReports) }}</strong></li>
                        <li><span class="legend-dot dot-resolved"></span><span>Resolved</span><strong>{{ number_format($resolvedReports) }}</strong></li>
                    </ul>
                </div>
                <p class="data-caption">Counts do not include private details, descriptions, evidence or exact locations.</p>
                <a class="text-link" href="#category-breakdown">See report categories <span aria-hidden="true">→</span></a>
            </article>

            <article class="panel categories-panel" id="category-breakdown">
                <div class="panel-heading compact-heading">
                    <div class="category-icon" aria-hidden="true">▥</div>
                    <div><h2>Reports by category</h2><p>Aggregated, privacy-preserving totals</p></div>
                </div>
                <div class="category-list">
                    @foreach ($categories as $category)
                        <div class="category-row">
                            <div class="category-label"><span>{{ $category['name'] }}</span><strong>{{ number_format($category['count']) }}</strong></div>
                            <div class="category-track" aria-hidden="true"><span style="--bar-width: {{ $category['percentage'] }}%"></span></div>
                        </div>
                    @endforeach
                </div>
                @if ($totalReports === 0)
                    <p class="empty-data-note">No reports have been submitted yet.</p>
                @endif
            </article>

            <article class="panel recent-discussions-panel">
                <div class="panel-heading compact-heading">
                    <div class="discussion-panel-icon" aria-hidden="true">☷</div>
                    <div><h2>Community discussions</h2><p>Recent reviewed posts from Uganda</p></div>
                    <a class="discussion-see-all" href="{{ route('discussions.index') }}">See all <span aria-hidden="true">→</span></a>
                </div>
                @forelse ($recentDiscussions as $discussion)
                    <a class="dashboard-discussion" href="{{ route('discussions.index') }}">
                        <span class="dashboard-discussion-avatar" aria-hidden="true">CS</span>
                        <span class="dashboard-discussion-copy">
                            <strong>{{ $discussion->title }}</strong>
                            <span>{{ \Illuminate\Support\Str::limit($discussion->body, 105) }}</span>
                            <small>Community member · {{ $discussion->reviewed_at->diffForHumans() }}</small>
                        </span>
                        <span class="dashboard-discussion-arrow" aria-hidden="true">→</span>
                    </a>
                @empty
                    <p class="dashboard-discussion-empty">No reviewed discussions yet. Start a constructive community conversation.</p>
                @endforelse
            </article>

            <article class="privacy-card">
                <div class="privacy-shield" aria-hidden="true">✓</div>
                <div><strong>Private from the start</strong><p>Your reference and one-time access code are the only way to view your report later.</p><a href="{{ route('reports.track') }}">Track a report <span aria-hidden="true">→</span></a></div>
            </article>
        </div>
    </section>

    <footer class="content-footer">
        <span>CivicSauti is an independent citizen platform, not a government reporting authority.</span>
        <span>Report responsibly · Protect personal information</span>
    </footer>
@endsection
