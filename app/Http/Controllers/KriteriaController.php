<?php

namespace App\Http\Controllers;

use App\Models\Kriteria;
use App\Services\BobotService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KriteriaController extends Controller
{
    private function aturan(?int $abaikanId = null): array
    {
        return [
            'kode' => [
                'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_\-]+$/',
                Rule::unique('kriterias', 'kode')->ignore($abaikanId),
            ],
            'nama'    => ['required', 'string', 'max:255'],
            'atribut' => ['required', 'in:biaya,keuntungan'],
        ];
    }

    private function pesan(): array
    {
        return [
            'kode.regex'  => 'Kode hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_), tanpa spasi.',
            'kode.unique' => 'Kode tersebut sudah dipakai.',
        ];
    }

    public function index()
    {
        return view('kriteria.index', ['kriterias' => Kriteria::orderBy('id')->get()]);
    }

    public function create()
    {
        return view('kriteria.form', ['kriteria' => null]);
    }

    public function store(Request $request, BobotService $bobot)
    {
        $data = $request->validate($this->aturan(), $this->pesan());

        Kriteria::create($data);
        $bobot->hitungUlang();

        return redirect()->route('kriteria.index')->with('success', 'Data kriteria berhasil ditambahkan.');
    }

    public function edit(Kriteria $kriteria)
    {
        return view('kriteria.form', compact('kriteria'));
    }

    public function update(Request $request, Kriteria $kriteria)
    {
        $data = $request->validate($this->aturan($kriteria->id), $this->pesan());

        $kriteria->update($data);

        return redirect()->route('kriteria.index')->with('success', 'Data kriteria berhasil diperbarui.');
    }

    public function destroy(Kriteria $kriteria, BobotService $bobot)
    {
        $kriteria->delete();
        $bobot->hitungUlang();

        return redirect()->route('kriteria.index')->with('success', 'Data kriteria berhasil dihapus.');
    }

    public function susunKode(Request $request)
    {
        $data = $request->validate([
            'awalan' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z_\-]+$/'],
            'lebar'  => ['nullable', 'integer', 'min:1', 'max:4'],
        ], [
            'awalan.regex' => 'Awalan hanya boleh berisi huruf, tanda hubung (-), dan garis bawah (_).',
        ]);

        Kriteria::susunUlangKode($data['awalan'], 1, (int) ($data['lebar'] ?? 1));

        return redirect()->route('kriteria.index')->with('success', 'Kode kriteria berhasil disusun ulang.');
    }
}