<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Concerns\BelongsToSekolah;
use App\Models\Dudi;
use App\Models\DudiCancellationRequest;
use App\Models\DudiFeedback;
use App\Models\DudiKuota;
use App\Models\DudiPartnershipRequest;
use App\Models\Jurnal;
use App\Models\Pemberitahuan;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\SertifikatDudi;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\TestCase;

class TenantRouteIsolationMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTE_REVIEW = [
        'admin.accounts.import.template' => 'parameter role dan format adalah nilai template, bukan ID model.',
        'admin.accounts.update' => 'ID user dibatasi dengan scope sekolah di AccountController.',
        'admin.accounts.edit' => 'ID user dibatasi dengan scope sekolah di AccountController.',
        'admin.accounts.reset-password' => 'ID user dibatasi dengan scope sekolah di AccountController.',
        'admin.accounts.status' => 'ID user dibatasi dengan scope sekolah di AccountController.',
        'admin.dudi-accounts.attach' => 'Profil DUDI bersama; perubahan akun dibatasi ke sekolah pembuat.',
        'admin.dudi-accounts.detach' => 'Profil DUDI bersama; pelepasan akun dibatasi ke sekolah pembuat dan relasi akun.',
        'admin.dudis.show' => 'Profil DUDI adalah direktori bersama; hanya profil publik yang dikembalikan.',
        'admin.dudis.update' => 'Profil bersama; update hanya boleh oleh sekolah pembuat.',
        'admin.dudis.kuota.show' => 'DUDI bersama, kuota dibatasi sekolah aktif dan periode tenant.',
        'admin.dudis.kuota.update' => 'DUDI bersama, kuota dibatasi sekolah aktif dan periode tenant.',
        'admin.dudi-mou.cancellation' => 'DUDI bersama; endpoint membuat permintaan pembatalan untuk sekolah peminta.',
        'admin.dudi-mou.partnership' => 'DUDI bersama; endpoint membuat permintaan kemitraan untuk sekolah peminta.',
        'admin.pemberitahuan.destroy' => 'Notifikasi memiliki global scope sekolah.',
        'admin.rekapitulasi-nilai.release' => 'Periode berasal dari sekolah aktif; seluruh penempatan dan audit dibatasi ke sekolahnya.',
        'admin.rekapitulasi-nilai.reopen' => 'Penempatan dan periode dikunci melalui global scope sekolah.',
        'admin.periode-pkl.page.update' => 'ID periode dibatasi global scope sekolah.',
        'admin.periode-pkl.show' => 'ID periode dibatasi global scope sekolah.',
        'admin.periode-pkl.update' => 'ID periode dibatasi global scope sekolah.',
        'admin.penempatan.index' => 'Parameter periode integer diuji melalui request lintas sekolah.',
        'admin.penempatan.store' => 'Parameter periode integer diuji melalui request lintas sekolah.',
        'admin.users.update' => 'ID user menggunakan scope lokal diSekolah().',
        'admin.users.profile.update' => 'ID user menggunakan scope lokal diSekolah().',
        'dudi.partnership.respond' => 'DUDI bersama dapat menanggapi permintaan kemitraan sekolah mana pun untuk profilnya sendiri.',
        'dudi.logbook.approve.legacy' => 'Jurnal hanya diizinkan untuk penempatan DUDI aktif milik akun.',
        'dudi.logbook.reject' => 'Jurnal hanya diizinkan untuk penempatan DUDI aktif milik akun.',
        'dudi.logbook.revision' => 'Jurnal hanya diizinkan untuk penempatan DUDI aktif milik akun.',
        'dudi.logbook.approve' => 'Jurnal hanya diizinkan untuk penempatan DUDI aktif milik akun.',
        'dudi.logbook.foto' => 'Berkas logbook hanya dilayani untuk jurnal pada penempatan dan kemitraan aktif DUDI.',
        'dudi.cancellation.respond' => 'DUDI bersama dapat menanggapi permintaan pemutusan untuk profilnya sendiri.',
        'dudi.penempatan.accept' => 'Penempatan dibatasi ke DUDI akun dan kemitraan aktif.',
        'dudi.penempatan.process' => 'Penempatan dibatasi ke DUDI akun dan kemitraan aktif.',
        'dudi.penempatan.reject' => 'Penempatan dibatasi ke DUDI akun dan kemitraan aktif.',
        'dudi.pesan.reply' => 'Percakapan DUDI hanya dapat dibalas oleh peserta percakapan yang berwenang.',
        'dudi.pesan.show' => 'Percakapan DUDI hanya dapat dibuka oleh peserta percakapan yang berwenang.',
        'dudi.penilaian.store' => 'Siswa dibatasi ke penempatan aktif DUDI akun.',
        'dudi.penilaian.update' => 'Siswa dibatasi ke penempatan aktif DUDI akun.',
        'guru.logbook.komentar' => 'Jurnal memiliki global scope sekolah.',
        'guru.penilaian.store' => 'Siswa memiliki global scope sekolah dan diperiksa sebagai siswa bimbingan.',
        'guru.penilaian.lock' => 'Penilaian siswa dan periode dibatasi ke sekolah aktif serta guru pembimbingnya.',
        'guru.feedback.update' => 'Umpan balik memiliki global scope sekolah.',
        'guru.pesan.reply' => 'Percakapan guru hanya dapat dibalas oleh peserta percakapan yang berwenang.',
        'guru.pesan.show' => 'Percakapan guru hanya dapat dibuka oleh peserta percakapan yang berwenang.',
        'kepsek.feedback.update' => 'Umpan balik memiliki global scope sekolah.',
        'kepsek.siswa' => 'Detail siswa dibatasi ke penempatan dan sekolah aktif.',
        'orangtua.anak' => 'Detail anak hanya dapat dibuka oleh orang tua yang terhubung.',
        'orangtua.pesan.create' => 'Percakapan orang tua hanya dapat dibuat untuk anak yang terhubung.',
        'orangtua.pesan.reply' => 'Percakapan hanya dapat dibalas oleh peserta yang berwenang.',
        'orangtua.pesan.show' => 'Percakapan hanya dapat dibuka oleh peserta yang berwenang.',
        'orangtua.pesan.store' => 'Pesan hanya dapat dikirim oleh peserta percakapan yang berwenang.',
        'sertifikat.file' => 'Sertifikat memiliki global scope sekolah dan akses berkas per peran.',
        'siswa.logbook.update' => 'Jurnal memiliki global scope sekolah dan harus milik siswa yang login.',
        'siswa.logbook.foto' => 'Jurnal memiliki global scope sekolah dan harus milik siswa yang login.',
        'siswa.checkin.foto' => 'Foto presensi hanya diakses pemilik profil siswa melalui disk privat.',
        'siswa.dudis.index' => 'Parameter periode integer diuji melalui request lintas sekolah.',
        'siswa.pilihan-mitra.index' => 'Parameter periode integer diuji melalui request lintas sekolah.',
        'siswa.pilihan-mitra.update' => 'Parameter periode integer diuji melalui request lintas sekolah.',
        'storage.local' => 'Berkas privat hanya dapat dilayani dengan URL bertanda tangan.',
        'storage.local.upload' => 'Unggah disk privat memerlukan URL bertanda tangan.',
    ];

    public function test_parameterized_route_inventory_requires_explicit_review(): void
    {
        $routes = collect(Route::getRoutes())
            ->filter(fn ($route): bool => preg_match('/\{[^}]+\}/', $route->uri()) === 1);
        $actualRouteNames = $routes
            ->map(fn ($route): string => (string) $route->getName())
            ->sort()
            ->values()
            ->all();

        $reviewedRouteNames = array_keys(self::ROUTE_REVIEW);
        sort($reviewedRouteNames);

        $this->assertSame($reviewedRouteNames, $actualRouteNames, 'Every parameterized route must be added to the tenant isolation review map.');
        $this->assertNotEmpty($actualRouteNames);
        $this->assertNotEmpty(array_filter(self::ROUTE_REVIEW));

        $typedModelRoutes = [];
        $modelTypes = [];

        foreach ($routes as $route) {
            $controller = $route->getControllerClass();
            if ($controller === null || ! method_exists($controller, $route->getActionMethod())) {
                continue;
            }

            $method = new ReflectionMethod($controller, $route->getActionMethod());
            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                if (! $type instanceof ReflectionNamedType || ! is_subclass_of($type->getName(), Model::class)) {
                    continue;
                }

                $typedModelRoutes[] = (string) $route->getName();
                $modelTypes[] = $type->getName();
            }
        }

        $this->assertNotEmpty($typedModelRoutes);
        $this->assertSame([], array_values(array_diff(array_unique($typedModelRoutes), $reviewedRouteNames)));

        $knownModels = [
            Absensi::class,
            Dudi::class,
            DudiCancellationRequest::class,
            DudiFeedback::class,
            DudiKuota::class,
            DudiPartnershipRequest::class,
            Jurnal::class,
            Pemberitahuan::class,
            Penempatan::class,
            PeriodePkl::class,
            SertifikatDudi::class,
            Siswa::class,
            User::class,
        ];
        $this->assertSame([], array_values(array_diff(array_unique($modelTypes), $knownModels)));

        foreach ($modelTypes as $modelType) {
            if (in_array(BelongsToSekolah::class, class_uses_recursive($modelType), true)) {
                continue;
            }

            $this->assertContains($modelType, [Dudi::class, User::class]);
        }
    }

    public function test_model_binding_for_school_owned_route_models_hides_school_b_records(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Route A', '763001');
        $schoolB = $this->school('Route B', '763002');
        $adminB = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolB->id]);
        $studentUserB = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolB->id]);
        $studentB = Siswa::factory()->create(['user_id' => $studentUserB->id, 'sekolah_id' => $schoolB->id]);
        $dudi = Dudi::factory()->create();
        $periodB = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        $journal = Jurnal::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Jurnal sekolah B untuk uji route.',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        $attendance = Absensi::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
        ]);
        $placement = Penempatan::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'periode_pkl_id' => $periodB->id,
            'dudi_id' => $dudi->id,
            'ditetapkan_oleh' => $adminB->id,
        ]);
        $quota = DudiKuota::factory()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $periodB->id,
        ]);
        $feedback = DudiFeedback::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'dudi_id' => $dudi->id,
        ]);
        $partnership = DudiPartnershipRequest::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'requested_by' => $adminB->id,
            'status' => 'menunggu',
            'requested_at' => now(),
        ]);
        $cancellation = DudiCancellationRequest::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'requested_by' => $adminB->id,
            'status' => 'menunggu',
            'reason' => 'Uji pembatasan permintaan sekolah.',
            'requested_at' => now(),
        ]);
        $announcement = Pemberitahuan::query()->create([
            'sekolah_id' => $schoolB->id,
            'created_by' => $adminB->id,
            'judul' => 'Pengumuman Sekolah B',
            'isi' => 'Isi pengumuman uji.',
            'target_peran' => 'admin',
            'published_at' => now(),
        ]);
        $certificate = SertifikatDudi::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'dudi_id' => $dudi->id,
            'uploaded_by' => $adminB->id,
            'halaman_depan' => 'sertifikat/depan.pdf',
            'halaman_belakang' => 'sertifikat/belakang.pdf',
        ]);

        app(TenantContext::class)->setSekolahId((int) $schoolA->id);
        $schoolOwnedModels = [
            $studentB,
            $journal,
            $attendance,
            $placement,
            $periodB,
            $quota,
            $feedback,
            $partnership,
            $cancellation,
            $announcement,
            $certificate,
        ];

        foreach ($schoolOwnedModels as $model) {
            $boundModel = $model->resolveRouteBinding($model->getRouteKey());
            $this->assertNull($boundModel, 'School A resolved '.get_class($model).' '.$model->getKey().' from school B.');
        }

        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $studentUserA = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolA->id]);
        Siswa::factory()->create(['user_id' => $studentUserA->id, 'sekolah_id' => $schoolA->id]);
        $this->actingAs($adminA)
            ->patchJson(route('admin.users.update', $studentUserB), ['name' => 'Nama diubah'])
            ->assertNotFound();
    }

    public function test_each_school_scoped_model_route_rejects_school_b_records_over_http(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Route HTTP A', '763007');
        $schoolB = $this->school('Route HTTP B', '763008');
        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $adminB = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolB->id]);
        $studentUserB = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolB->id]);
        $studentB = Siswa::factory()->create([
            'user_id' => $studentUserB->id,
            'sekolah_id' => $schoolB->id,
        ]);
        $periodB = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolB->id])->save();
        $journalB = Jurnal::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Jurnal sekolah B untuk route HTTP.',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        $feedbackB = DudiFeedback::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'dudi_id' => $dudi->id,
        ]);
        $schoolBUserNotice = Pemberitahuan::query()->create([
            'sekolah_id' => $schoolB->id,
            'created_by' => $adminB->id,
            'judul' => 'Pemberitahuan sekolah B route HTTP',
            'isi' => 'Konten sekolah B.',
            'target_peran' => 'admin',
            'published_at' => now(),
        ]);
        $attendanceB = Absensi::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
        ]);
        $quotaB = DudiKuota::factory()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $periodB->id,
        ]);
        $placementB = Penempatan::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'periode_pkl_id' => $periodB->id,
            'dudi_id' => $dudi->id,
            'ditetapkan_oleh' => $adminB->id,
        ]);
        $partnershipB = DudiPartnershipRequest::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'requested_by' => $adminB->id,
            'status' => 'menunggu',
            'requested_at' => now(),
        ]);
        $cancellationB = DudiCancellationRequest::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'requested_by' => $adminB->id,
            'status' => 'menunggu',
            'reason' => 'Permintaan pembatalan uji.',
            'requested_at' => now(),
        ]);
        $certificateB = SertifikatDudi::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'dudi_id' => $dudi->id,
            'uploaded_by' => $adminB->id,
            'halaman_depan' => 'private/sekolah-b-depan.pdf',
            'halaman_belakang' => 'private/sekolah-b-belakang.pdf',
        ]);
        $teacherA = User::factory()->create(['peran' => 'guru', 'sekolah_id' => $schoolA->id]);
        $studentA = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolA->id]);
        $principalA = User::factory()->create(['peran' => 'kepala_sekolah', 'sekolah_id' => $schoolA->id]);
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $ownDudi = Dudi::factory()->create();
        $ownDudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolA->id])->save();
        $ownDudi->users()->attach($dudiUser);

        $foreignModels = [
            'user' => $studentUserB,
            'jurnal' => $journalB,
            'absensi' => $attendanceB,
            'dudiFeedback' => $feedbackB,
            'feedback' => $feedbackB,
            'pemberitahuan' => $schoolBUserNotice,
            'periodePkl' => $periodB,
            'kuota' => $quotaB,
            'penempatan' => $placementB,
            'dudiPartnershipRequest' => $partnershipB,
            'dudiCancellationRequest' => $cancellationB,
            'sertifikatDudi' => $certificateB,
            'siswa' => $studentB,
            'dudi' => $dudi,
        ];
        $actors = [
            'admin' => $adminA,
            'dudi' => $dudiUser,
            'guru' => $teacherA,
            'kepsek' => $principalA,
            'sertifikat' => $studentA,
            'siswa' => $studentA,
        ];
        $testedRoutes = [];
        $explicitDudiRouteExclusions = [
            'admin.dudis.show',
            'admin.dudi-mou.cancellation',
            'admin.dudi-mou.partnership',
        ];

        foreach (Route::getRoutes() as $route) {
            if (in_array($route->getName(), $explicitDudiRouteExclusions, true)) {
                continue;
            }

            $controller = $route->getControllerClass();
            if ($controller === null || ! method_exists($controller, $route->getActionMethod())) {
                continue;
            }

            $routeParameters = [];
            $hasSchoolScopedModel = false;
            $method = new ReflectionMethod($controller, $route->getActionMethod());

            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                if (! $type instanceof ReflectionNamedType || ! is_subclass_of($type->getName(), Model::class)) {
                    continue;
                }

                $modelType = $type->getName();
                if (! in_array(BelongsToSekolah::class, class_uses_recursive($modelType), true)
                    && $modelType !== User::class
                    && $modelType !== Dudi::class) {
                    continue;
                }

                $parameterName = $parameter->getName();
                $foreignModel = $foreignModels[$parameterName] ?? null;
                if (! $foreignModel instanceof $modelType) {
                    continue;
                }

                $routeParameters[$parameterName] = $foreignModel->getRouteKey();
                $hasSchoolScopedModel = true;
            }

            if (! $hasSchoolScopedModel) {
                continue;
            }

            foreach ($route->parameterNames() as $parameterName) {
                if (! array_key_exists($parameterName, $routeParameters)) {
                    $routeParameters[$parameterName] = match ($parameterName) {
                        'side' => 'depan',
                        default => '1',
                    };
                }
            }

            $routeName = (string) $route->getName();
            $actorKey = str_starts_with($routeName, 'sertifikat.') ? 'sertifikat' : explode('.', $routeName)[0];
            $actor = $actors[$actorKey] ?? null;
            if ($actor === null) {
                continue;
            }

            app(TenantContext::class)->setSekolahId($actor->sekolah_id ? (int) $actor->sekolah_id : null);
            $this->actingAs($actor);
            $httpMethod = collect($route->methods())->first(fn (string $method): bool => $method !== 'HEAD' && $method !== 'OPTIONS');
            $response = $this->call($httpMethod, route($routeName, $routeParameters));

            $this->assertContains($response->getStatusCode(), [403, 404], $routeName.' exposed or accepted a school B model.');
            $testedRoutes[] = $routeName;
        }

        $this->assertCount(41, $testedRoutes);
        $this->assertNotEmpty($testedRoutes);
    }

    public function test_integer_period_routes_reject_school_b_ids(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Periode Route A', '763003');
        $schoolB = $this->school('Periode Route B', '763004');
        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $studentUserA = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolA->id]);
        Siswa::factory()->create(['user_id' => $studentUserA->id, 'sekolah_id' => $schoolA->id]);
        $periodB = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);

        $this->actingAs($adminA)
            ->getJson(route('admin.penempatan.index', $periodB->id))
            ->assertNotFound();
        $this->postJson(route('admin.penempatan.store', $periodB->id), [])
            ->assertNotFound();

        $this->actingAs($studentUserA)
            ->getJson(route('siswa.dudis.index', $periodB->id))
            ->assertNotFound();
        $this->getJson(route('siswa.pilihan-mitra.index', $periodB->id))
            ->assertNotFound();
        $this->putJson(route('siswa.pilihan-mitra.update', $periodB->id), ['dudi_ids' => [1]])
            ->assertNotFound();
    }

    public function test_search_notifications_exports_and_certificate_download_hide_school_b_data(): void
    {
        app(TenantContext::class)->setSekolahId(null);
        $schoolA = $this->school('Search A', '763005');
        $schoolB = $this->school('Search B', '763006');
        $adminA = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolA->id]);
        $adminB = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolB->id]);
        $studentUserA = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolA->id]);
        $studentA = Siswa::factory()->create([
            'user_id' => $studentUserA->id,
            'sekolah_id' => $schoolA->id,
            'nama' => 'Siswa Sekolah A',
            'nis' => 'NIS-SEARCH-A',
        ]);
        $studentB = Siswa::factory()->create([
            'sekolah_id' => $schoolB->id,
            'nama' => 'RAHASIA SISWA SEKOLAH B',
            'nis' => 'NIS-SEARCH-B',
        ]);
        $dudi = Dudi::factory()->create();
        $periodA = PeriodePkl::factory()->create(['sekolah_id' => $schoolA->id]);
        Penempatan::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'periode_pkl_id' => PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id])->id,
            'dudi_id' => $dudi->id,
            'ditetapkan_oleh' => $adminB->id,
            'status' => 'disetujui',
        ]);
        Jurnal::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'RAHASIA KEGIATAN SEKOLAH B',
            'status' => 'Disetujui',
            'is_draft' => false,
        ]);
        Pemberitahuan::query()->create([
            'sekolah_id' => $schoolB->id,
            'created_by' => $adminB->id,
            'judul' => 'RAHASIA PEMBERITAHUAN SEKOLAH B',
            'isi' => 'Konten privat sekolah B.',
            'target_peran' => 'admin',
            'published_at' => now(),
        ]);
        $certificate = SertifikatDudi::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'dudi_id' => $dudi->id,
            'uploaded_by' => $adminB->id,
            'halaman_depan' => 'private/sertifikat-b-depan.pdf',
            'halaman_belakang' => 'private/sertifikat-b-belakang.pdf',
        ]);

        $this->actingAs($adminA)
            ->get(route('search', ['q' => 'RAHASIA']))
            ->assertOk()
            ->assertDontSee('RAHASIA SISWA SEKOLAH B')
            ->assertDontSee('RAHASIA KEGIATAN SEKOLAH B');
        $this->get(route('notifications'))
            ->assertOk()
            ->assertDontSee('RAHASIA PEMBERITAHUAN SEKOLAH B');

        $dashboardCsv = $this->get(route('admin.laporan.dashboard'))
            ->assertOk()
            ->assertStreamed()
            ->streamedContent();
        $this->assertStringNotContainsString('RAHASIA SISWA SEKOLAH B', $dashboardCsv);
        $this->assertStringContainsString('"Jumlah Siswa";1', $dashboardCsv);
        $placementsCsv = $this->get(route('admin.laporan.penempatan'))
            ->assertOk()
            ->assertStreamed()
            ->streamedContent();
        $this->assertStringNotContainsString('RAHASIA SISWA SEKOLAH B', $placementsCsv);

        $this->actingAs($studentUserA)
            ->get(route('sertifikat.file', [$certificate, 'depan']))
            ->assertNotFound();
        $this->assertSame((int) $schoolA->id, (int) $studentA->sekolah_id);
        $this->assertSame((int) $schoolA->id, (int) $periodA->sekolah_id);
    }

    private function school(string $name, string $npsn): Sekolah
    {
        return Sekolah::query()->create([
            'nama_sekolah' => $name,
            'npsn' => $npsn,
            'aktif' => true,
        ]);
    }
}
