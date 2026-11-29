<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_registration_issues_a_sanctum_token_and_login_can_revoke_it(): void
    {
        $registration = $this->postJson('/api/v1/auth/register', [
            'name' => 'Amina Citizen',
            'email' => 'amina@example.test',
            'password' => 'SautiSecure123!',
            'password_confirmation' => 'SautiSecure123!',
            'device_name' => 'Amina phone',
        ]);

        $registration->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                    'token_type',
                    'token_expires_at',
                ],
            ])
            ->assertJsonPath('data.user.email', 'amina@example.test')
            ->assertJsonPath('data.token_type', 'Bearer');

        $token = $registration->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Amina Citizen');

        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => (int) explode('|', $token, 2)[0],
        ]);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $user = User::query()->where('email', 'amina@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('SautiSecure123!', $user->password));
    }

    public function test_registration_cannot_assign_a_moderator_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Amina Citizen',
            'email' => 'role-test@example.test',
            'password' => 'SautiSecure123!',
            'password_confirmation' => 'SautiSecure123!',
            'role' => 'admin',
        ])->assertCreated();

        $this->assertSame(
            'citizen',
            User::query()->where('email', 'role-test@example.test')->value('role'),
        );
    }

    public function test_api_login_uses_a_generic_error_for_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'registered@example.test',
            'password' => 'SautiSecure123!',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'registered@example.test',
            'password' => 'incorrect',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'The supplied credentials are not valid.');
    }

    public function test_expired_sanctum_tokens_are_rejected(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken(
            'expired-device',
            ['profile:read'],
            now()->subMinute(),
        )->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_web_registration_creates_a_session_and_logout_ends_it(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create your account');

        $this->post('/register', [
            'name' => 'Amina Citizen',
            'email' => 'amina.web@example.test',
            'password' => 'SautiSecure123!',
            'password_confirmation' => 'SautiSecure123!',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs(User::query()->where('email', 'amina.web@example.test')->firstOrFail());

        $this->post('/logout')->assertRedirect(route('dashboard'));
        $this->assertGuest();
    }

    public function test_authenticated_report_submission_is_private_to_its_account(): void
    {
        $reporter = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($reporter)->post('/reports', $this->validReportPayload())->assertCreated();

        $report = Report::query()->firstOrFail();
        $this->assertSame($reporter->id, $report->user_id);

        $this->actingAs($otherUser)->get('/my-reports')
            ->assertOk()
            ->assertSee('No account-linked reports yet')
            ->assertDontSee($report->reference);

        $this->actingAs($reporter)->get('/my-reports')
            ->assertOk()
            ->assertSee($report->reference)
            ->assertSee($report->title);
    }

    public function test_sanctum_api_reports_are_scoped_to_the_authenticated_user(): void
    {
        $reporter = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->postJson('/api/v1/reports', $this->validReportPayload())->assertUnauthorized();

        $token = $reporter->createToken('test-device')->plainTextToken;

        $created = $this->withToken($token)
            ->postJson('/api/v1/reports', $this->validReportPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted');

        $reference = $created->json('data.reference');

        $this->withToken($token)->getJson('/api/v1/reports/mine')
            ->assertOk()
            ->assertJsonFragment(['reference' => $reference]);

        $otherToken = $otherUser->createToken('other-device')->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)->getJson('/api/v1/reports/mine')
            ->assertOk()
            ->assertJsonMissing(['reference' => $reference]);
    }

    /**
     * @return array{title: string, category: string, description: string, region: string, incident_date: string}
     */
    private function validReportPayload(): array
    {
        return [
            'title' => 'Concern about public procurement',
            'category' => 'Corruption and bribery',
            'description' => 'A detailed account of a public-interest concern with enough information for a reviewer to assess it.',
            'region' => 'Kampala',
            'incident_date' => '2026-11-20',
        ];
    }
}
