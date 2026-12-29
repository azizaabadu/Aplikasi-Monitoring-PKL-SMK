<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Models\Dudi;
use App\Models\ParentConversation;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ParentConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = $this->conversationsFor($user)
            ->with(['siswa:id,nama', 'orangTua:id,name', 'penerima:id,name', 'latestMessage'])
            ->latest('updated_at')
            ->paginate(12);
        $children = $user->peran === 'orang_tua'
            ? $this->availableChildren($user)
            : collect();

        return view('communication.index', [
            'conversations' => $conversations,
            'children' => $children,
            'routePrefix' => $this->routePrefix($user),
            'layout' => 'layouts.'.$this->routePrefix($user),
        ]);
    }

    public function create(Request $request, Siswa $siswa, string $recipientRole): View
    {
        abort_unless($request->user()->peran === 'orang_tua', 403);
        abort_unless($this->parentIsLinkedToStudent($request->user(), $siswa), 404);

        $recipient = $this->recipientForStudent($siswa, $recipientRole);
        abort_if($recipient === null, 404, 'Penerima pesan belum tersedia untuk anak ini.');

        return view('communication.create', [
            'student' => $siswa,
            'recipient' => $recipient,
            'recipientRole' => $recipientRole,
            'recipientLabel' => $this->recipientLabel($recipientRole),
        ]);
    }

    public function store(Request $request, Siswa $siswa, string $recipientRole): RedirectResponse
    {
        abort_unless($request->user()->peran === 'orang_tua', 403);
        abort_unless($this->parentIsLinkedToStudent($request->user(), $siswa), 404);

        $validated = $request->validate([
            'isi' => ['required', 'string', 'max:3000'],
        ], [
            'isi.required' => 'Pesan tidak boleh kosong.',
            'isi.max' => 'Pesan maksimal 3.000 karakter.',
        ]);
        $recipient = $this->recipientForStudent($siswa, $recipientRole);
        abort_if($recipient === null, 404, 'Penerima pesan belum tersedia untuk anak ini.');

        $conversation = DB::transaction(function () use ($request, $siswa, $recipient, $recipientRole, $validated): ParentConversation {
            $conversation = ParentConversation::query()->firstOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'orang_tua_id' => $request->user()->id,
                    'penerima_id' => $recipient->id,
                ],
                ['peran_penerima' => $recipientRole],
            );
            $conversation->messages()->create([
                'pengirim_id' => $request->user()->id,
                'isi' => $validated['isi'],
            ]);
            $conversation->touch();

            return $conversation;
        });

        return to_route('orangtua.pesan.show', $conversation)
            ->with('status', 'Pesan berhasil dikirim.');
    }

    public function show(Request $request, ParentConversation $conversation): View
    {
        $conversation = $this->conversationForUser($request->user(), $conversation);
        $conversation->messages()
            ->where('pengirim_id', '!=', $request->user()->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return view('communication.show', [
            'conversation' => $conversation->load([
                'siswa:id,nama',
                'orangTua:id,name',
                'penerima:id,name',
                'messages.pengirim:id,name',
            ]),
            'routePrefix' => $this->routePrefix($request->user()),
            'layout' => 'layouts.'.$this->routePrefix($request->user()),
        ]);
    }

    public function reply(Request $request, ParentConversation $conversation): RedirectResponse
    {
        $conversation = $this->conversationForUser($request->user(), $conversation);
        $validated = $request->validate([
            'isi' => ['required', 'string', 'max:3000'],
        ], [
            'isi.required' => 'Pesan tidak boleh kosong.',
            'isi.max' => 'Pesan maksimal 3.000 karakter.',
        ]);

        DB::transaction(function () use ($request, $conversation, $validated): void {
            $conversation->messages()->create([
                'pengirim_id' => $request->user()->id,
                'isi' => $validated['isi'],
            ]);
            $conversation->touch();
        });

        return to_route($this->routePrefix($request->user()).'.pesan.show', $conversation)
            ->with('status', 'Pesan berhasil dikirim.');
    }

    private function conversationsFor(User $user): Builder
    {
        return ParentConversation::query()
            ->where('peran_penerima', 'dudi')
            ->where(fn (Builder $query) => $query
                ->where('orang_tua_id', $user->id)
                ->orWhere('penerima_id', $user->id));
    }

    private function conversationForUser(User $user, ParentConversation $conversation): ParentConversation
    {
        return $this->conversationsFor($user)
            ->whereKey($conversation->getKey())
            ->firstOrFail();
    }

    private function parentIsLinkedToStudent(User $parent, Siswa $student): bool
    {
        return OrangTua::query()
            ->where('user_id', $parent->id)
            ->where('siswa_id', $student->id)
            ->exists();
    }

    /**
     * @return Collection<int, array{student: Siswa, teacher: ?User, dudi: ?User}>
     */
    private function availableChildren(User $parent): Collection
    {
        return $parent->orangTua()
            ->with([
                'siswa.guru.user',
                'siswa.penempatans' => fn (Builder|HasMany $query) => $this->constrainCurrentPlacements($query),
                'siswa.penempatans.dudi.users',
                'siswa.penempatans.dudi.user',
            ])
            ->get()
            ->filter(fn (OrangTua $profile): bool => $profile->siswa !== null)
            ->map(function (OrangTua $profile): array {
                $student = $profile->siswa;

                return [
                    'student' => $student,
                    'teacher' => $this->recipientForStudent($student, 'guru'),
                    'dudi' => $this->recipientForStudent($student, 'dudi'),
                ];
            })
            ->values();
    }

    private function recipientForStudent(Siswa $student, string $recipientRole): ?User
    {
        if ($recipientRole === 'guru') {
            $teacher = $student->guru?->user;

            return $teacher?->peran === 'guru' && $teacher->aktif ? $teacher : null;
        }

        if ($recipientRole !== 'dudi') {
            abort(404);
        }

        $dudi = $this->currentDudiForStudent($student);
        $recipient = $dudi?->users?->first(
            fn (User $user): bool => $user->peran === 'pembimbing_dudi' && $user->aktif,
        ) ?? $dudi?->user;

        return $recipient?->peran === 'pembimbing_dudi' && $recipient->aktif ? $recipient : null;
    }

    private function currentDudiForStudent(Siswa $student): ?Dudi
    {
        $student->loadMissing([
            'penempatans' => fn (Builder|HasMany $query) => $this->constrainCurrentPlacements($query),
            'penempatans.dudi.users',
            'penempatans.dudi.user',
        ]);

        return $student->penempatans->first()?->dudi;
    }

    private function constrainCurrentPlacements(Builder|HasMany $query): void
    {
        $query->where('status', 'disetujui')
            ->whereHas('periodePkl', fn (Builder $periodQuery) => $periodQuery
                ->where('status', 'berjalan')
                ->whereDate('tanggal_mulai', '<=', today())
                ->whereDate('tanggal_selesai', '>=', today()));
    }

    private function recipientLabel(string $recipientRole): string
    {
        return match ($recipientRole) {
            'guru' => 'Guru pembimbing',
            'dudi' => 'Pembimbing tempat PKL',
            default => abort(404),
        };
    }

    private function routePrefix(User $user): string
    {
        return match ($user->peran) {
            'orang_tua' => 'orangtua',
            'guru' => 'guru',
            'pembimbing_dudi' => 'dudi',
            default => abort(403),
        };
    }
}
