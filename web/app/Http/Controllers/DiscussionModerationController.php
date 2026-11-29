<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateDiscussionStatusRequest;
use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DiscussionModerationController extends Controller
{
    public function index(): View
    {
        return view('moderation.discussions', [
            'activeNav' => 'discussion-moderation',
            'discussions' => Discussion::query()
                ->with('author:id,name')
                ->where('status', 'pending_review')
                ->oldest()
                ->paginate(20),
        ]);
    }

    public function update(
        UpdateDiscussionStatusRequest $request,
        Discussion $discussion,
    ): RedirectResponse {
        abort_unless($discussion->status === 'pending_review', 409);

        $discussion->forceFill([
            'status' => $request->validated('status'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return back()->with('status', 'The discussion review decision was saved.');
    }
}
