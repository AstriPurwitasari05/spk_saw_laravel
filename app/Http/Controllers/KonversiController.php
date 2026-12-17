<?php

namespace App\Http\Controllers;

use App\Models\Konversi;
use App\Models\Kriteria;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KonversiController extends Controller
{
    public function index()
    {
        return view('konversi.index', [
            'kriterias' => Kriteria::with('konversis')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('konversi.form', [
            'konversi'  => null,
            'kriterias' => Kriteria::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Konversi::create($this->validasi($request));

        return redirect()->route('konversi.index')->with('success', 'Data konversi berhasil ditambahkan.');
    }

    public function edit(Konversi $konversi)
    {
        return view('konversi.form', [
            'konversi'  => $konversi,
            'kriterias' => Kriteria::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Konversi $konversi)
    {
        $konversi->update($this->validasi($request, $konversi->id));

        return redirect()->route('konversi.index')->with('success', 'Data konversi berhasil diperbarui.');
    }

    public function destroy(Konversi $konversi)
    {
        $konversi->delete();

        return redirect()->route('konversi.index')->with('success', 'Data konversi berhasil dihapus.');
    }

    private function validasi(Request $request, ?int $abaikanId = null): array
    {
        $data = $request->validate([
            'kriteria_id' => 'required|exists:kriterias,id',
            'tipe'        => 'required|in:kategori,rentang',
            'label'       => 'nullable|string|max:255',
            'batas_bawah' => 'nullable|numeric',
            'batas_atas'  => 'nullable|numeric',
            'skor'        => 'required|numeric|min:0',
        ]);

        $bawah = $data['batas_bawah'] ?? null;
        $atas  = $data['batas_atas'] ?? null;

        if ($data['tipe'] === 'kategori') {
            if (blank($data['label'] ?? null)) {
                throw ValidationException::withMessages(['label' => 'Label wajib diisi untuk tipe kategori.']);
            }
            $data['batas_bawah'] = null;
            $data['batas_atas']  = null;
        } else {
            if ($bawah === null && $atas === null) {
                throw ValidationException::withMessages(['batas_bawah' => 'Isi minimal salah satu batas (bawah atau atas).']);
            }
            if ($bawah !== null && $atas !== null && (float) $bawah > (float) $atas) {
                throw ValidationException::withMessages(['batas_atas' => 'Batas atas harus lebih besar atau sama dengan batas bawah.']);
            }
        }

        // Satu kriteria hanya boleh memakai satu tipe konversi
        $tipeLain = Konversi::where('kriteria_id', $data['kriteria_id'])
            ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->value('tipe');

        if ($tipeLain && $tipeLain !== $data['tipe']) {
            throw ValidationException::withMessages([
                'tipe' => 'Kriteria ini sudah memakai tipe "' . $tipeLain . '". Gunakan tipe yang sama.',
            ]);
        }

        return $data;
    }
}