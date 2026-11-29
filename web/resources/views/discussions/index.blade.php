@extends('layouts.app')

@section('title', 'Community Discussions — CivicSauti')

@section('content')
    <section class="track-page discussion-page">
        <div class="track-heading">
            <p class="eyebrow">COUNTRY COMMUNITIES · CIVIC CONVERSATION</p>
            <h1>Community discussions</h1>
            <p>Discuss public issues constructively. Posts are reviewed before they appear publicly; never share private details or present unverified accusations as fact.</p>
        </div>

        @if (session('status'))
            <p class="discussion-flash" role="status">{{ session('status') }}</p>
        @endif

        <div class="discussion-layout">
            <section class="discussion-feed" aria-label="Published community discussions">
                <form action="{{ route('discussions.index') }}" method="get" class="discussion-country-filter">
                    <label for="country_code">Community</label>
                    <select id="country_code" name="country_code" onchange="this.form.submit()">
                        @foreach ($countries as $code => $name)
                            <option value="{{ $code }}" @selected($countryCode === $code)>{{ $name }} community</option>
                        @endforeach
                    </select>
                </form>

                @forelse ($discussions as $discussion)
                    <article class="panel discussion-card">
                        <div class="discussion-card-meta">
                            <span class="discussion-avatar" aria-hidden="true">CS</span>
                            <div>
                                <strong>Community member</strong>
                                <span>{{ $countries[$discussion->country_code] ?? $discussion->country_code }} · {{ $discussion->created_at->diffForHumans() }}</span>
                            </div>
                            <span class="discussion-badge">Reviewed</span>
                        </div>
                        <h2>{{ $discussion->title }}</h2>
                        <p>{{ $discussion->body }}</p>
                        <div class="discussion-card-footer">
                            <span>Public-interest conversation</span>
                            <span>Be respectful and protect personal information</span>
                        </div>
                    </article>
                @empty
                    <article class="panel mine-empty discussion-empty">
                        <div class="track-help-icon" aria-hidden="true">☷</div>
                        <h2>No published discussions yet</h2>
                        <p>Be the first to start a constructive conversation. Submissions appear here after moderator review.</p>
                    </article>
                @endforelse

                @if ($discussions->hasPages())
                    <div class="pagination-wrap">{{ $discussions->links() }}</div>
                @endif
            </section>

            <aside class="panel discussion-compose">
                <div class="panel-heading compact-heading">
                    <div class="panel-title-icon" aria-hidden="true">＋</div>
                    <div><h2>Start a discussion</h2><p>Share a question or constructive idea</p></div>
                </div>
                @auth
                    <form action="{{ route('discussions.store') }}" method="post" class="report-form">
                        @csrf
                        <input type="hidden" name="country_code" value="{{ $countryCode }}">
                        <div class="form-field">
                            <label for="discussion-title">Discussion title</label>
                            <input id="discussion-title" name="title" type="text" minlength="8" maxlength="120" value="{{ old('title') }}" required>
                            @error('title')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="discussion-body">What would you like to discuss?</label>
                            <textarea id="discussion-body" name="body" rows="7" minlength="30" maxlength="3000" required>{{ old('body') }}</textarea>
                            @error('body')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        @error('country_code')<p class="field-error">{{ $message }}</p>@enderror
                        <div class="discussion-guidance">
                            Posts are checked by a moderator before publication. Do not include names, contact details, private evidence or claims about identifiable people.
                        </div>
                        <button class="button button-primary submit-button" type="submit">Submit for review <span aria-hidden="true">→</span></button>
                    </form>
                @else
                    <div class="discussion-signin">
                        <p>Sign in to submit a discussion. You can still read published community posts.</p>
                        <a class="button button-primary" href="{{ route('login') }}">Sign in to participate</a>
                    </div>
                @endauth
            </aside>
        </div>
    </section>
@endsection
