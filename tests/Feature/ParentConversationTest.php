<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\ParentConversation;
use App\Models\ParentMessage;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_and_assigned_teacher_can_exchange_private_messages(): void
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $teacher = User::factory()->create(['peran' => 'guru', 'name' => 'Guru Pembimbing']);
        $guru = $this->createGuru($teacher);
        $student = Siswa::factory()->create(['guru_id' => $guru->id, 'nama' => 'Anak Tertaut']);
        $this->linkParent($parent, $student);

        $this->actingAs($parent)
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee('href="tel:081234567890"', false)
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee(route('orangtua.pesan.create', ['siswa' => $student, 'recipientRole' => 'guru']));

        $this->actingAs($parent)
            ->post(route('orangtua.pesan.store', ['siswa' => $student, 'recipientRole' => 'guru']), [
                'isi' => 'Mohon kabari perkembangan PKL ananda.',
            ])
            ->assertRedirect();

        $conversation = ParentConversation::query()->sole();
        $message = ParentMessage::query()->sole();
        $this->assertDatabaseHas('parent_conversations', [
            'id' => $conversation->id,
            'siswa_id' => $student->id,
            'orang_tua_id' => $parent->id,
            'penerima_id' => $teacher->id,
            'peran_penerima' => 'guru',
        ]);
        $this->assertDatabaseHas('parent_messages', [
            'id' => $message->id,
            'pengirim_id' => $parent->id,
            'isi' => 'Mohon kabari perkembangan PKL ananda.',
            'dibaca_pada' => null,
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.pesan.index'))
            ->assertOk()
            ->assertSee('Anak Tertaut')
            ->assertSee('Mohon kabari perkembangan PKL ananda.');

        $this->get(route('guru.pesan.show', $conversation))
            ->assertOk()
            ->assertSee('Mohon kabari perkembangan PKL ananda.');

        $this->assertDatabaseMissing('parent_messages', [
            'id' => $message->id,
            'dibaca_pada' => null,
        ]);

        $this->post(route('guru.pesan.reply', $conversation), [
            'isi' => 'Baik, saya akan menyampaikan perkembangannya.',
        ])->assertRedirect();

        $reply = ParentMessage::query()->latest('id')->firstOrFail();
        $this->actingAs($parent)
            ->get(route('orangtua.pesan.show', $conversation))
            ->assertOk()
            ->assertSee('Baik, saya akan menyampaikan perkembangannya.');

        $this->assertDatabaseMissing('parent_messages', [
            'id' => $reply->id,
            'dibaca_pada' => null,
        ]);
    }

    public function test_parent_can_message_only_the_current_approved_dudi_for_a_linked_student(): void
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $student = Siswa::factory()->create(['nama' => 'Anak PKL']);
        $this->linkParent($parent, $student);

        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $dudi = Dudi::factory()->create();
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi', 'name' => 'Pembimbing Mitra']);
        $dudi->users()->attach($dudiUser);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($parent)
            ->post(route('orangtua.pesan.store', ['siswa' => $student, 'recipientRole' => 'dudi']), [
                'isi' => 'Mohon informasi kegiatan hari ini.',
            ])
            ->assertRedirect();

        $conversation = ParentConversation::query()->sole();
        $this->assertSame($dudiUser->id, $conversation->penerima_id);

        $this->actingAs($dudiUser)
            ->get(route('dudi.pesan.index'))
            ->assertOk()
            ->assertSee('Anak PKL')
            ->assertSee('Mohon informasi kegiatan hari ini.');

        $this->get(route('dudi.pesan.show', $conversation))
            ->assertOk()
            ->assertSee('Mohon informasi kegiatan hari ini.');
    }

    public function test_unlinked_parent_and_nonparticipant_cannot_start_or_read_a_conversation(): void
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $otherParent = User::factory()->create(['peran' => 'orang_tua']);
        $teacher = User::factory()->create(['peran' => 'guru']);
        $guru = $this->createGuru($teacher);
        $student = Siswa::factory()->create(['guru_id' => $guru->id]);
        $this->linkParent($parent, $student);

        $this->actingAs($otherParent)
            ->post(route('orangtua.pesan.store', ['siswa' => $student, 'recipientRole' => 'guru']), [
                'isi' => 'Pesan yang tidak berhak dikirim.',
            ])
            ->assertNotFound();

        $this->actingAs($parent)
            ->post(route('orangtua.pesan.store', ['siswa' => $student, 'recipientRole' => 'guru']), [
                'isi' => 'Pesan untuk guru.',
            ])
            ->assertRedirect();

        $conversation = ParentConversation::query()->sole();

        $this->actingAs($otherParent)
            ->get(route('orangtua.pesan.show', $conversation))
            ->assertNotFound();

        $this->post(route('orangtua.pesan.reply', $conversation), [
            'isi' => 'Balasan yang tidak berhak dikirim.',
        ])->assertNotFound();

        $this->assertDatabaseCount('parent_messages', 1);
    }

    public function test_message_body_is_required_and_limited_to_three_thousand_characters(): void
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $teacher = User::factory()->create(['peran' => 'guru']);
        $guru = $this->createGuru($teacher);
        $student = Siswa::factory()->create(['guru_id' => $guru->id]);
        $this->linkParent($parent, $student);
        $route = route('orangtua.pesan.store', ['siswa' => $student, 'recipientRole' => 'guru']);

        $this->actingAs($parent)
            ->from(route('orangtua.pesan.create', ['siswa' => $student, 'recipientRole' => 'guru']))
            ->post($route, ['isi' => ''])
            ->assertSessionHasErrors('isi');

        $this->post($route, ['isi' => str_repeat('a', 3001)])
            ->assertSessionHasErrors('isi');

        $this->assertDatabaseCount('parent_conversations', 0);
        $this->assertDatabaseCount('parent_messages', 0);
    }

    private function createGuru(User $user): Guru
    {
        $guru = new Guru;
        $guru->user_id = $user->id;
        $guru->nama = $user->name;
        $guru->kontak = '081234567890';
        $guru->save();

        return $guru;
    }

    private function linkParent(User $parent, Siswa $student): void
    {
        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $student->id,
            'nama_wali' => $parent->name,
        ]);
    }
}
