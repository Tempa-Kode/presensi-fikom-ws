@extends("template")
@section("title", "Data Prodi")
@section("body")
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Data Prodi</h3>
                        <div class="card-options">
                            <form id="sync-prodi-form" action="{{ route('data.prodi.sync') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="button" id="sync-prodi-button" class="btn btn-sm btn-warning">Sinkron Data</button>
                            </form>
                            <a href="{{ route("data.prodi.create") }}" class="btn btn-sm btn-primary text-white">Tambah
                                Data</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="datatable table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th class="d-none d-sm-table-cell">Kode Prodi</th>
                                    <th class="d-none d-sm-table-cell">Nama Prodi</th>
                                    <th class="d-none d-sm-table-cell">Fakultas</th>
                                    <th class="d-none d-sm-table-cell">Ketua Prodi</th>
                                    <th class="d-none d-md-table-cell">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->kode_prodi }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->nama_prodi }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->fakultas?->nama_fakultas ?? '-' }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->kaprodi->nama ?? '-' }}</td>
                                        <td class="d-none d-md-table-cell">
                                            <div class="btn-group">
                                                <a href="{{ route('data.prodi.edit', $item->id) }}" class="btn btn-sm btn-primary">Edit</a>
                                                <form action="{{ route("data.prodi.delete", $item->id) }}" method="POST"
                                                    class="d-inline">
                                                    @csrf
                                                    @method("DELETE")
                                                    <button type="submit" class="btn btn-sm btn-danger"
                                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-right">
                        <div class="d-flex">
                            <a href="{{ url()->previous() }}" class="btn btn-link">Kembali</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sync-prodi-button').addEventListener('click', function () {
            Swal.fire({
                title: 'Apakah anda yakin untuk melakukan Sinkronisasi?',
                text: 'data yang lama akan dihapus dan di input ulang dengan data baru',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Sinkronkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed) {
                    document.getElementById('sync-prodi-form').submit();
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
