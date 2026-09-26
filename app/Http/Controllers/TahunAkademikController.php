<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\TahunAkademik;
use Illuminate\Support\Facades\DB;

class TahunAkademikController extends Controller
{
    /**
     * Menampilkan semua data tahun akademik.
     */
    public function index()
    {
        $data = TahunAkademik::orderByDesc('kode')->get();
        return view('tahun_akademik.index', compact('data'));
    }

    /**
     * Menampilkan form untuk membuat data tahun akademik baru.
     */
    public function create()
    {
        return view('tahun_akademik.create');
    }

    /**
     * Menyimpan data tahun akademik baru ke database.
     */
    public function store(Request $request)
    {
        $validasi = $request->validate([
            'kode' => 'required|integer|unique:tahun_akademik,kode',
            'nama_tahun' => 'required|unique:tahun_akademik,nama_tahun',
            'is_active' => 'nullable|boolean',
        ]);
        $validasi['is_active'] = $request->boolean('is_active');

        DB::beginTransaction();
        try {
            if ($validasi['is_active']) {
                TahunAkademik::query()->update(['is_active' => false]);
            }

            $tahunAkademik = TahunAkademik::create($validasi);

            if ($tahunAkademik->is_active) {
                Setting::setValue('tahun_akademik_aktif_id', $tahunAkademik->id);
            }

            DB::commit();
            return redirect()->route('data.tahun_akademik')->with('success', 'Data tahun akademik berhasil disimpan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Menampilkan form untuk mengedit data tahun akademik yang ada.
     */
    public function edit($id)
    {
        $data = TahunAkademik::findOrFail($id);
        return view('tahun_akademik.edit', compact('data'));
    }

    /**
     * Memperbarui data tahun akademik yang ada di database.
     */
    public function update(Request $request, $id)
    {
        $validasi = $request->validate([
            'kode' => 'required|integer|unique:tahun_akademik,kode,' . $id,
            'nama_tahun' => 'required|unique:tahun_akademik,nama_tahun,' . $id,
            'is_active' => 'nullable|boolean',
        ]);
        $validasi['is_active'] = $request->boolean('is_active');

        DB::beginTransaction();
        try {
            $tahunAkademik = TahunAkademik::findOrFail($id);

            if ($validasi['is_active']) {
                TahunAkademik::query()
                    ->whereKeyNot($tahunAkademik->id)
                    ->update(['is_active' => false]);
            }

            $tahunAkademik->update($validasi);

            if ($tahunAkademik->is_active) {
                Setting::setValue('tahun_akademik_aktif_id', $tahunAkademik->id);
            } elseif (Setting::activeTahunAkademikId() === (string) $tahunAkademik->id) {
                Setting::setValue('tahun_akademik_aktif_id', null);
            }

            DB::commit();
            return redirect()->route('data.tahun_akademik')->with('success', 'Data tahun akademik berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Menghapus data tahun akademik dari database.
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $tahunAkademik = TahunAkademik::findOrFail($id);
            if (Setting::activeTahunAkademikId() === (string) $tahunAkademik->id) {
                Setting::setValue('tahun_akademik_aktif_id', null);
            }
            $tahunAkademik->delete();
            DB::commit();
            return redirect()->route('data.tahun_akademik')->with('success', 'Data tahun akademik berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan saat menghapus data: ' . $e->getMessage()]);
        }
    }
}
