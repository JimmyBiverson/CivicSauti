<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscussionRequest;
use App\Http\Resources\DiscussionResource;
use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DiscussionController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        $validated = $request->validate([
            'country_code' => ['sometimes', 'required', 'string', 'regex:/^[A-Z]{2}$/'],
        ]);
        $countryCode = $validated['country_code'] ?? 'UG';
        $discussions = Discussion::query()
            ->where('status', 'published')
            ->where('country_code', $countryCode)
            ->latest('reviewed_at')
            ->paginate(12)
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            return DiscussionResource::collection($discussions);
        }

        return view('discussions.index', [
            'activeNav' => 'discussions',
            'countryCode' => $countryCode,
            'discussions' => $discussions,
            'countries' => [
                'UG' => 'Uganda',
                'KE' => 'Kenya',
                'TZ' => 'Tanzania',
                'RW' => 'Rwanda',
            ],
        ]);
    }

    public function store(StoreDiscussionRequest $request): JsonResponse|RedirectResponse
    {
        $discussion = $request->user()->discussions()->make(
            $request->safe()->only(['title', 'body', 'country_code']),
        );
        $discussion->status = 'pending_review';
        $discussion->save();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Your discussion was submitted for review.',
                'data' => (new DiscussionResource($discussion))->resolve($request),
            ], 201);
        }

        return to_route('discussions.index', ['country_code' => $discussion->country_code])
            ->with('status', 'Your discussion was submitted. It will appear after a moderator reviews it.');
    }
}
