<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Events\AntrianUpdated;

class PeriksaPasienController extends Controller
{
    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create(DaftarPoli $id)
    {
        abort_unless($id->jadwalPeriksa?->id_dokter == Auth::id(), 403);
        if ($id->periksas()->exists()) {
            return redirect()->route('periksa-pasien.index')->with('error', 'Pasien sudah diperiksa.');
        }
        $obats = Obat::where('stok', '>', 0)->orderBy('nama_obat')->get();
        return view('dokter.periksa-pasien.create', compact('obats', 'id'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_daftar_poli' => 'required|integer|exists:daftar_poli,id',
            'obat_json' => 'required|json',
            'catatan' => 'nullable|string',
            'biaya_periksa' => 'required|integer|min:0',
        ]);

        $obatIds = json_decode($validated['obat_json'], true);
        if (!is_array($obatIds) || !array_is_list($obatIds)) {
            throw ValidationException::withMessages(['obat_json' => 'Data obat tidak valid.']);
        }
        $dataObat = validator(['obat' => $obatIds], [
            'obat' => 'required|array|min:1',
            'obat.*' => 'required|integer|min:1|distinct|exists:obat,id',
        ])->validate();
        $obatIds = array_map('intval', $dataObat['obat']);

        $jadwalId = DB::transaction(function () use ($validated, $obatIds) {
            $daftarPoli = DaftarPoli::lockForUpdate()->findOrFail($validated['id_daftar_poli']);
            abort_unless($daftarPoli->jadwalPeriksa?->id_dokter == Auth::id(), 403);
            if ($daftarPoli->periksas()->exists()) {
                throw ValidationException::withMessages(['obat_json' => 'Pasien sudah diperiksa.']);
            }

            // Lock stok untuk menghindari dua pemeriksaan menghabiskan stok yang sama.
            $obats = Obat::whereIn('id', $obatIds)->orderBy('id')->lockForUpdate()->get();
            if ($obats->count() !== count($obatIds)) {
                throw ValidationException::withMessages(['obat_json' => 'Ada obat yang tidak tersedia.']);
            }
            foreach ($obats as $obat) {
                if ($obat->stok < 1) {
                    throw ValidationException::withMessages([
                        'obat_json' => 'Stok '.$obat->nama_obat.' habis. Silakan pilih obat kembali.',
                    ]);
                }
            }

            $periksa = Periksa::create([
                'id_daftar_poli' => $daftarPoli->id,
                'tgl_periksa' => now(),
                'catatan' => $validated['catatan'] ?? null,
                // Harga dihitung ulang dari database, bukan angka kiriman browser.
                'biaya_periksa' => $obats->sum('harga'),
            ]);
            foreach ($obats as $obat) {
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $obat->id,
                ]);
                $obat->decrement('stok');
            }
            return (int) $daftarPoli->id_jadwal;
        }, 3);

        // Broadcast hanya setelah transaksi pemeriksaan dan stok berhasil commit.
        $nomorSedangDilayani = DaftarPoli::where('id_jadwal', $jadwalId)
            ->whereDoesntHave('periksas')->orderBy('no_antrian')->value('no_antrian');
        try {
            AntrianUpdated::dispatch($jadwalId, $nomorSedangDilayani);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('periksa-pasien.index')
                ->with('success', 'Data periksa disimpan. Live update antrean gagal; muat ulang dashboard.');
        }

        return redirect()->route('periksa-pasien.index')->with('success', 'Data periksa berhasil disimpan.');
    }
}
