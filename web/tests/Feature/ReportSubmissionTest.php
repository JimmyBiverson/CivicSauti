<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportEvidence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_database_totals_without_inventing_reports(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Total reports')
            ->assertSee('No reports have been submitted yet.');
    }

    public function test_report_tracking_page_only_requests_private_lookup_credentials(): void
    {
        $this->get('/reports/track')
            ->assertOk()
            ->assertSee('Report reference')
            ->assertSee('One-time access code')
            ->assertDontSee('name="email"', false);
    }

    public function test_anonymous_report_is_encrypted_and_returns_a_one_time_access_code(): void
    {
        $payload = $this->validReportPayload();

        $response = $this->post('/reports', $payload);

        $response->assertCreated()
            ->assertSee('Your report has been submitted')
            ->assertSee('The access code is not stored in readable form');

        $report = Report::query()->firstOrFail();
        $this->assertSame($payload['title'], $report->title);
        $this->assertSame($payload['description'], $report->description);
        $this->assertNotSame($payload['title'], DB::table('reports')->value('title'));
        $this->assertNotSame($payload['description'], DB::table('reports')->value('description'));
        $this->assertSame('submitted', $report->status);

        preg_match('/<code class="secret-code">([^<]+)<\/code>/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertTrue(Hash::check($matches[1], $report->tracking_secret_hash));
    }

    public function test_evidence_is_stored_privately_in_quarantine_without_the_original_filename(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('identity.png');

        $this->post('/reports', [
            ...$this->validReportPayload(),
            'evidence' => [$file],
        ])->assertCreated()
            ->assertSee('restricted private storage');

        $evidence = ReportEvidence::query()->firstOrFail();
        $this->assertSame('quarantined', $evidence->status);
        $this->assertSame('image/png', $evidence->mime_type);
        $this->assertStringNotContainsString('identity.png', $evidence->storage_path);
        Storage::disk('local')->assertExists($evidence->storage_path);
        Storage::disk('public')->assertMissing($evidence->storage_path);
    }

    public function test_anonymous_api_upload_returns_only_the_evidence_count(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('photo.png');

        $this->post('/api/v1/anonymous/reports', [
            ...$this->validReportPayload(),
            'evidence' => [$file],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.evidence_count', 1)
            ->assertJsonMissingPath('data.storage_path')
            ->assertJsonMissingPath('data.sha256');
    }

    public function test_unsupported_evidence_is_rejected_before_a_report_is_created(): void
    {
        Storage::fake('local');

        $this->post('/reports', [
            ...$this->validReportPayload(),
            'evidence' => [UploadedFile::fake()->createWithContent('payload.exe', 'not an allowed document')],
        ])->assertSessionHasErrors('evidence.0');

        $this->assertDatabaseCount('reports', 0);
        $this->assertDatabaseCount('report_evidence', 0);
        Storage::disk('local')->assertDirectoryEmpty('reports');
    }

    public function test_report_details_are_only_shown_when_both_tracking_values_match(): void
    {
        $receipt = $this->post('/reports', $this->validReportPayload());
        $report = Report::query()->firstOrFail();
        preg_match('/<code class="secret-code">([^<]+)<\/code>/', $receipt->getContent(), $matches);
        $trackingCode = $matches[1] ?? '';

        $this->post('/reports/track', [
            'reference' => $report->reference,
            'tracking_code' => str_repeat('x', 48),
        ])->assertUnprocessable()
            ->assertDontSee($report->title);

        $this->post('/reports/track', [
            'reference' => $report->reference,
            'tracking_code' => $trackingCode,
        ])->assertOk()
            ->assertSee($report->title)
            ->assertSee($report->description);
    }

    public function test_anonymous_api_submission_and_tracking_share_the_web_database(): void
    {
        $submission = $this->postJson('/api/v1/anonymous/reports', $this->validReportPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted');

        $credentials = $submission->json('data');

        $this->postJson('/api/v1/anonymous/reports/track', [
            'reference' => $credentials['reference'],
            'tracking_code' => $credentials['tracking_code'],
        ])->assertOk()
            ->assertJsonPath('data.title', 'Concern about public procurement');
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
