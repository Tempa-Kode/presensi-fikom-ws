@extends("template")
@section("title", "Data Tahun Akademik")
@section("body")
    <div class="container">
        <div class="row">
            <div class="col-12">
                @if (session("success"))
                    <div class="alert alert-success" role="alert">
                        {{ session("success") }}
                    </div>
                @elseif (session("error"))
                    <div class="alert alert-danger" role="alert">
                        {{ session("error") }}
                    </div>
                @endif
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Data Tahun Akademik</h3>
                        <div class="card-options">
                            <a href="{{ route("data.tahun_akademik.create") }}"
                                class="btn btn-sm btn-primary text-white">Tambah
                                Data</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="datatable table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th class="d-none d-sm-table-cell">Kode</th>
                                    <th class="d-none d-sm-table-cell">Nama Tahun Akademik</th>
                                    <th class="d-none d-sm-table-cell">Status</th>
                                    <th class="d-none d-md-table-cell">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->kode }}</td>
                                        <td>{{ $item->nama_tahun }}</td>
                                        <td>
                                            @if ($item->is_active)
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-secondary">Tidak Aktif</span>
                                            @endif
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            <div class="btn-group">
                                                <a href="{{ route("data.tahun_akademik.edit", $item->id) }}"
                                                    class="btn btn-sm btn-primary">Edit</a>
                                                <form action="{{ route("data.tahun_akademik.delete", $item->id) }}" method="POST"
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
