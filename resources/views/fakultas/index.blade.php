@extends('template')
@section('title', 'Data Fakultas')
@section('body')
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Data Fakultas</h3>
                        <div class="card-options">
                            <form id="sync-fakultas-form" action="{{ route('data.fakultas.sync') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="button" id="sync-fakultas-button" class="btn btn-sm btn-warning">Sinkron Data</button>
                            </form>
                            <a href="{{ route('data.fakultas.create') }}" class="btn btn-sm btn-primary text-white">Tambah Data</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="datatable table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode Fakultas</th>
                                    <th>Nama Fakultas</th>
                                    <th>Jumlah Prodi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->kode_fakultas }}</td>
                                        <td>{{ $item->nama_fakultas }}</td>
                                        <td>{{ $item->prodi_count }}</td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="{{ route('data.fakultas.edit', $item) }}" class="btn btn-sm btn-primary">Edit</a>
                                                <form action="{{ route('data.fakultas.delete', $item) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sync-fakultas-button').addEventListener('click', function () {
            Swal.fire({
                title: 'Apakah Anda yakin untuk melakukan sinkronisasi?',
                text: 'Data Fakultas akan ditambahkan atau diperbarui berdasarkan data terbaru dari SIAK.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Sinkronkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed) {
                    document.getElementById('sync-fakultas-form').submit();
                }
            });
        });

        @if (session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')) });
        @elseif (session('error'))
            Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')) });
        @endif
    </script>
@endpush
