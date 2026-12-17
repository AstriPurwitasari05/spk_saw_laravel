<?php

namespace App\Http\Controllers;

use App\Models\AhpPerbandingan;
use App\Models\Kriteria;
use App\Services\AhpService;
use App\Services\BobotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BobotController extends Controller
{
    public function index(AhpService $ahp)
    {
        return view('bobot.index', ['ahp' => $ahp->hitung()]);
    }

    public function store(Request $request, AhpService $ahp, BobotService $bobot)
    {
        $request->validate([
            'pair'   => ['nullable', 'array'],
            'pair.*' => ['nullable', 'regex:/^(sama|[ab]:[2-9])$/'],
        ], [
            'pair.*.regex' => 'Ada pilihan perbandingan yang tidak valid. Muat ulang halaman, lalu coba lagi.',
        ]);

        $ids = Kriteria::orderBy('id')->pluck('id')->all();
        $n   = count($ids);

        DB::transaction(function () use ($request, $ids, $n) {
            AhpPerbandingan::whereIn('kriteria_a_id', $ids)->delete();

            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $pilihan = $request->input('pair.' . $ids[$i] . '-' . $ids[$j], 'sama') ?: 'sama';

                    if ($pilihan === 'sama') {
                        $skala = 1;
                        $lebih = null;
                    } else {
                        [$lebih, $skala] = explode(':', $pilihan);
                    }

                    AhpPerbandingan::create([
                        'kriteria_a_id' => $ids[$i],
                        'kriteria_b_id' => $ids[$j],
                        'skala'         => (int) $skala,
                        'lebih_penting' => $lebih,
                    ]);
                }
            }
        });

        $hasil = $ahp->hitung();
        $cr    = number_format($hasil['cr'], 4);

        if ($hasil['konsisten']) {
            $bobot->hitungUlang();

            return redirect()->route('bobot.index')
                ->with('success', "Perbandingan disimpan dan bobot AHP diterapkan ke data kriteria. CR = {$cr} (konsisten).");
        }

        return redirect()->route('bobot.index')
            ->with('warning', "Perbandingan disimpan, tetapi CR = {$cr} lebih dari 0,1 sehingga bobot belum diterapkan. Perbaiki nilai perbandingan, lalu simpan lagi.");
    }
}