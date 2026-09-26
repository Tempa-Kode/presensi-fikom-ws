@extends('template')
@section('title', 'Edit Data Fakultas')
@section('body')
    <div class="container"><div class="row"><div class="col-12"><div class="card">
        <form action="{{ route('data.fakultas.update', $fakultas) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-header"><h3 class="card-title">Edit Data Fakultas</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <div class="row mb-3"><label class="col-sm-2 col-form-label" for="kode_fakultas">Kode Fakultas</label><div class="col-sm-10"><input class="form-control" id="kode_fakultas" name="kode_fakultas" value="{{ old('kode_fakultas', $fakultas->kode_fakultas) }}" required></div></div>
                <div class="row mb-3"><label class="col-sm-2 col-form-label" for="nama_fakultas">Nama Fakultas</label><div class="col-sm-10"><input class="form-control" id="nama_fakultas" name="nama_fakultas" value="{{ old('nama_fakultas', $fakultas->nama_fakultas) }}" required></div></div>
            </div>
            <div class="card-footer"><a href="{{ route('data.fakultas') }}" class="btn btn-link">Batal</a><button class="btn btn-primary float-right">Simpan Perubahan</button></div>
        </form>
    </div></div></div></div>
@endsection
