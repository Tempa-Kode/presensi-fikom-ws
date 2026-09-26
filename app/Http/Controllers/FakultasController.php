<?php

namespace App\Http\Controllers;

use App\Models\Fakultas;
use App\Services\Siak\FakultasSyncService;
use Illuminate\Http\Request;

class FakultasController extends Controller
{
    public function index()
    {
        $data = Fakultas::query()->withCount('prodi')->orderBy('kode_fakultas')->get();

        return view('fakultas.index', compact('data'));
    }

    public function create()
    {
        return view('fakultas.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateFakultas($request);
        Fakultas::query()->create($validated);

        return redirect()->route('data.fakultas')->with('success', 'Data Fakultas berhasil disimpan.');
    }

    public function sync(FakultasSyncService $fakultasSyncService)
    {
        try {
            $result = $fakultasSyncService->sync();

            return redirect()->route('data.fakultas')->with(
                'success',
                sprintf('Sinkronisasi Fakultas berhasil: %d data baru dan %d data diperbarui.', $result['created'], $result['updated']),
            );
        } catch (\Throwable $exception) {
            return redirect()->route('data.fakultas')->with('error', 'Sinkronisasi Fakultas gagal: '.$exception->getMessage());
        }
    }

    public function edit(Fakultas $fakultas)
    {
        return view('fakultas.edit', compact('fakultas'));
    }

    public function update(Request $request, Fakultas $fakultas)
    {
        $validated = $this->validateFakultas($request, $fakultas->id);
        $fakultas->update($validated);

        return redirect()->route('data.fakultas')->with('success', 'Data Fakultas berhasil diperbarui.');
    }

    public function destroy(Fakultas $fakultas)
    {
        $fakultas->delete();

        return redirect()->route('data.fakultas')->with('success', 'Data Fakultas berhasil dihapus.');
    }

    /** @return array{kode_fakultas: string, nama_fakultas: string} */
    private function validateFakultas(Request $request, ?int $id = null): array
    {
        $suffix = $id === null ? '' : ','.$id;

        return $request->validate([
            'kode_fakultas' => 'required|string|max:10|unique:fakultas,kode_fakultas'.$suffix,
            'nama_fakultas' => 'required|string|max:255|unique:fakultas,nama_fakultas'.$suffix,
        ]);
    }
}
