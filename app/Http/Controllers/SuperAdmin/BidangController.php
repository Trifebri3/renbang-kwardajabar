<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\BidangMember;
use App\Models\Periode;
use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BidangController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $periodes = Periode::query()
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_mulai')
            ->get(['id', 'nama', 'tahun_mulai', 'tahun_selesai', 'is_active']);

        $selectedPeriodeId = $request->filled('periode_id')
            ? (int) $request->query('periode_id')
            : ($periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);

        $baseQuery = Bidang::query();
        if ($selectedPeriodeId) {
            $baseQuery->where('periode_id', $selectedPeriodeId);
        }

        $query = (clone $baseQuery)
            ->with(['user:id,name,email,role', 'subBidangs', 'members.subBidang'])
            ->withCount(['subBidangs', 'members'])
            ->orderBy('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('penanggung_jawab', 'like', "%{$search}%")
                    ->orWhere('waka_bidang', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return response()->json([
            'items' => $query->get(),
            'periodes' => $periodes,
            'selected_periode_id' => $selectedPeriodeId,
            'summary' => [
                'total' => (clone $baseQuery)->count(),
                'aktif' => (clone $baseQuery)->where('is_active', true)->count(),
                'nonaktif' => (clone $baseQuery)->where('is_active', false)->count(),
            ],
        ]);
    }

    public function show(Bidang $bidang): JsonResponse
    {
        $bidang->load(['user:id,name,email,role', 'subBidangs', 'members.subBidang'])
            ->loadCount(['subBidangs', 'members']);

        return response()->json([
            'data' => $bidang,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $accountPayload = $this->validateOptionalAccount($request);

        if ($request->hasFile('banner')) {
            $validated['banner_path'] = $request->file('banner')->store('bidang/banners', 'public');
        }
        if ($request->hasFile('logo')) {
            $validated['logo_path'] = $request->file('logo')->store('bidang/logos', 'public');
        }

        $bidang = DB::transaction(function () use ($validated, $accountPayload): Bidang {
            $bidang = Bidang::create($validated);

            if ($accountPayload !== null) {
                $this->syncBidangAccount(
                    $bidang,
                    $accountPayload['akun_email'],
                    $accountPayload['akun_nama'] ?: ($bidang->penanggung_jawab ?: $bidang->nama),
                    $accountPayload['akun_password'],
                );
            }

            return $bidang;
        });

        $bidang->load(['user:id,name,email,role', 'subBidangs', 'members.subBidang'])->loadCount(['subBidangs', 'members']);

        return response()->json([
            'message' => $accountPayload !== null
                ? "Bidang {$bidang->nama} & akun akses ({$bidang->user?->email}) berhasil dibuat."
                : "Bidang {$bidang->nama} berhasil dibuat.",
            'data' => $bidang,
        ], 201);
    }

    public function update(Request $request, Bidang $bidang): JsonResponse
    {
        $validated = $this->validatePayload($request, $bidang);
        $accountPayload = $this->validateOptionalAccount($request, $bidang);

        if ($request->hasFile('banner')) {
            if ($bidang->banner_path) {
                Storage::disk('public')->delete($bidang->banner_path);
            }
            $validated['banner_path'] = $request->file('banner')->store('bidang/banners', 'public');
        }
        if ($request->hasFile('logo')) {
            if ($bidang->logo_path) {
                Storage::disk('public')->delete($bidang->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('bidang/logos', 'public');
        }

        DB::transaction(function () use ($bidang, $validated, $accountPayload): void {
            $bidang->update($validated);

            if ($accountPayload !== null) {
                $this->syncBidangAccount(
                    $bidang,
                    $accountPayload['akun_email'],
                    $accountPayload['akun_nama'] ?: ($bidang->penanggung_jawab ?: $bidang->nama),
                    $accountPayload['akun_password'],
                );
            }
        });

        $bidang->load(['user:id,name,email,role', 'subBidangs', 'members.subBidang'])->loadCount(['subBidangs', 'members']);

        return response()->json([
            'message' => "Bidang {$bidang->nama} berhasil diperbarui.",
            'data' => $bidang,
        ]);
    }

    public function destroy(Bidang $bidang): JsonResponse
    {
        if ($bidang->banner_path) {
            Storage::disk('public')->delete($bidang->banner_path);
        }
        if ($bidang->logo_path) {
            Storage::disk('public')->delete($bidang->logo_path);
        }

        $nama = $bidang->nama;
        $bidang->delete();

        return response()->json([
            'message' => "Bidang {$nama} berhasil dihapus.",
        ]);
    }

    public function storeSubBidang(Request $request, Bidang $bidang): JsonResponse
    {
        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['urutan'] = ($bidang->subBidangs()->max('urutan') ?? 0) + 1;
        $sub = $bidang->subBidangs()->create($validated);

        return response()->json([
            'message' => "Sub-bidang '{$sub->nama}' berhasil ditambahkan.",
            'data' => $sub,
        ], 201);
    }

    public function destroySubBidang(Bidang $bidang, SubBidang $subBidang): JsonResponse
    {
        if ($subBidang->bidang_id !== $bidang->id) {
            abort(404);
        }

        $nama = $subBidang->nama;
        $subBidang->delete();

        return response()->json([
            'message' => "Sub-bidang '{$nama}' berhasil dihapus.",
        ]);
    }

    public function storeMember(Request $request, Bidang $bidang): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:100'],
            'sub_bidang_id' => [
                'nullable',
                Rule::exists('sub_bidangs', 'id')->where('bidang_id', $bidang->id),
            ],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['urutan'] = ($bidang->members()->max('urutan') ?? 0) + 1;
        $member = $bidang->members()->create($validated);
        $member->load('subBidang');

        return response()->json([
            'message' => "Anggota '{$member->nama}' berhasil ditambahkan ke tim.",
            'data' => $member,
        ], 201);
    }

    public function destroyMember(Bidang $bidang, BidangMember $member): JsonResponse
    {
        if ($member->bidang_id !== $bidang->id) {
            abort(404);
        }

        $nama = $member->nama;
        $member->delete();

        return response()->json([
            'message' => "Anggota '{$nama}' berhasil dihapus dari tim.",
        ]);
    }

    public function copyFromPeriode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source_periode_id' => ['required', 'integer', 'exists:periodes,id'],
            'target_periode_id' => ['required', 'integer', 'exists:periodes,id', 'different:source_periode_id'],
        ]);

        $sourceBidangs = Bidang::query()
            ->with('subBidangs')
            ->where('periode_id', $validated['source_periode_id'])
            ->orderBy('id')
            ->get();

        $copied = 0;

        DB::transaction(function () use ($sourceBidangs, $validated, &$copied): void {
            foreach ($sourceBidangs as $src) {
                $exists = Bidang::query()
                    ->where('periode_id', $validated['target_periode_id'])
                    ->where('kode', $src->kode)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $newBidang = Bidang::create([
                    'periode_id' => $validated['target_periode_id'],
                    'kode' => $src->kode,
                    'nama' => $src->nama,
                    'singkatan' => $src->singkatan,
                    'deskripsi' => $src->deskripsi,
                    'warna' => $src->warna,
                    'is_active' => true,
                ]);

                foreach ($src->subBidangs as $sub) {
                    $newBidang->subBidangs()->create([
                        'kode' => $sub->kode,
                        'nama' => $sub->nama,
                        'deskripsi' => $sub->deskripsi,
                        'urutan' => $sub->urutan,
                    ]);
                }

                $copied++;
            }
        });

        return response()->json([
            'message' => "{$copied} struktur Bidang & Sub-Bidang berhasil disalin ke periode tujuan.",
            'copied' => $copied,
        ]);
    }

    public function saveAccount(Request $request, Bidang $bidang): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($bidang->user_id),
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $user = DB::transaction(fn () => $this->syncBidangAccount(
            $bidang,
            $validated['email'],
            $validated['name'] ?: ($bidang->penanggung_jawab ?: $bidang->nama),
            $validated['password'] ?? null,
        ));

        $bidang->load(['user:id,name,email,role', 'subBidangs', 'members.subBidang'])->loadCount(['subBidangs', 'members']);

        return response()->json([
            'message' => "Akun akses Bidang {$bidang->kode} ({$user->email}) berhasil disimpan.",
            'data' => $bidang,
        ]);
    }

    /**
     * @return array{akun_email: string, akun_nama: ?string, akun_password: ?string}|null
     */
    private function validateOptionalAccount(Request $request, ?Bidang $bidang = null): ?array
    {
        if (! $request->boolean('buat_akun')) {
            return null;
        }

        $validated = $request->validate([
            'akun_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($bidang?->user_id),
            ],
            'akun_nama' => ['nullable', 'string', 'max:255'],
            'akun_password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        return [
            'akun_email' => strtolower(trim($validated['akun_email'])),
            'akun_nama' => isset($validated['akun_nama']) ? trim((string) $validated['akun_nama']) : null,
            'akun_password' => $validated['akun_password'] ?? null,
        ];
    }

    private function syncBidangAccount(Bidang $bidang, string $email, string $name, ?string $password): User
    {
        $email = strtolower(trim($email));
        $user = $bidang->user;

        if ($user) {
            $updates = [
                'name' => $name,
                'email' => $email,
            ];
            if ($password) {
                $updates['password'] = $password;
            }
            $user->update($updates);

            return $user;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password ?: 'password123',
            'role' => UserRole::Bidang,
            'email_verified_at' => now(),
        ]);

        $bidang->update(['user_id' => $user->id]);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?Bidang $bidang = null): array
    {
        if ($request->has('kode')) {
            $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);
        }

        if ($request->has('is_active') && is_string($request->input('is_active'))) {
            $request->merge([
                'is_active' => filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        $periodeId = $bidang?->periode_id
            ?? ($request->filled('periode_id') ? (int) $request->input('periode_id') : null)
            ?? Periode::query()->where('is_active', true)->value('id')
            ?? Periode::query()->latest('id')->value('id');

        $validated = $request->validate([
            'periode_id' => ['nullable', 'integer', 'exists:periodes,id'],
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('bidangs', 'kode')
                    ->where(fn ($q) => $q->where('periode_id', $periodeId))
                    ->ignore($bidang?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'singkatan' => ['nullable', 'string', 'max:60'],
            'waka_bidang' => ['nullable', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'warna' => ['nullable', 'string', Rule::in(['slate', 'teal', 'sky', 'amber', 'emerald', 'rose'])],
            'is_active' => ['boolean'],
            'banner' => ['nullable', 'image', 'max:4096'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $validated['periode_id'] = $periodeId;
        unset($validated['banner'], $validated['logo']);

        return $validated;
    }
}
