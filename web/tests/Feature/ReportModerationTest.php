<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Services\UpdateReportStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_review_workspace_is_restricted_to_moderators(): void
    {
        $report = $this->createReport();
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->get(route('moderation.reports.index'))
            ->assertForbidden()
            ->assertDontSee($report->title);

        $moderator = $this->createModerator();

        $this->actingAs($moderator)
            ->get(route('moderation.reports.index'))
            ->assertOk()
            ->assertSee($report->title)
            ->assertSee('RESTRICTED MODERATION WORKSPACE');
    }

    public function test_moderator_can_record_a_valid_transition_and_encrypted_internal_note(): void
    {
        $report = $this->createReport();
        $moderator = $this->createModerator();
        $note = 'Contact the regional office before the next review.';

        $this->actingAs($moderator)
            ->patch(route('moderation.reports.status', $report), [
                'status' => 'under_review',
                'note' => $note,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('under_review', $report->refresh()->status);
        $history = ReportStatusHistory::query()->where('report_id', $report->id)
            ->latest('id')
            ->firstOrFail();
        $storedNote = DB::table('report_status_histories')
            ->where('id', $history->id)
            ->value('note');

        $this->assertSame($note, $history->note);
        $this->assertNotSame($note, $storedNote);
        $this->assertSame($moderator->id, $history->actor_user_id);
    }

    public function test_invalid_status_transition_does_not_change_or_extend_the_audit_history(): void
    {
        $report = $this->createReport('closed');
        $moderator = $this->createModerator();

        $this->actingAs($moderator)
            ->patch(route('moderation.reports.status', $report), [
                'status' => 'under_review',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('closed', $report->refresh()->status);
        $this->assertDatabaseCount('report_status_histories', 1);
    }

    public function test_private_tracking_exposes_status_dates_but_never_internal_notes(): void
    {
        $report = $this->createReport();
        $moderator = $this->createModerator();
        $note = 'Sensitive internal review note.';

        app(UpdateReportStatus::class)->update(
            $report,
            $moderator,
            'under_review',
            $note,
        );

        $response = $this->postJson('/api/v1/anonymous/reports/track', [
            'reference' => $report->reference,
            'tracking_code' => 'private-tracking-code-123456789012',
        ])->assertOk()
            ->assertJsonPath('data.status', 'under_review')
            ->assertJsonPath('data.status_history.0.status', 'submitted')
            ->assertJsonPath('data.status_history.1.status', 'under_review')
            ->assertJsonCount(2, 'data.status_history');

        $this->assertStringNotContainsString($note, $response->getContent());
    }

    public function test_moderator_grant_command_requires_confirmation_and_targets_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'reviewer@example.test']);

        $this->artisan('civicsauti:grant-moderator', ['email' => $user->email])
            ->expectsConfirmation("Grant report-moderation access to {$user->email}?", 'yes')
            ->assertExitCode(0);

        $this->assertSame('moderator', $user->refresh()->role);
    }

    private function createModerator(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'moderator'])->save();

        return $user;
    }

    private function createReport(string $status = 'submitted'): Report
    {
        $report = Report::query()->create([
            'reference' => 'CS-2026-'.Str::upper(Str::random(8)),
            'title' => 'Concern about public procurement',
            'category' => 'Corruption and bribery',
            'description' => 'A detailed account of a public-interest concern with enough information for a reviewer to assess it.',
            'country_code' => 'UG',
            'status' => $status,
            'publication_requested' => false,
            'tracking_secret_hash' => Hash::make('private-tracking-code-123456789012'),
        ]);
        $report->statusHistory()->create(['status' => $status]);

        return $report;
    }
}
