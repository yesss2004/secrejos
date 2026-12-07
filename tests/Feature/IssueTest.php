<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_record_an_issue_with_cause_and_follow_up(): void
    {
        $user = User::factory()->create();
        $this->assertSame('operator', $user->role);
        $this->assertTrue($user->canManageData());

        $this->actingAs($user)->post('/kendala', [
            'title' => 'Dokumen terlambat diterima',
            'cause' => 'Dokumen pendukung belum dikirim unit terkait.',
            'follow_up' => 'Menghubungi unit terkait untuk meminta dokumen.',
            'priority' => 'tinggi',
        ])->assertRedirect('/kendala');

        $this->assertDatabaseHas('issues', [
            'user_id' => $user->id,
            'title' => 'Dokumen terlambat diterima',
            'cause' => 'Dokumen pendukung belum dikirim unit terkait.',
            'follow_up' => 'Menghubungi unit terkait untuk meminta dokumen.',
            'priority' => 'tinggi',
            'status' => 'terbuka',
        ]);
    }

    public function test_issue_list_is_scoped_to_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownIssue = Issue::create([
            'user_id' => $user->id,
            'title' => 'Kendala saya',
            'cause' => 'Penyebab kendala saya.',
            'priority' => 'sedang',
        ]);
        Issue::create([
            'user_id' => $otherUser->id,
            'title' => 'Kendala pengguna lain',
            'cause' => 'Penyebab kendala pengguna lain.',
            'priority' => 'rendah',
        ]);

        $response = $this->actingAs($user)->get('/kendala')->assertOk();

        $this->assertSame([$ownIssue->id], $response->viewData('issues')->getCollection()->pluck('id')->all());
    }

    public function test_global_search_respects_issue_visibility_and_opens_the_selected_issue(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $otherOperator = User::factory()->create(['role' => 'operator']);
        $ownIssue = Issue::create([
            'user_id' => $operator->id,
            'title' => 'Gangguan jaringan operator A',
            'cause' => 'Kabel jaringan terputus.',
            'priority' => 'tinggi',
        ]);
        Issue::create([
            'user_id' => $otherOperator->id,
            'title' => 'Gangguan jaringan operator B',
            'cause' => 'Kabel jaringan rusak.',
            'priority' => 'sedang',
        ]);

        $this->actingAs($operator)
            ->get('/pencarian?q=jaringan')
            ->assertOk()
            ->assertSee('Gangguan jaringan operator A')
            ->assertDontSee('Gangguan jaringan operator B')
            ->assertSee('record='.$ownIssue->id, false);

        $this->get('/pencarian?q=kendala')
            ->assertOk()
            ->assertSee('Gangguan jaringan operator A')
            ->assertDontSee('Gangguan jaringan operator B');

        $this->get("/kendala?record={$ownIssue->id}")
            ->assertOk()
            ->assertSee('Gangguan jaringan operator A')
            ->assertDontSee('Gangguan jaringan operator B');

        $verifier = User::factory()->create(['role' => 'verifikator']);
        $this->actingAs($verifier)
            ->get('/pencarian?q=jaringan')
            ->assertOk()
            ->assertSee('Gangguan jaringan operator A')
            ->assertSee('Gangguan jaringan operator B');

        $leader = User::factory()->create(['role' => 'pimpinan']);
        $this->actingAs($leader)
            ->get('/pencarian?q=jaringan')
            ->assertOk()
            ->assertDontSee('Gangguan jaringan operator A')
            ->assertDontSee('Gangguan jaringan operator B');
    }

    public function test_verifier_can_view_and_validate_issues_but_cannot_create_them(): void
    {
        $verifier = User::factory()->create(['role' => 'verifikator']);
        $operator = User::factory()->create(['role' => 'operator']);
        $issue = Issue::create([
            'user_id' => $operator->id,
            'title' => 'Kendala menunggu verifikasi',
            'cause' => 'Dokumen pendukung belum diterima.',
            'priority' => 'tinggi',
        ]);

        $this->actingAs($verifier)
            ->get('/kendala')
            ->assertOk()
            ->assertSee('Kendala menunggu verifikasi');
        $this->get('/kendala/create')->assertForbidden();

        $this->patch("/kendala/{$issue->id}/verify", ['status' => 'ditangani'])
            ->assertRedirect();

        $this->assertDatabaseHas('issues', ['id' => $issue->id, 'status' => 'ditangani']);
    }
}
