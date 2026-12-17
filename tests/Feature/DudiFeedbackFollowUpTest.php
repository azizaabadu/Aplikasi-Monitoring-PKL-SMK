<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiFeedbackFollowUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_can_progress_student_feedback_and_must_add_a_note_to_complete_it(): void
    {
        $user = User::factory()->create(['peran' => 'guru']);
        $guru = $this->createGuru($user);
        $siswa = Siswa::factory()->create(['guru_id' => $guru->id]);
        $feedback = DudiFeedback::factory()->create([
            'dudi_id' => Dudi::factory(),
            'siswa_id' => $siswa->id,
            'kategori' => 'Pelanggaran',
            'status' => 'baru',
        ]);

        $this->actingAs($user)
            ->get(route('guru.feedback'))
            ->assertOk()
            ->assertSee($feedback->judul);

        $this->actingAs($user)
            ->post(route('guru.feedback.update', $feedback), [
                'status' => 'sedang ditindaklanjuti',
                'catatan_tindak_lanjut' => 'Guru sudah menghubungi siswa.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('dudi_feedback', [
            'id' => $feedback->id,
            'status' => 'sedang ditindaklanjuti',
            'ditindaklanjuti_oleh' => $user->id,
        ]);

        $this->actingAs($user)
            ->from(route('guru.feedback'))
            ->post(route('guru.feedback.update', $feedback), ['status' => 'selesai'])
            ->assertSessionHasErrors('catatan_tindak_lanjut');

        $this->assertDatabaseHas('dudi_feedback', [
            'id' => $feedback->id,
            'status' => 'sedang ditindaklanjuti',
        ]);

        $this->actingAs($user)
            ->post(route('guru.feedback.update', $feedback), [
                'status' => 'selesai',
                'catatan_tindak_lanjut' => 'Siswa sudah mendapat pembinaan dan memperbaiki prosedur kerja.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('dudi_feedback', [
            'id' => $feedback->id,
            'status' => 'selesai',
            'catatan_tindak_lanjut' => 'Siswa sudah mendapat pembinaan dan memperbaiki prosedur kerja.',
        ]);
    }

    public function test_guru_cannot_process_feedback_for_another_gurus_student(): void
    {
        $user = User::factory()->create(['peran' => 'guru']);
        $this->createGuru($user);
        $otherGuruUser = User::factory()->create(['peran' => 'guru']);
        $otherGuru = $this->createGuru($otherGuruUser);
        $siswa = Siswa::factory()->create(['guru_id' => $otherGuru->id]);
        $feedback = DudiFeedback::factory()->create([
            'siswa_id' => $siswa->id,
            'kategori' => 'Saran perbaikan',
            'status' => 'baru',
        ]);

        $this->actingAs($user)
            ->post(route('guru.feedback.update', $feedback), ['status' => 'sedang ditindaklanjuti'])
            ->assertForbidden();

        $this->assertDatabaseHas('dudi_feedback', [
            'id' => $feedback->id,
            'status' => 'baru',
        ]);
    }

    public function test_head_can_monitor_feedback_and_mark_school_feedback_as_read(): void
    {
        $head = User::factory()->create(['peran' => 'kepala_sekolah']);
        $schoolFeedback = DudiFeedback::factory()->create([
            'siswa_id' => null,
            'kategori' => 'Masukan untuk sekolah',
            'status' => 'baru',
        ]);
        $studentFeedback = DudiFeedback::factory()->create([
            'kategori' => 'Pelanggaran',
            'status' => 'baru',
        ]);

        $this->actingAs($head)
            ->get(route('kepsek.feedback'))
            ->assertOk()
            ->assertSee($schoolFeedback->judul)
            ->assertSee('Masukan untuk sekolah');

        $this->actingAs($head)
            ->post(route('kepsek.feedback.update', $schoolFeedback))
            ->assertRedirect();

        $this->assertDatabaseHas('dudi_feedback', [
            'id' => $schoolFeedback->id,
            'status' => 'dibaca',
            'ditindaklanjuti_oleh' => $head->id,
        ]);

        $this->actingAs($head)
            ->post(route('kepsek.feedback.update', $studentFeedback))
            ->assertForbidden();
    }

    public function test_guru_can_view_and_mark_general_school_feedback_as_read(): void
    {
        $user = User::factory()->create(['peran' => 'guru']);
        $this->createGuru($user);
        $feedback = DudiFeedback::factory()->create([
            'siswa_id' => null,
            'kategori' => 'Masukan untuk sekolah',
            'status' => 'baru',
        ]);

        $this->actingAs($user)
            ->get(route('guru.feedback'))
            ->assertOk()
            ->assertSee($feedback->judul)
            ->assertSee('Masukan Umum untuk Sekolah');

        $this->actingAs($user)
            ->post(route('guru.feedback.update', $feedback), ['status' => 'dibaca'])
            ->assertRedirect();

        $this->assertDatabaseHas('dudi_feedback', [
            'id' => $feedback->id,
            'status' => 'dibaca',
            'ditindaklanjuti_oleh' => $user->id,
        ]);
    }

    private function createGuru(User $user): Guru
    {
        $guru = new Guru;
        $guru->user_id = $user->id;
        $guru->nama = $user->name;
        $guru->save();

        return $guru;
    }
}
