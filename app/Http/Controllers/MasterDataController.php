<?php

namespace App\Http\Controllers;

use App\Models\AssignmentTemporary;
use App\Models\CurrentAssignment;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\Site;
use App\Models\StandardValue;
use App\Models\User;
use App\Services\KaryawanImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Kelola karyawan, site, dan pengguna. Butuh akses master.manage (lihat routes/web.php). */
class MasterDataController extends Controller
{
    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'unique'   => ':attribute sudah dipakai.',
        'exists'   => ':attribute tidak ditemukan.',
        'in'       => ':attribute tidak valid.',
        'email'    => ':attribute harus berupa alamat email.',
        'regex'    => ':attribute hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
        'min'      => ':attribute minimal :min karakter.',
        'max'      => ':attribute terlalu panjang atau terlalu besar (maksimal :max).',
        'extensions' => ':attribute harus berupa file CSV.',
    ];

    private const ATTRIBUTES = [
        'kode' => 'Kode', 'nama' => 'Nama', 'tier' => 'Tier', 'site_id' => 'Site', 'sequence' => 'Urutan',
        'username' => 'Nama', 'email' => 'Email', 'role_ids' => 'Role', 'password' => 'Password', 'file' => 'File',
    ];

    public function index()
    {
        return view('master.index', [
            'karyawan' => Karyawan::withDeleted()->with('assignment.site')->orderBy('kode')->get(),
            'sites'    => Site::withCount('assignments')->orderBy('sequence')->orderBy('nama')->get(),
            'users'    => User::withDeleted()->with('roles')->orderBy('username')->get(),
            'roles'    => Role::orderBy('id')->get(),
            'tiers'    => StandardValue::options(StandardValue::TIER),
        ]);
    }

    public function storeKaryawan(Request $request): RedirectResponse
    {
        $request->merge(['kode' => Str::upper(trim((string) $request->input('kode')))]);
        $data = $this->check($request, [
            // Termasuk yang nonaktif, supaya satu kode tidak dipakai dua orang
            'kode'    => ['required', 'string', 'max:20', 'regex:' . KaryawanImporter::CODE_PATTERN, 'unique:karyawan,kode'],
            'nama'    => ['required', 'string', 'max:150'],
            'tier'    => ['required', $this->tierRule()],
            'site_id' => ['required', Rule::exists('site', 'id')->where('deleted', false)],
        ]);

        DB::transaction(function () use ($data) {
            $karyawan = Karyawan::create(collect($data)->except('site_id')->all());
            CurrentAssignment::create([
                'karyawan_id'      => $karyawan->id,
                'site_id'          => $data['site_id'],
                'status_kehadiran' => 'PRESENT',
            ]);
        });

        return $this->done('karyawan', "Karyawan {$data['nama']} ditambahkan.");
    }

    /** Site & status sengaja tidak bisa diubah di sini: harus lewat sesi arrangement. */
    public function updateKaryawan(Request $request, int $id): RedirectResponse
    {
        $karyawan = Karyawan::withDeleted()->findOrFail($id);
        $data = $this->check($request, [
            'nama' => ['required', 'string', 'max:150'],
            'tier' => ['required', $this->tierRule()],
        ]);
        $data['deleted'] = ! $request->boolean('aktif');

        DB::transaction(function () use ($karyawan, $data) {
            $karyawan->update($data);
            if ($data['deleted']) {
                AssignmentTemporary::where('karyawan_id', $karyawan->id)->delete();
            }
        });

        return $this->done('karyawan', "Karyawan {$karyawan->nama} diperbarui.");
    }

    public function importKaryawan(Request $request, KaryawanImporter $importer): RedirectResponse
    {
        $this->check($request, ['file' => ['required', 'file', 'max:1024', 'extensions:csv,txt']]);

        $result = $importer->import($request->file('file')->getContent());

        return $this->done('karyawan', "Import selesai: {$result['created']} karyawan baru, {$result['updated']} diperbarui.");
    }

    public function storeSite(Request $request): RedirectResponse
    {
        $data = $this->check($request, $this->siteRules());
        Site::create($data);

        return $this->done('site', "Site {$data['nama']} ditambahkan.");
    }

    public function updateSite(Request $request, Site $site): RedirectResponse
    {
        $site->update($this->check($request, $this->siteRules($site)));

        return $this->done('site', "Site {$site->nama} diperbarui.");
    }

    public function destroySite(Site $site): RedirectResponse
    {
        DB::transaction(function () use ($site) {
            if ($site->assignments()->exists() || AssignmentTemporary::where('after_site_id', $site->id)->exists()) {
                throw ValidationException::withMessages([
                    'site' => "Site {$site->nama} masih dipakai karyawan (termasuk yang nonaktif) atau draft. Pindahkan dulu.",
                ])->redirectTo(route('master.index') . '#site');
            }
            $site->update(['deleted' => true]);
        });

        return $this->done('site', "Site {$site->nama} dihapus.");
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $this->check($request, $this->userRules() + ['password' => ['required', 'string', 'min:8', 'max:72']]);

        DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->except('role_ids')->all());   // password di-hash oleh cast model
            $user->roles()->sync($data['role_ids']);
        });

        return $this->done('users', "Pengguna {$data['username']} ditambahkan.");
    }

    public function updateUser(Request $request, int $id): RedirectResponse
    {
        $user = User::withDeleted()->with('roles')->findOrFail($id);
        $data = $this->check($request, $this->userRules($user) + ['password' => ['nullable', 'string', 'min:8', 'max:72']]);
        $deleted = ! $request->boolean('aktif');
        $roleIds = collect($data['role_ids'])->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

        // Mencegah pengelola terkunci dari halaman ini
        if ($request->user()->is($user) && ($deleted || $roleIds !== $user->roles->pluck('id')->sort()->values()->all())) {
            throw ValidationException::withMessages(['role_ids' => 'Anda tidak dapat mengubah role atau menonaktifkan akun sendiri.']);
        }

        $values = ['username' => $data['username'], 'email' => $data['email'], 'deleted' => $deleted];
        $resetPassword = filled($data['password'] ?? null);
        if ($resetPassword) {
            $values += ['password' => $data['password'], 'remember_token' => Str::random(60)];   // batalkan "Remember" lama
        }

        DB::transaction(function () use ($user, $values, $roleIds) {
            $user->forceFill($values)->save();
            $user->roles()->sync($roleIds);
        });

        // Password diganti: keluarkan sesi lain milik akun tersebut
        if ($resetPassword && config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return $this->done('users', "Pengguna {$user->username} diperbarui.");
    }

    private function siteRules(?Site $site = null): array
    {
        return [
            'nama'     => ['required', 'string', 'max:100', Rule::unique('site', 'nama')->where('deleted', false)->ignore($site)],
            'sequence' => ['required', 'integer', 'between:0,30000'],
        ];
    }

    private function userRules(?User $user = null): array
    {
        return [
            // Unik termasuk akun nonaktif, supaya akun lama selalu bisa diaktifkan kembali
            'username'   => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user)],
            'email'      => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'role_ids'   => ['required', 'array'],
            'role_ids.*' => ['integer', Rule::exists('role', 'id')->where('deleted', false)],
        ];
    }

    private function tierRule(): \Illuminate\Validation\Rules\In
    {
        return Rule::in(array_keys(StandardValue::options(StandardValue::TIER)));
    }

    private function check(Request $request, array $rules): array
    {
        return $request->validate($rules, self::MESSAGES, self::ATTRIBUTES);
    }

    private function done(string $section, string $message): RedirectResponse
    {
        return redirect()->to(route('master.index') . '#' . $section)->with('success', $message);
    }
}
