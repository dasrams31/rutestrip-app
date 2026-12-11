<?php

namespace Tests\Feature;

use App\Models\UsabilityTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Public usability test form (/uji-kegunaan) and its admin results page. */
class UsabilityTestFormTest extends TestCase
{
    use RefreshDatabase;

    private function answers(array $override = []): array
    {
        $tasks = [];
        foreach (array_keys(UsabilityTest::tasks()) as $key) {
            $tasks[$key] = ['result' => 'berhasil', 'seconds' => 40, 'note' => ''];
        }
        $tasks['t5'] = ['result' => 'gagal', 'seconds' => 190, 'note' => 'Tombol SOS tidak kelihatan'];

        // Odd statements 5, even statements 1: the best possible SUS score (100).
        $sus = [];
        foreach (range(1, 10) as $i) {
            $sus['q' . $i] = $i % 2 === 1 ? 5 : 1;
        }

        return $override + $sus + [
            'respondent_name' => 'Peserta Contoh',
            'age' => 24,
            'experience' => 'pemula',
            'name_consent' => '1',
            'tasks' => $tasks,
            'offline_answer' => 'Peta dan rekam',
        ];
    }

    public function test_form_shows_six_tasks_and_ten_statements(): void
    {
        $page = $this->get('/uji-kegunaan')->assertOk();

        $this->assertSame(6, substr_count($page->getContent(), 'min-w-0" data-task'));
        $page->assertSee('name="q10"', false);
    }

    public function test_answers_are_saved_with_sus_score(): void
    {
        $this->post('/uji-kegunaan', $this->answers())->assertRedirect('/uji-kegunaan');

        $saved = UsabilityTest::sole();
        $this->assertSame('Peserta Contoh', $saved->respondent_name);
        $this->assertTrue($saved->name_consent);
        $this->assertSame(100.0, $saved->score);
        $this->assertSame('gagal', $saved->tasks['t5']['result']);
        $this->assertEquals(190, $saved->tasks['t5']['seconds']);
    }

    public function test_every_task_needs_a_result(): void
    {
        $answers = $this->answers();
        unset($answers['tasks']['t3']['result']);

        $this->post('/uji-kegunaan', $answers)->assertSessionHasErrors('tasks.t3.result');
        $this->assertSame(0, UsabilityTest::count());
    }

    public function test_results_page_and_csv_are_admin_only(): void
    {
        $this->post('/uji-kegunaan', $this->answers());

        $this->get('/admin/uji-kegunaan')->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'user']))->get('/admin/uji-kegunaan')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/uji-kegunaan')
            ->assertOk()
            ->assertSee('Peserta Contoh')
            ->assertSee('Tombol SOS tidak kelihatan');

        $csv = $this->actingAs($admin)->get('/admin/uji-kegunaan/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('t5_hasil', $csv);
        $this->assertStringContainsString('Peserta Contoh', $csv);
    }
}
