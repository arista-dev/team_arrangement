<?php

namespace App\Services;

use App\Exceptions\ArrangementException;
use App\Models\ArrangementLock;
use App\Models\AssignmentTemporary;
use App\Models\CurrentAssignment;
use App\Models\Karyawan;
use App\Models\LogAssignment;
use App\Models\Site;
use App\Models\StandardValue;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh aturan bisnis "Live Arrangement":
 *  - Single-writer  : satu lock global aktif (dijamin partial unique index)
 *  - Lock timeout   : lock tanpa aktivitas boleh diambil alih pengguna lain
 *  - Staging draft  : perubahan disimpan di assignment_temporary, tabel live belum disentuh.
 *                     Isinya selalu milik pemegang lock aktif dan dikosongkan saat lock dilepas.
 *  - Atomic apply   : log_assignment + current_assignment + lepas lock dalam SATU transaksi
 *  - Force release  : butuh akses arrangement.force_release, tercatat di arrangement_lock
 */
class ArrangementService
{
    public function activeLock(): ?ArrangementLock
    {
        return ArrangementLock::with('user')->whereNull('released_at')->first();
    }

    /** Mulai sesi arrangement (ambil global lock). */
    public function acquire(User $user): ArrangementLock
    {
        $this->requireAccess($user, 'arrangement.lock', 'Anda tidak memiliki akses untuk memulai sesi arrangement.');

        try {
            return DB::transaction(function () use ($user) {
                $lock = $this->activeLockForUpdate();

                if ($lock && (int) $lock->user_id === (int) $user->id) {
                    return $lock;   // sudah memegang lock (mis. dari tab lain)
                }
                if ($lock && $lock->isExpired()) {
                    $this->release($lock, $user, 'EXPIRED');
                }

                // Bila lock lain masih aktif, unique index menolak insert ini.
                return ArrangementLock::create([
                    'user_id'          => $user->id,
                    'started_at'       => now(),
                    'last_activity_at' => now(),
                ]);
            }, attempts: 3);   // dua orang menekan tombol bersamaan bisa memicu deadlock di SQL Server
        } catch (UniqueConstraintViolationException) {
            $owner = $this->activeLock()?->user?->username ?? 'pengguna lain';
            throw new ArrangementException("Sesi arrangement sedang dikunci oleh {$owner}.", 409);
        }
    }

    /** Batalkan batch (hapus semua draft) dan lepas lock. */
    public function discard(User $user): void
    {
        DB::transaction(fn () => $this->release($this->ownedLockForUpdate($user), $user, 'DISCARDED'));
    }

    /** Pencabutan paksa lock milik orang lain. Draft-nya dibuang. Return nama pemilik lama. */
    public function forceRelease(User $user): string
    {
        $this->requireAccess($user, 'arrangement.force_release', 'Anda tidak memiliki akses untuk mencabut paksa lock.');

        return DB::transaction(function () use ($user) {
            $lock = $this->activeLockForUpdate();

            if (! $lock) {
                throw new ArrangementException('Tidak ada lock aktif untuk dicabut.', 409);
            }
            if ((int) $lock->user_id === (int) $user->id) {
                throw new ArrangementException('Ini lock Anda sendiri. Gunakan Discard Batch.', 422);
            }

            $this->release($lock, $user, 'FORCE_RELEASED');

            return $lock->user->username;
        });
    }

    /**
     * Simpan / perbarui draft satu karyawan.
     * Jika nilainya sama dengan data live, draft dihapus. Return 'saved' atau 'reverted'.
     */
    public function saveDraft(User $user, Karyawan $karyawan, array $data): string
    {
        return DB::transaction(function () use ($user, $karyawan, $data) {
            $this->touchOwnedLock($user);

            $current = CurrentAssignment::where('karyawan_id', $karyawan->id)->firstOrFail();
            $site = Site::where('nama', $data['location'])->firstOrFail();

            if ((int) $site->id === (int) $current->site_id && $data['status'] === $current->status_kehadiran) {
                AssignmentTemporary::where('karyawan_id', $karyawan->id)->delete();

                return 'reverted';
            }

            AssignmentTemporary::updateOrCreate(
                ['karyawan_id' => $karyawan->id],
                $this->beforeValues($current) + [
                    // Semua baris draft memakai satu nama batch
                    'batch_name'              => AssignmentTemporary::value('batch_name') ?? LogAssignment::nextBatchName(),
                    'after_site_id'           => $site->id,
                    'after_status_kehadiran'  => $data['status'],
                    'after_alasan_mutasi'     => $data['reason'],
                    'created_by'              => $user->id,
                ],
            );

            return 'saved';
        });
    }

