<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AdminDataExport;
use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class DataExportController extends Controller
{
    public function dokterExcel() { return $this->download('dokter', 'xlsx'); }
    public function dokterPdf() { return $this->download('dokter', 'pdf'); }
    public function pasienExcel() { return $this->download('pasien', 'xlsx'); }
    public function pasienPdf() { return $this->download('pasien', 'pdf'); }
    public function obatExcel() { return $this->download('obat', 'xlsx'); }
    public function obatPdf() { return $this->download('obat', 'pdf'); }

    private function download(string $jenis, string $format)
    {
        // Pertahanan tambahan selain middleware role:admin pada route.
        abort_unless(auth()->user()?->role === 'admin', 403);

        [$headers, $rows, $widths] = $this->data($jenis);
        $title = 'Data '.ucfirst($jenis);
        $filename = 'data-'.$jenis.'-'.now()->format('Y-m-d').'.'.$format;

        if ($format === 'xlsx') {
            return Excel::download(new AdminDataExport($headers, $rows, $widths), $filename);
        }

        return Pdf::loadView('admin.exports.report', [
            'title' => $title, 'headers' => $headers, 'rows' => $rows,
            'jenis' => $jenis, 'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', $jenis === 'obat' ? 'portrait' : 'landscape')->download($filename);
    }

    private function data(string $jenis): array
    {
        if ($jenis === 'obat') {
            $rows = Obat::orderBy('nama_obat')->orderBy('id')->get()
                ->values()->map(fn ($obat, $i) => [
                    $i + 1, (string) $obat->nama_obat, (string) ($obat->kemasan ?? '-'),
                    (int) $obat->harga, (int) $obat->stok,
                ])->all();
            return [['No', 'Nama Obat', 'Kemasan', 'Harga (Rp)', 'Stok'], $rows,
                ['A'=>8, 'B'=>36, 'C'=>22, 'D'=>18, 'E'=>12]];
        }

        $query = User::where('role', $jenis)->orderBy('nama')->orderBy('id');
        if ($jenis === 'dokter') {
            $query->with('poli');
        }
        $rows = $query->get()->values()->map(function ($user, $i) use ($jenis) {
            $row = [$i + 1, (string) $user->nama, (string) $user->email,
                (string) ($user->no_ktp ?? '-'), (string) ($user->no_hp ?? '-'),
                (string) ($user->alamat ?? '-')];
            $row[] = $jenis === 'dokter' ? (string) ($user->poli?->nama_poli ?? '-')
                : (string) ($user->no_rm ?? '-');
            return $row;
        })->all();

        return [['No', 'Nama', 'Email', 'No. KTP', 'No. HP', 'Alamat',
            $jenis === 'dokter' ? 'Poli' : 'No. RM'], $rows,
            ['A'=>8, 'B'=>30, 'C'=>36, 'D'=>22, 'E'=>20, 'F'=>42, 'G'=>23]];
    }
}
