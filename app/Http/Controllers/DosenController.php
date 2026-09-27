<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Fakultas;
use App\Models\DosenSyncRun;
use App\Jobs\SyncDosenChunk;
use App\Services\Siak\DosenSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DosenController extends Controller
{
    private const SYNC_CHUNK_SIZE = 25;
    /**
     * menampilkan seluruh daftar dosen
     */
    public function index()
    {
        $data = User::with('prodi.fakultas')->where('role', 'dosen')->oldest()->get();
        $fakultas = Fakultas::orderBy('kode_fakultas')->get();
        return view('dosen.index', compact('data', 'fakultas'));
    }

    /**
     * menampilkan form untuk menambahkan data baru
     */
    public function create()
    {
        return view('dosen.create');
    }

    /**
     * menyimpan data dosen baru
     */
    public function store(Request $request)
    {
        $validasi = $request->validate([
            'nidn' => 'required|unique:users,nidn',
            'nama' => 'required|string|max:100',
            'password' => 'required|string|min:6',
            'konfirmasi_password' => 'required|same:password',
            'foto' => 'nullable|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        DB::beginTransaction();
        try {
            $validasi['role'] = 'dosen';
            $validasi['password'] = bcrypt($validasi['password']);

            if ($request->hasFile('foto')) {
                $file = $request->file('foto');
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/foto'), $filename);
                $validasi['foto'] = 'uploads/foto/' . $filename;
            }

            User::create($validasi);
            DB::commit();
            return redirect()
                ->route('data.dosen')
                ->with('success', 'Data dosen berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(
                [
                    'error' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()
                ]
            )->withInput();
        }
    }

    /**
     * Menyinkronkan Dosen aktif dari SIAK untuk Fakultas yang dipilih.
     */
    public function sync(Request $request, DosenSyncService $dosenSyncService)
    {
        $validated = $request->validate(['fakultas_id' => 'required|exists:fakultas,id']);
        $fakultas = Fakultas::findOrFail($validated['fakultas_id']);

        try {
            $dosen = $dosenSyncService->prepare($fakultas);
            $syncRun = DosenSyncRun::query()->create([
                'fakultas_id' => $fakultas->id,
                'total' => count($dosen),
            ]);

            if ($dosen === []) {
                $syncRun->update(['status' => 'completed']);
            } else {
                foreach (array_chunk($dosen, self::SYNC_CHUNK_SIZE) as $chunk) {
                    SyncDosenChunk::dispatch($syncRun->id, $chunk)->onQueue('dosen-sync');
                }
            }

            return response()->json([
                'sync_run_id' => $syncRun->id,
                'status_url' => route('data.dosen.sync.status', $syncRun),
            ], 202);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Sinkronisasi Dosen gagal: '.$th->getMessage()], 422);
        }
    }

    public function syncStatus(DosenSyncRun $syncRun)
    {
        return response()->json([
            'status' => $syncRun->status,
            'total' => $syncRun->total,
            'processed' => $syncRun->processed,
            'created' => $syncRun->created,
            'updated' => $syncRun->updated,
            'percent' => $syncRun->total === 0 ? 100 : (int) floor($syncRun->processed / $syncRun->total * 100),
            'error_message' => $syncRun->error_message,
        ]);
    }

    /**
     * maneampilkan form untuk mengedit data dosen
     */
    public function edit($id)
    {
        try {
            $data = User::where('id', $id)->firstOrFail();
            return view('dosen.edit', compact('data'));
        } catch (\Exception $e) {
            return back()->withErrors(
                [
                    'error' => 'Data tidak ditemukan: ' . $e->getMessage()
                ]
            );
        }
    }

    /**
     * mengupdate data dosen
     */
    public function update(Request $request, $id)
    {
        $validasi = $request->validate([
            'nidn' => 'required|unique:users,nidn,' . $id,
            'nama' => 'required|string|max:100',
            'password' => 'nullable|string|min:6',
            'konfirmasi_password' => 'nullable|same:password',
            'foto' => 'nullable|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        DB::beginTransaction();
        try {
            if (!empty($validasi['password'])) {
                $validasi['password'] = bcrypt($validasi['password']);
            } else {
                unset($validasi['password']);
            }
            
            $dosen = User::findOrFail($id);

            if ($request->hasFile('foto')) {
                $file = $request->file('foto');
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/foto'), $filename);
                $validasi['foto'] = 'uploads/foto/' . $filename;

                if ($dosen->foto && file_exists(public_path($dosen->foto))) {
                    unlink(public_path($dosen->foto));
                }
            }

            $dosen->update($validasi);
            DB::commit();
            return redirect()
                ->route('data.dosen')
                ->with('success', 'Data dosen berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(
                [
                    'error' => 'Terjadi kesalahan saat mengupdate data: ' . $e->getMessage()
                ]
            )->withInput();
        }
    }

    /**
     * menghapus data dosen
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $dosen = User::findOrFail($id);
            if ($dosen->foto && file_exists(public_path($dosen->foto))) {
                unlink(public_path($dosen->foto));
            }
            $dosen->delete();
            DB::commit();
            return redirect()
                ->route('data.dosen')
                ->with('success', 'Data dosen berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(
                [
                    'error' => 'Terjadi kesalahan saat menghapus data: ' . $e->getMessage()
                ]
            );
        }
    }
}
