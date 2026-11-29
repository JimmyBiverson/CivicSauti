<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscussionFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_feed_only_shows_published_discussions_from_the_selected_country(): void
    {
        Discussion::factory()->published()->create([
            'title' => 'How can local roads improve?',
            'body' => 'Share practical ideas for making local roads safer and easier to maintain.',
            'country_code' => 'UG',
        ]);
        Discussion::factory()->create([
            'title' => 'A pending Kenya discussion',
            'body' => 'This pending post must not appear in the public discussion feed.',
            'country_code' => 'UG',
        ]);
        Discussion::factory()->published()->create([
            'title' => 'A published Tanzania discussion',
            'body' => 'This other country post must not appear in the selected country feed.',
            'country_code' => 'TZ',
        ]);

        $this->get('/discussions?country_code=UG')
            ->assertOk()
            ->assertSee('How can local roads improve?')
            ->assertDontSee('A pending Kenya discussion')
            ->assertDontSee('A published Tanzania discussion');
    }

    public function test_dashboard_shows_only_recent_published_uganda_discussions(): void
    {
        Discussion::factory()->published()->create([
            'title' => 'Older Uganda discussion',
            'body' => 'This older community post is visible on the dashboard.',
            'reviewed_at' => now()->subDay(),
        ]);
        Discussion::factory()->published()->create([
            'title' => 'Newest Uganda discussion',
            'body' => 'This new community post is visible on the dashboard.',
            'reviewed_at' => now(),
        ]);
        Discussion::factory()->create([
            'title' => 'Pending Uganda discussion',
            'body' => 'This post is private until a moderator approves it.',
        ]);
        Discussion::factory()->published()->create([
            'title' => 'Published Kenya discussion',
            'body' => 'This post belongs to another country.',
            'country_code' => 'KE',
        ]);

        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Newest Uganda discussion')
            ->assertSee('Older Uganda discussion')
            ->assertDontSee('Pending Uganda discussion')
            ->assertDontSee('Published Kenya discussion')
            ->assertSee('Community member');

        $this->assertLessThan(
            strpos($response->getContent(), 'Older Uganda discussion'),
            strpos($response->getContent(), 'Newest Uganda discussion'),
        );
    }

    public function test_authenticated_discussion_submission_is_held_for_review(): void
    {
        $author = User::factory()->create();
        $payload = [
            'title' => 'How can health services improve?',
            'body' => 'Share constructive ideas for improving access to health services in the community.',
            'country_code' => 'UG',
        ];

        $this->actingAs($author)->post('/discussions', $payload)
            ->assertRedirect(route('discussions.index', ['country_code' => 'UG']))
            ->assertSessionHas('status');

        $discussion = Discussion::query()->firstOrFail();
        $this->assertSame($author->id, $discussion->user_id);
        $this->assertSame('pending_review', $discussion->status);

        $this->get('/discussions')
            ->assertOk()
            ->assertDontSee($payload['title'])
            ->assertSee('No published discussions yet');
    }

    public function test_only_moderators_can_review_and_publication_is_audited(): void
    {
        $discussion = Discussion::factory()->create();
        $citizen = User::factory()->create();

        $this->actingAs($citizen)->get('/moderation/discussions')->assertForbidden();

        $moderator = User::factory()->create(['role' => 'moderator']);
        $this->actingAs($moderator)->get('/moderation/discussions')
            ->assertOk()
            ->assertSee($discussion->title);

        $this->patch(route('moderation.discussions.status', $discussion), [
            'status' => 'published',
        ])->assertRedirect();

        $discussion->refresh();
        $this->assertSame('published', $discussion->status);
        $this->assertSame($moderator->id, $discussion->reviewed_by);
        $this->assertNotNull($discussion->reviewed_at);

        $this->get('/discussions')
            ->assertSee($discussion->title)
            ->assertSee('Community member')
            ->assertDontSee($discussion->author->email);
    }

    public function test_discussion_api_keeps_pending_posts_private_and_omits_author_identity(): void
    {
        Discussion::factory()->published()->create([
            'title' => 'Community water access',
            'body' => 'Discuss ways to improve reliable access to clean water in our community.',
        ]);
        Discussion::factory()->create([
            'title' => 'Pending private post',
            'body' => 'This submission is awaiting a moderator and must not be in the public API.',
        ]);

        $this->getJson('/api/v1/discussions?country_code=UG')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Community water access'])
            ->assertJsonMissing(['title' => 'Pending private post'])
            ->assertJsonMissingPath('data.0.user_id')
            ->assertJsonMissingPath('data.0.author.email')
            ->assertJsonPath('data.0.author', 'Community member');
    }

    public function test_api_discussion_submission_requires_the_discussion_token_ability(): void
    {
        $user = User::factory()->create();
        $payload = [
            'title' => 'Improve access to public transport',
            'body' => 'What practical steps could improve access to reliable public transport?',
            'country_code' => 'UG',
            'status' => 'published',
            'reviewed_by' => 999,
        ];

        $this->postJson('/api/v1/discussions', $payload)->assertUnauthorized();

        $readOnlyToken = $user->createToken('read-only', ['profile:read'])->plainTextToken;
        $this->withToken($readOnlyToken)->postJson('/api/v1/discussions', $payload)
            ->assertForbidden();

        $discussionToken = $user->createToken('discussion-writer', ['discussions:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($discussionToken)->postJson('/api/v1/discussions', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_review')
            ->assertJsonMissingPath('data.author.email');

        $discussion = Discussion::query()->firstOrFail();
        $this->assertSame('pending_review', $discussion->status);
        $this->assertNull($discussion->reviewed_by);
    }

    public function test_invalid_country_codes_and_short_discussions_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/discussions', [
            'title' => 'Short',
            'body' => 'Too short.',
            'country_code' => 'U1',
        ])->assertSessionHasErrors(['title', 'body', 'country_code']);
    }
}
