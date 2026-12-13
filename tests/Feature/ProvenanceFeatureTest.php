<?php

namespace Tests\Feature;

use App\Jobs\RunBulkProvenanceAction;
use App\Models\GpxVersion;
use App\Models\HikingRoute;
use App\Models\RecommendationEvaluationQuery;
use App\Models\User;
use App\Services\GpxVersionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProvenanceFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_verifies_a_valid_gpx_hash(): void
    {
        [, $version] = $this->makeRouteWithVersion();

        app(GpxVersionService::class)->verify($version, $this->makeAdminUser()->id);

        $this->assertSame('verified', $version->refresh()->verification_status);
        $this->assertTrue($version->verificationLogs()->where('status', 'verified')->exists());
    }

    public function test_marks_a_tampered_gpx_hash_as_invalid(): void
    {
        [, $version, $absolutePath] = $this->makeRouteWithVersion();

        file_put_contents($absolutePath, '<gpx><trk><name>Tampered Track</name></trk></gpx>');

        app(GpxVersionService::class)->verify($version, $this->makeAdminUser()->id);

        $this->assertSame('invalid', $version->refresh()->verification_status);
        $this->assertTrue($version->verificationLogs()->where('status', 'invalid')->exists());
    }

    public function test_filters_routes_by_verified_provenance(): void
    {
        [$route] = $this->makeRouteWithVersion();

        $this->get(route('routes.index', ['provenance_filter' => 'verified']))
            ->assertOk()
            ->assertSee('Status file GPX')
            ->assertSee($route->name);
    }

    public function test_renders_provenance_statuses_without_ipfs_or_blockchain(): void
    {
        [$route] = $this->makeRouteWithVersion();

        // Route cards show mountain info; a verified GPX needs no badge there.
        $this->get(route('routes.index'))
            ->assertOk()
            ->assertSee($route->name)
            ->assertDontSee('GPX Verified')
            ->assertDontSee('IPFS')
            ->assertDontSee('Blockchain');

        $this->get(route('routes.show', $route))
            ->assertOk()
            ->assertSee('VERIFIED')
            ->assertSee('File GPX cocok dengan hash tersimpan')
            ->assertDontSee('IPFS')
            ->assertDontSee('Blockchain');

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('IPFS')
            ->assertDontSee('blockchain', false);
    }

    public function test_downloads_specific_gpx_version_file(): void
    {
        [$route, $version] = $this->makeRouteWithVersion();

        $this->actingAs(User::factory()->create())
            ->get(route('routes.provenance.download-version', [$route, $version]))
            ->assertOk()
            ->assertDownload('test-route-v1.gpx');
    }

    public function test_guest_must_sign_in_before_downloading_gpx(): void
    {
        [$route, $version] = $this->makeRouteWithVersion();

        $this->get(route('routes.provenance.download-version', [$route, $version]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('routes.show', $route))
            ->assertSessionHas('warning');

        // The login page says why, and the route page tells guests up front.
        $this->followingRedirects()
            ->get(route('routes.provenance.download-version', [$route, $version]))
            ->assertOk()
            ->assertSee('Masuk atau daftar dulu untuk mengunduh file GPX');

        $this->get(route('routes.show', $route))
            ->assertSee('Perlu masuk atau daftar dulu untuk mengunduh GPX');
    }

    public function test_renders_and_exports_paper_readiness_checker(): void
    {
        $this->makeRouteWithVersion();

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-readiness'))
            ->assertOk()
            ->assertSee('Dataset Readiness Checker')
            ->assertSee('Route dataset tersedia')
            ->assertSee('Recommendation Precision@K dataset')
            ->assertSee('Download Readiness CSV');

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-readiness.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_renders_before_after_and_captures_evaluation_snapshot(): void
    {
        $this->makeRouteWithVersion();

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance'))
            ->assertOk()
            ->assertSee('Tabel Before vs After Provenance')
            ->assertSee('Data integrity')
            ->assertSee('Evaluation Results Snapshots');

        $this->actingAs($this->makeAdminUser())
            ->post(route('admin.paper-outputs.provenance.capture-evaluation-snapshot'))
            ->assertRedirect();

        $this->assertDatabaseHas('evaluation_results', [
            'metric_name' => 'Hash Verification Accuracy (%)',
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance.export-before-after'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance.export-evaluation-results'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_exports_provenance_csv_responses(): void
    {
        $this->makeRouteWithVersion();

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.evaluation.provenance.export-versions'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_renders_and_exports_black_box_testing_table(): void
    {
        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance'))
            ->assertOk()
            ->assertSee('Tabel Black Box Testing')
            ->assertSee('BB-001');

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance.export-black-box-testing'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_stores_and_exports_sus_responses(): void
    {
        $payload = [
            'respondent_name' => 'Reviewer 1',
            'respondent_role' => 'Reviewer',
            'q1' => 5,
            'q2' => 1,
            'q3' => 5,
            'q4' => 1,
            'q5' => 5,
            'q6' => 1,
            'q7' => 5,
            'q8' => 1,
            'q9' => 5,
            'q10' => 1,
            'notes' => 'Easy to use.',
        ];

        $this->post(route('evaluation.sus.store'), $payload)
            ->assertRedirect(route('evaluation.sus.create'));

        $this->assertDatabaseHas('sus_responses', [
            'respondent_name' => 'Reviewer 1',
            'score' => 100,
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance'))
            ->assertOk()
            ->assertSee('Tabel SUS Usability Score')
            ->assertSee('Reviewer 1');

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance.export-sus-responses'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_renders_and_exports_recommendation_precision_table(): void
    {
        $routes = collect(range(1, 10))->map(function (int $index) {
            return HikingRoute::create([
                'name' => 'Evaluation Route ' . $index,
                'gpx_file_path' => 'gpx_files/evaluation-' . $index . '.gpx',
                'distance_km' => 10 + $index,
                'elevation_gain_m' => 500 + $index,
                'naismith_duration_hour' => 3,
                'average_grade_pct' => 8,
                'sbert_embedding' => $index === 1 ? [1, 0, 0] : [0, 1, 0],
            ]);
        });

        RecommendationEvaluationQuery::create([
            'query' => 'jalur evaluasi utama',
            'query_embedding' => [1, 0, 0],
            'relevant_route_ids' => [$routes->first()->id],
            'notes' => 'Feature test ground truth.',
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance'))
            ->assertOk()
            ->assertSee('Tabel Precision@5 dan Precision@10')
            ->assertSee('jalur evaluasi utama')
            ->assertSee('0.2000')
            ->assertSee('0.1000');

        $this->actingAs($this->makeAdminUser())
            ->get(route('admin.paper-outputs.provenance.export-recommendation-precision'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_queues_bulk_provenance_actions_instead_of_running_them_in_the_web_request(): void
    {
        Queue::fake();

        $this->actingAs($this->makeAdminUser())
            ->post(route('admin.bulk-provenance-action'), ['action' => 'verify_active'])
            ->assertRedirect();

        $this->assertDatabaseHas('bulk_provenance_actions', [
            'action' => 'verify_active',
            'status' => 'queued',
        ]);

        Queue::assertPushed(RunBulkProvenanceAction::class);
    }

    public function test_rejects_removed_ipfs_and_blockchain_bulk_actions(): void
    {
        Queue::fake();

        $this->actingAs($this->makeAdminUser())
            ->post(route('admin.bulk-provenance-action'), ['action' => 'register_missing_blockchain'])
            ->assertSessionHasErrors('action');

        Queue::assertNothingPushed();
    }

    public function test_new_gpx_version_is_not_sent_to_ipfs(): void
    {
        [$route, , $absolutePath] = $this->makeRouteWithVersion();
        $relativePath = $route->gpx_file_path;

        $version = app(GpxVersionService::class)->createVersion($route, $relativePath, $this->makeAdminUser()->id, 'Second version.');

        $this->assertSame(2, $version->version_number);
        $this->assertTrue($version->is_active);
        $this->assertSame(hash_file('sha256', $absolutePath), $version->file_hash);
        $this->assertDatabaseCount('ipfs_upload_logs', 0);
    }

    private function makeAdminUser(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeRouteWithVersion(array $versionAttributes = []): array
    {
        $path = 'gpx_files/test-' . uniqid() . '.gpx';
        $absolutePath = storage_path('app/public/' . $path);

        if (! is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0777, true);
        }

        file_put_contents($absolutePath, '<gpx><trk><name>Test Track</name></trk></gpx>');

        $route = HikingRoute::create([
            'name' => 'Test Route',
            'gpx_file_path' => $path,
            'distance_km' => 10,
            'elevation_gain_m' => 900,
            'naismith_duration_hour' => 4,
            'average_grade_pct' => 9,
        ]);

        $version = GpxVersion::create(array_merge([
            'hiking_route_id' => $route->id,
            'version_number' => 1,
            'gpx_file_path' => $path,
            'file_hash' => hash_file('sha256', $absolutePath),
            'verification_status' => 'verified',
            'is_active' => true,
            'verified_at' => now(),
        ], $versionAttributes));

        return [$route, $version, $absolutePath];
    }
}
