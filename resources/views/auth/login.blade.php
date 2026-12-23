@extends('layouts.base')

@section('title', 'Masuk — Live Arrangement Kaca Film')
@section('body_class', 'd-flex flex-column')

@section('body')
<div class="page page-center">
  <div class="container container-tight py-4">
    <div class="text-center mb-4">
      <span class="avatar avatar-lg bg-primary text-white"><i class="ti ti-layout-grid fs-1"></i></span>
      <h2 class="mt-3 mb-0">Live Arrangement Kaca Film</h2>
      <div class="text-secondary">Masuk sebagai Supervisor atau Manajer</div>
    </div>

    <form class="card card-md" method="POST" action="{{ url('/login') }}" autocomplete="off">
      @csrf
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label" for="email">Email</label>
          <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                 class="form-control @error('email') is-invalid @enderror" placeholder="email@perusahaan.com" />
          @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input id="password" name="password" type="password" required class="form-control" />
        </div>
        <label class="form-check mb-3">
          <input type="checkbox" name="remember" value="1" class="form-check-input" />
          <span class="form-check-label">Remember</span>
        </label>
        <button class="btn btn-primary w-100">Masuk</button>
      </div>
    </form>
  </div>
</div>
@endsection
