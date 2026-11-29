@extends('layouts.app')

@section('title', 'Discussion review — CivicSauti')

@section('content')
    <section class="track-page">
        <div class="track-heading">
            <p class="eyebrow">RESTRICTED MODERATION WORKSPACE</p>
            <h1>Discussion review</h1>
            <p>Review community submissions before they are visible publicly. Publication and rejection decisions are recorded with reviewer and timestamp.</p>
        </div>

        @if (session('status'))
            <p class="discussion-flash" role="status">{{ session('status') }}</p>
        @endif

        @forelse ($discussions as $discussion)
            <article class="panel moderation-discussion-card">
                <div class="discussion-card-meta">
                    <span class="discussion-avatar" aria-hidden="true">CS</span>
                    <div>
                        <strong>{{ $discussion->author->name }}</strong>
                        <span>{{ $discussion->country_code }} · Submitted {{ $discussion->created_at->format('d M Y, H:i') }} UTC</span>
                    </div>
                    <span class="status-pill status-submitted">Pending review</span>
                </div>
                <h2>{{ $discussion->title }}</h2>
                <p>{{ $discussion->body }}</p>
                <form action="{{ route('moderation.discussions.status', $discussion) }}" method="post" class="discussion-review-actions">
                    @csrf
                    @method('PATCH')
                    <button class="button button-primary" type="submit" name="status" value="published">Approve and publish</button>
                    <button class="button button-outline" type="submit" name="status" value="rejected">Reject</button>
                </form>
            </article>
        @empty
            <article class="panel mine-empty">
                <div class="track-help-icon" aria-hidden="true">✓</div>
                <h2>No discussions awaiting review</h2>
                <p>New community submissions will appear here.</p>
            </article>
        @endforelse

        @if ($discussions->hasPages())
            <div class="pagination-wrap">{{ $discussions->links() }}</div>
        @endif
    </section>
@endsection
