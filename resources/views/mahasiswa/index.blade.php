@extends("template")
@section("title", "Data Mahasiswa")
@section("body")
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Data Mahasiswa</h3>
                        <div class="card-options">
                            <form id="sync-mahasiswa-form" action="{{ route('data.mahasiswa.sync') }}" method="POST" class="form-inline">
                                @csrf
                                <select id="sync-prodi-id" name="prodi_id" class="form-control form-control-sm mr-2" required>
                                    <option value="">Pilih Prodi</option>
                                    @foreach ($prodi as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode_prodi }} - {{ $item->nama_prodi }}</option>
                                    @endforeach
                                </select>
                                <button type="button" id="sync-mahasiswa-button" class="btn btn-sm btn-warning">Sinkron Data</button>
                            </form>
                            <a href="{{ route("data.mahasiswa.create") }}" class="btn btn-sm btn-primary text-white">Tambah
                                Data</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="datatable table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Prodi</th>
                                    <th class="d-none d-sm-table-cell">NPM</th>
                                    <th class="d-none d-sm-table-cell">Nama</th>
                                    <th class="d-none d-sm-table-cell">Stambuk</th>
                                    <th class="d-none d-md-table-cell">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->prodi?->nama_prodi ?? '-' }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->npm }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->nama }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->stambuk ?? "-" }}</td>
                                        <td class="d-none d-md-table-cell">
                                            <div class="btn-group">
                                                <a href="{{ route('data.mahasiswa.edit', $item->id) }}" class="btn btn-sm btn-primary">Edit</a>
                                                <form action="{{ route("data.mahasiswa.delete", $item->id) }}" method="POST"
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
        document.getElementById('sync-mahasiswa-button').addEventListener('click', async function () {
            const selectProdi = document.getElementById('sync-prodi-id');

            if (selectProdi.value === '') {
                Swal.fire({ icon: 'warning', title: 'Pilih Prodi', text: 'Pilih Prodi yang Mahasiswanya akan disinkronkan.' });
                return;
            }

            Swal.fire({
                title: 'Apakah anda yakin untuk melakukan Sinkronisasi?',
                text: 'Data Mahasiswa untuk ' + selectProdi.options[selectProdi.selectedIndex].text + ' akan diperbarui dari SIAK.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Sinkronkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(async function (result) {
                if (result.isConfirmed) {
                    await mulaiSinkronisasiMahasiswa();
                }
            });
        });

        async function mulaiSinkronisasiMahasiswa() {
            const form = document.getElementById('sync-mahasiswa-form');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: new FormData(form),
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'Gagal memulai sinkronisasi Mahasiswa.');
                }

                tampilkanProgres(result.status_url);
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
            }
        }

        function tampilkanProgres(statusUrl) {
            Swal.fire({
                title: 'Sinkronisasi Mahasiswa berjalan',
                html: '<div class="progress"><div id="sync-progress-bar" class="progress-bar" role="progressbar" style="width: 0%">0%</div></div><p id="sync-progress-text" class="mt-2 mb-0">Menunggu antrean...</p>',
                allowEscapeKey: false,
                allowOutsideClick: false,
                showConfirmButton: false,
            });

            const polling = setInterval(async function () {
                try {
                    const response = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error('Gagal membaca progres sinkronisasi.');
                    }

                    const progressBar = document.getElementById('sync-progress-bar');
                    const progressText = document.getElementById('sync-progress-text');

                    if (progressBar && progressText) {
                        progressBar.style.width = result.percent + '%';
                        progressBar.textContent = result.percent + '%';
                        progressText.textContent = result.processed + ' dari ' + result.total + ' mahasiswa diproses.';
                    }

                    if (result.status === 'completed' || result.status === 'failed') {
                        clearInterval(polling);

                        if (result.status === 'completed') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Sinkronisasi selesai',
                                text: result.created + ' mahasiswa baru dan ' + result.updated + ' mahasiswa diperbarui.',
                            }).then(function () {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Sinkronisasi gagal',
                                text: result.error_message || 'Periksa log aplikasi untuk detailnya.',
                            });
                        }
                    }
                } catch (error) {
                    clearInterval(polling);
                    Swal.fire({ icon: 'error', title: 'Gagal membaca progres', text: error.message });
                }
            }, 1500);
        }

        @if (session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')) });
        @elseif (session('error'))
            Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')) });
        @endif
    </script>
@endpush