    public function removeDraft(User $user, Karyawan $karyawan): void
    {
        DB::transaction(function () use ($user, $karyawan) {
            $this->touchOwnedLock($user);
            AssignmentTemporary::where('karyawan_id', $karyawan->id)->delete();
        });
    }

    /**
     * ATOMIC BATCH APPLY.
     * Satu transaksi: (1) tulis log, (2) timpa tabel live, (3) hapus draft, (4) lepas lock.
     * Jika salah satu langkah gagal, semuanya di-rollback.
     */
    public function apply(User $user): array
    {
        return DB::transaction(function () use ($user) {
            $lock = $this->ownedLockForUpdate($user);

            $drafts = AssignmentTemporary::orderBy('id')->get();
            if ($drafts->isEmpty()) {
                throw new ArrangementException('Tidak ada perubahan di batch draft.', 422);
            }

            $live = CurrentAssignment::whereIn('karyawan_id', $drafts->pluck('karyawan_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('karyawan_id');

            // Dihitung ulang: hari bisa berganti sejak draft dibuat
            $batch = LogAssignment::nextBatchName();

            foreach ($drafts as $draft) {
                $current = $live[$draft->karyawan_id];

                LogAssignment::create($this->beforeValues($current) + [
                    'batch_name'             => $batch,
                    'karyawan_id'            => $draft->karyawan_id,
                    'after_site_id'          => $draft->after_site_id,
                    'after_status_kehadiran' => $draft->after_status_kehadiran,
                    'after_alasan_mutasi'    => $draft->after_alasan_mutasi,
                    'created_by'             => $user->id,
                ]);

                $current->update([
                    'site_id'          => $draft->after_site_id,
                    'status_kehadiran' => $draft->after_status_kehadiran,
                    'mutasi_type'      => $draft->after_alasan_mutasi,
                ]);
            }

            $this->release($lock, $user, 'APPLIED');

            return ['batch' => $batch, 'count' => $drafts->count()];
        });
    }

    /** Payload lengkap untuk UI. */
    public function snapshot(User $user): array
    {
        $lock = $this->activeLock();

        $technicians = Karyawan::with('assignment.site')
            ->orderBy('kode')
            ->get()
            ->map(fn (Karyawan $k) => [
                'id'       => $k->kode,
                'name'     => $k->nama,
                'role'     => $k->tier,
                'location' => $k->assignment?->site?->nama,
                'status'   => $k->assignment?->status_kehadiran,
            ])->values();

        $drafts = AssignmentTemporary::with(['karyawan', 'afterSite'])
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (AssignmentTemporary $d) => [$d->karyawan->kode => [
                'location' => $d->afterSite->nama,
                'status'   => $d->after_status_kehadiran,
                'reason'   => $d->after_alasan_mutasi,
            ]]);

        return [
            'me'          => [
                'name'              => $user->username,
                'role'              => $user->roleLabel(),
                'can_lock'          => $user->hasAccess('arrangement.lock'),
                'can_force_release' => $user->hasAccess('arrangement.force_release'),
            ],
            'lock'        => $lock ? [
                'owner'   => $lock->user->username,
                'since'   => $this->hhmm($lock->started_at),
                'mine'    => (int) $lock->user_id === (int) $user->id,
                'expired' => $lock->isExpired(),
            ] : null,
            'technicians' => $technicians,
            'drafts'      => (object) $drafts->all(),
            'logs'        => $this->logs(),
            'meta'        => [
                'locations'    => Site::orderBy('sequence')->orderBy('nama')->pluck('nama'),
                'statuses'     => (object) StandardValue::options(StandardValue::STATUS_KEHADIRAN),
                'reasons'      => (object) StandardValue::options(StandardValue::ALASAN_MUTASI),
                'reason_requires_status' => config('arrangement.reason_requires_status'),
                'timezone_label' => config('arrangement.timezone_label'),
                'poll_seconds' => config('arrangement.poll_seconds'),
            ],
        ];
    }

    // ------------------------------------------------------------------

    /** Riwayat perubahan (log_assignment) digabung dengan pencabutan lock (arrangement_lock). */
    private function logs(): Collection
    {
        $limit = config('arrangement.log_limit');

        $changes = LogAssignment::with(['karyawan', 'beforeSite', 'afterSite', 'creator'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (LogAssignment $l) => [
                'at'       => $l->created_at,
                'batchId'  => $l->batch_name,
                'techName' => "{$l->karyawan->nama} ({$l->karyawan->kode})",
                'before'   => "{$l->beforeSite?->nama} • {$l->before_status_kehadiran}",
                'after'    => "{$l->afterSite?->nama} • {$l->after_status_kehadiran}",
                'reason'   => $l->after_alasan_mutasi,
                'actor'    => $l->creator->username,
                'type'     => 'CHANGE',
            ]);

        $releases = ArrangementLock::with(['user', 'releaser'])
            ->whereIn('release_reason', ['FORCE_RELEASED', 'EXPIRED'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (ArrangementLock $l) => [
                'at'       => $l->released_at,
                'batchId'  => 'SYSTEM-LOCK',
                'techName' => "Global Lock ({$l->user->username})",
                'before'   => "LOCKED by {$l->user->username} sejak {$this->hhmm($l->started_at)}",
                'after'    => 'RELEASED (draft dibatalkan)',
                'reason'   => $l->release_reason,
                'actor'    => $l->releaser?->username ?? '-',
                'type'     => $l->release_reason,
            ]);

        return $changes->toBase()->concat($releases)
            ->sortByDesc(fn (array $row) => $row['at']->getTimestamp())   // sort stabil: urutan id terjaga
            ->take($limit)
            ->map(fn (array $row) => [
                'timestamp' => $row['at']->copy()->timezone(config('arrangement.timezone'))->locale('id')->isoFormat('D MMM YYYY, HH:mm'),
            ] + collect($row)->except('at')->all())
            ->values();
    }

    /** Kondisi live saat ini, untuk kolom before_* di draft dan log. */
    private function beforeValues(CurrentAssignment $current): array
    {
        return [
            'before_site_id'          => $current->site_id,
            'before_status_kehadiran' => $current->status_kehadiran,
            'before_alasan_mutasi'    => $current->mutasi_type,
        ];
    }

    private function requireAccess(User $user, string $access, string $message): void
    {
        if (! $user->hasAccess($access)) {
            throw new ArrangementException($message, 403);
        }
    }

    private function activeLockForUpdate(): ?ArrangementLock
    {
        return ArrangementLock::with('user')->whereNull('released_at')->lockForUpdate()->first();
    }

    /** Buang draft dan lepas lock. Harus dalam transaksi. */
    private function release(ArrangementLock $lock, User $by, string $reason): void
    {
        AssignmentTemporary::query()->delete();
        $lock->update([
            'released_at'    => now(),
            'release_reason' => $reason,
            'released_by'    => $by->id,
        ]);
    }

    /** Ambil lock aktif dengan SELECT ... FOR UPDATE dan pastikan milik $user. Harus dalam transaksi. */
    private function ownedLockForUpdate(User $user): ArrangementLock
    {
        $lock = $this->activeLockForUpdate();

        if (! $lock) {
            throw new ArrangementException('Tidak ada sesi arrangement aktif. Mulai sesi (lock) terlebih dahulu.', 409);
        }
        if ((int) $lock->user_id !== (int) $user->id) {
            throw new ArrangementException("Sesi sedang dikunci oleh {$lock->user->username}.", 403);
        }

        return $lock;
    }

    private function touchOwnedLock(User $user): void
    {
        $this->ownedLockForUpdate($user)->update(['last_activity_at' => now()]);
    }

    private function hhmm(CarbonInterface $time): string
    {
        return $time->copy()->timezone(config('arrangement.timezone'))->format('H:i');
    }
}
