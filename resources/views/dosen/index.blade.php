@extends("template")
@section("title", "Data Dosen")
@section("body")
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Data Dosen</h3>
                        <div class="card-options">
                            <form id="sync-dosen-form" action="{{ route('data.dosen.sync') }}" method="POST" class="form-inline">
                                @csrf
                                <select id="sync-fakultas-id" name="fakultas_id" class="form-control form-control-sm mr-2" required>
                                    <option value="">Pilih Fakultas</option>
                                    @foreach ($fakultas as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode_fakultas }} - {{ $item->nama_fakultas }}</option>
                                    @endforeach
                                </select>
                                <button type="button" id="sync-dosen-button" class="btn btn-sm btn-warning">Sinkron Data</button>
                            </form>
                            <a href="{{ route("data.dosen.create") }}" class="btn btn-sm btn-primary text-white">Tambah
                                Data</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="datatable table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th class="d-none d-sm-table-cell">NIDN</th>
                                    <th class="d-none d-sm-table-cell">Prodi</th>
                                    <th class="d-none d-md-table-cell">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->nama }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->nidn }}</td>
                                        <td class="d-none d-sm-table-cell">{{ $item->prodi?->nama_prodi ?? '-' }}</td>
                                        <td class="d-none d-md-table-cell">
                                            <div class="btn-group">
                                                <a href="{{ route('data.dosen.edit', $item->id) }}" class="btn btn-sm btn-primary">Edit</a>
                                                <form action="{{ route("data.dosen.delete", $item->id) }}" method="POST"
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
        document.getElementById('sync-dosen-button').addEventListener('click', function () {
            const selectFakultas = document.getElementById('sync-fakultas-id');

            if (selectFakultas.value === '') {
                Swal.fire({ icon: 'warning', title: 'Pilih Fakultas', text: 'Pilih Fakultas yang Dosennya akan disinkronkan.' });
                return;
            }

            Swal.fire({
                title: 'Apakah anda yakin untuk melakukan Sinkronisasi?',
                text: 'Data Dosen untuk ' + selectFakultas.options[selectFakultas.selectedIndex].text + ' akan diperbarui menggunakan data terbaru dari SIAK.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Sinkronkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed) {
                    mulaiSinkronisasiDosen();
                }
            });
        });

        async function mulaiSinkronisasiDosen() {
            const form = document.getElementById('sync-dosen-form');
            const tombol = document.getElementById('sync-dosen-button');

            tombol.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                    },
                    body: new FormData(form),
                });
                const payload = await response.json();

                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal memulai sinkronisasi Dosen.');
                }

                tampilkanProgresDosen(payload.status_url);
            } catch (error) {
                tombol.disabled = false;
                Swal.fire('Sinkronisasi Dosen gagal', error.message, 'error');
            }
        }

        function tampilkanProgresDosen(statusUrl) {
            Swal.fire({
                title: 'Sinkronisasi Dosen berjalan',
                html: `
                    <div class="progress mt-3">
                        <div id="dosen-sync-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
                    </div>
                    <p id="dosen-sync-progress-text" class="mt-3 mb-0">Menyiapkan data...</p>
                `,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
            });

            const interval = window.setInterval(async () => {
                try {
                    const response = await fetch(statusUrl, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const progress = await response.json();

                    if (!response.ok) {
                        throw new Error(progress.message || 'Gagal memeriksa progres sinkronisasi.');
                    }

                    const progressBar = document.getElementById('dosen-sync-progress-bar');
                    const progressText = document.getElementById('dosen-sync-progress-text');

                    if (progressBar) {
                        progressBar.style.width = `${progress.percent}%`;
                        progressBar.textContent = `${progress.percent}%`;
                    }

                    if (progressText) {
                        progressText.textContent = `${progress.processed} dari ${progress.total} data dosen diproses.`;
                    }

                    if (progress.status === 'completed') {
                        window.clearInterval(interval);
                        Swal.fire({
                            title: 'Sinkronisasi Dosen selesai',
                            text: `${progress.created} data baru ditambahkan dan ${progress.updated} data diperbarui.`,
                            icon: 'success',
                        }).then(() => window.location.reload());
                    }

                    if (progress.status === 'failed') {
                        window.clearInterval(interval);
                        Swal.fire('Sinkronisasi Dosen gagal', progress.error_message || 'Terjadi kesalahan saat memproses data.', 'error');
                        document.getElementById('sync-dosen-button').disabled = false;
                    }
                } catch (error) {
                    window.clearInterval(interval);
                    Swal.fire('Sinkronisasi Dosen gagal', error.message, 'error');
                    document.getElementById('sync-dosen-button').disabled = false;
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
