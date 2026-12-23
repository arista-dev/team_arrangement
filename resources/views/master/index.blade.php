@extends('layouts.base')

@section('title', 'Master Data — Live Arrangement Kaca Film')

@section('body')
<div class="page">
  <header class="navbar navbar-expand-md d-print-none">
    <div class="container-xl">
      <h1 class="navbar-brand pe-0 d-flex align-items-center gap-2 mb-0">
        <span class="avatar avatar-sm bg-primary text-white"><i class="ti ti-database"></i></span>
        <span>Master Data <span class="text-secondary fw-normal">Kaca Film</span></span>
      </h1>
      <a href="{{ route('arrangement') }}" class="btn btn-sm btn-outline-secondary ms-auto"><i class="ti ti-arrow-left me-1"></i>Live Sebaran</a>
    </div>
  </header>

  <div class="page-wrapper"><div class="page-body mt-3"><div class="container-xl">

    @if (session('success'))
      <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger" role="alert"><ul class="mb-0">
        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
      </ul></div>
    @endif

    {{-- ===== KARYAWAN ===== --}}
    <div class="card mb-3" id="karyawan">
      <div class="card-header"><div>
        <h3 class="card-title">Karyawan ({{ $karyawan->where('deleted', false)->count() }} aktif)</h3>
        <div class="text-secondary small">Site dan status diubah lewat sesi arrangement, bukan di sini.</div>
      </div></div>
      <div class="card-body">
        <form method="POST" action="{{ route('master.karyawan.store') }}" class="row g-2 mb-3">
          @csrf
          <div class="col-6 col-md-2"><input name="kode" class="form-control" placeholder="Kode (KF-019)" aria-label="Kode" maxlength="20" required></div>
          <div class="col-6 col-md-4"><input name="nama" class="form-control" placeholder="Nama karyawan" aria-label="Nama" maxlength="150" required></div>
          <div class="col-6 col-md-2"><select name="tier" class="form-select" aria-label="Tier">
            @foreach ($tiers as $value => $label)<option value="{{ $value }}" @selected($value === 'JUNIOR')>{{ $label }}</option>@endforeach
          </select></div>
          <div class="col-6 col-md-2"><select name="site_id" class="form-select" aria-label="Site awal" required>
            @foreach ($sites as $site)<option value="{{ $site->id }}">{{ $site->nama }}</option>@endforeach
          </select></div>
          <div class="col-12 col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
        </form>
        <form method="POST" action="{{ route('master.karyawan.import') }}" enctype="multipart/form-data" class="row g-2">
          @csrf
          <div class="col-md-10">
            <input type="file" name="file" accept=".csv,.txt" class="form-control" aria-label="File CSV" required>
            <div class="form-hint mt-1">CSV dengan baris pertama <code>kode,nama,tier,site</code>. Untuk kode yang sudah ada, hanya nama dan tier yang diperbarui.</div>
          </div>
          <div class="col-md-2"><button class="btn w-100"><i class="ti ti-upload me-1"></i>Import CSV</button></div>
        </form>
      </div>
      <div class="table-responsive" style="max-height: 32rem">
        <table class="table table-vcenter card-table">
          <thead class="sticky-top"><tr><th>Kode</th><th>Nama</th><th>Tier</th><th>Posisi live</th><th>Aktif</th><th></th></tr></thead>
          <tbody>
          @foreach ($karyawan as $row)
            @php($form = "kar-{$row->id}")
            <tr>
              <td class="font-monospace text-nowrap">{{ $row->kode }}</td>
              <td><input form="{{ $form }}" name="nama" value="{{ $row->nama }}" class="form-control form-control-sm" style="min-width: 10rem" aria-label="Nama {{ $row->kode }}" maxlength="150" required></td>
              <td><select form="{{ $form }}" name="tier" class="form-select form-select-sm" style="min-width: 7rem" aria-label="Tier {{ $row->kode }}">
                @foreach ($tiers as $value => $label)<option value="{{ $value }}" @selected($value === $row->tier)>{{ $label }}</option>@endforeach
              </select></td>
              <td class="text-secondary text-nowrap">{{ $row->assignment?->site?->nama }} • {{ $row->assignment?->status_kehadiran }}</td>
              <td><input form="{{ $form }}" type="checkbox" name="aktif" value="1" class="form-check-input" aria-label="Aktif {{ $row->kode }}" @checked(! $row->deleted)></td>
              <td class="text-end"><form id="{{ $form }}" method="POST" action="{{ route('master.karyawan.update', $row->id) }}">@csrf @method('PUT')<button class="btn btn-sm">Simpan</button></form></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>

    {{-- ===== SITE ===== --}}
    <div class="card mb-3" id="site">
      <div class="card-header"><h3 class="card-title">Site ({{ $sites->count() }})</h3></div>
      <div class="card-body">
        <form method="POST" action="{{ route('master.site.store') }}" class="row g-2">
          @csrf
          <div class="col-md-8"><input name="nama" class="form-control" placeholder="Nama site" aria-label="Nama site" maxlength="100" required></div>
          <div class="col-6 col-md-2"><input name="sequence" type="number" min="0" max="30000" value="{{ ($sites->max('sequence') ?? 0) + 1 }}" class="form-control" aria-label="Urutan" required></div>
          <div class="col-6 col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
        </form>
      </div>
      <div class="table-responsive"><table class="table table-vcenter card-table">
        <thead><tr><th>Nama</th><th>Urutan</th><th>Karyawan</th><th></th></tr></thead>
        <tbody>
        @foreach ($sites as $site)
          @php($form = "site-{$site->id}")
          <tr>
            <td><input form="{{ $form }}" name="nama" value="{{ $site->nama }}" class="form-control form-control-sm" style="min-width: 10rem" aria-label="Nama site" maxlength="100" required></td>
            <td><input form="{{ $form }}" name="sequence" type="number" min="0" max="30000" value="{{ $site->sequence }}" class="form-control form-control-sm" style="width: 6rem" aria-label="Urutan" required></td>
            <td class="text-secondary">{{ $site->assignments_count }}</td>
            <td><div class="d-flex gap-2 justify-content-end">
              <form id="{{ $form }}" method="POST" action="{{ route('master.site.update', $site) }}">@csrf @method('PUT')<button class="btn btn-sm">Simpan</button></form>
              <form method="POST" action="{{ route('master.site.destroy', $site) }}" onsubmit="return confirm('Hapus site ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-ghost-danger" @disabled($site->assignments_count > 0)>Hapus</button></form>
            </div></td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </div>

    {{-- ===== PENGGUNA ===== --}}
    <div class="card" id="users">
      <div class="card-header"><h3 class="card-title">Pengguna ({{ $users->where('deleted', false)->count() }} aktif)</h3></div>
      <div class="card-body">
        <form method="POST" action="{{ route('master.users.store') }}" class="row g-2" autocomplete="off">
          @csrf
          <div class="col-md-3"><input name="username" class="form-control" placeholder="Nama" aria-label="Nama" maxlength="100" required></div>
          <div class="col-md-3"><input name="email" type="email" class="form-control" placeholder="Email" aria-label="Email" required></div>
          <div class="col-md-2"><select name="role_ids[]" class="form-select" aria-label="Role" required>@foreach ($roles as $role)<option value="{{ $role->id }}">{{ $role->nama }}</option>@endforeach</select></div>
          <div class="col-md-2"><input name="password" type="password" minlength="8" maxlength="72" class="form-control" placeholder="Password (min. 8)" aria-label="Password" autocomplete="new-password" required></div>
          <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
        </form>
      </div>
      <div class="table-responsive"><table class="table table-vcenter card-table">
        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Password baru</th><th>Aktif</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $user)
          @php($form = "user-{$user->id}")
          <tr>
            <td><input form="{{ $form }}" name="username" value="{{ $user->username }}" class="form-control form-control-sm" style="min-width: 9rem" aria-label="Nama" maxlength="100" required></td>
            <td><input form="{{ $form }}" name="email" type="email" value="{{ $user->email }}" class="form-control form-control-sm" style="min-width: 13rem" aria-label="Email" required></td>
            <td>
              @foreach ($roles as $role)
                <label class="form-check mb-0 text-nowrap"><input form="{{ $form }}" type="checkbox" name="role_ids[]" value="{{ $role->id }}" class="form-check-input" @checked($user->roles->contains($role))><span class="form-check-label">{{ $role->nama }}</span></label>
              @endforeach
            </td>
            <td><input form="{{ $form }}" name="password" type="password" minlength="8" maxlength="72" class="form-control form-control-sm" style="min-width: 9rem" placeholder="Kosongkan bila tetap" aria-label="Password baru" autocomplete="new-password"></td>
            <td><input form="{{ $form }}" type="checkbox" name="aktif" value="1" class="form-check-input" aria-label="Aktif {{ $user->username }}" @checked(! $user->deleted)></td>
            <td class="text-end"><form id="{{ $form }}" method="POST" action="{{ route('master.users.update', $user->id) }}">@csrf @method('PUT')<button class="btn btn-sm">Simpan</button></form></td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </div>

  </div></div></div>
</div>
@endsection
