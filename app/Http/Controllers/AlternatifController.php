<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlternatifController extends Controller
{
    private function aturan(?int $abaikanId = null): array
    {
        return [
            'kode' => [
                'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_\-]+$/',
                Rule::unique('alternatifs', 'kode')->ignore($abaikanId),
            ],
            'nama' => ['required', 'string', 'max:255'],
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
        return view('alternatif.index', ['alternatifs' => Alternatif::orderBy('id')->get()]);
    }

    public function create()
    {
        return view('alternatif.form', ['alternatif' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan(), $this->pesan());

        // Bila kode kosong, model membuatnya secara otomatis
        Alternatif::create($data);

        return redirect()->route('alternatif.index')->with('success', 'Data alternatif berhasil ditambahkan.');
    }

    public function edit(Alternatif $alternatif)
    {
        return view('alternatif.form', compact('alternatif'));
    }

    public function update(Request $request, Alternatif $alternatif)
    {
        $data = $request->validate($this->aturan($alternatif->id), $this->pesan());

        // Bila kode dikosongkan, model mempertahankan kode lama
        $alternatif->update($data);

        return redirect()->route('alternatif.index')->with('success', 'Data alternatif berhasil diperbarui.');
    }

    public function susunKode(Request $request)
    {
        $data = $request->validate([
            'awalan' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z_\-]+$/'],
            'lebar'  => ['nullable', 'integer', 'min:1', 'max:4'],
        ], [
            'awalan.regex' => 'Awalan hanya boleh berisi huruf, tanda hubung (-), dan garis bawah (_).',
        ]);

        Alternatif::susunUlangKode($data['awalan'], 1, (int) ($data['lebar'] ?? 1));

        return redirect()->route('alternatif.index')->with('success', 'Kode alternatif berhasil disusun ulang.');
    }

        public function hapusTerpilih(Request $request)
    {
        $ids = array_values(array_filter((array) $request->input('ids', []), 'is_numeric'));

        if (empty($ids)) {
            return redirect()->route('alternatif.index')
                ->with('warning', 'Pilih minimal satu data yang akan dihapus.');
        }

        $jumlah = Alternatif::whereIn('id', $ids)->delete();

        return redirect()->route('alternatif.index')
            ->with('success', "{$jumlah} data alternatif berhasil dihapus.");
    }

    public function hapusSemua()
    {
        $jumlah = Alternatif::count();

        Alternatif::query()->delete();

        return redirect()->route('alternatif.index')
            ->with('success', "Seluruh data alternatif ({$jumlah} data) berhasil dihapus.");
    }

    public function destroy(Alternatif $alternatif)
    {
        $alternatif->delete();

        return redirect()->route('alternatif.index')->with('success', 'Data alternatif berhasil dihapus.');
    }
}