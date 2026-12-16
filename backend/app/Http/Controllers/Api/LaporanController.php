<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\LaporanPendapatanRequest;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    public function pendapatan(LaporanPendapatanRequest $request)
    {
        $validated = $request->validated();
        $baseQuery = $this->buildFilteredQuery($validated);

        $ringkasan = $this->hitungRingkasan(clone $baseQuery);
        $perJenisKendaraan = $this->hitungBreakdownJenis(clone $baseQuery);
        $perArea = $this->hitungBreakdownArea(clone $baseQuery);

        $perPage = min(
            self::MAX_PER_PAGE,
            max(1, (int) ($validated['per_page'] ?? $validated['limit'] ?? self::DEFAULT_PER_PAGE))
        );

        $transaksiKeluar = (clone $baseQuery)
            ->with(['kendaraan:id_kendaraan,plat_nomor,jenis_kendaraan', 'tarif:id_tarif,jenis_kendaraan,tarif_per_jam', 'areaParkir:id_area,nama_area', 'user:id_user,nama_lengkap'])
            ->orderByDesc('tb_transaksi.waktu_keluar')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'filter' => [
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
                'jenis_kendaraan' => $validated['jenis_kendaraan'] ?? null,
                'id_area' => $validated['id_area'] ?? null,
            ],
            'ringkasan' => $ringkasan,
            'breakdown' => [
                'per_jenis_kendaraan' => $perJenisKendaraan,
                'per_area' => $perArea,
            ],
            'data' => $transaksiKeluar->items(),
            'meta' => [
                'current_page' => $transaksiKeluar->currentPage(),
                'per_page' => $transaksiKeluar->perPage(),
                'total' => $transaksiKeluar->total(),
                'last_page' => $transaksiKeluar->lastPage(),
            ],
        ], 200);
    }

    private function buildFilteredQuery(array $filters): Builder
    {
        $query = Transaksi::query()
            ->where('tb_transaksi.status', 'keluar')
            ->whereNotNull('tb_transaksi.waktu_keluar');

        if (! empty($filters['tanggal_mulai'])) {
            $query->where('tb_transaksi.waktu_keluar', '>=', Carbon::parse($filters['tanggal_mulai'])->startOfDay());
        }

        if (! empty($filters['tanggal_selesai'])) {
            $query->where('tb_transaksi.waktu_keluar', '<=', Carbon::parse($filters['tanggal_selesai'])->endOfDay());
        }

        if (! empty($filters['id_area'])) {
            $query->where('tb_transaksi.id_area', (int) $filters['id_area']);
        }

        if (! empty($filters['jenis_kendaraan'])) {
            $jenis = strtolower(trim($filters['jenis_kendaraan']));
            $query->whereHas('kendaraan', function ($q) use ($jenis) {
                $q->whereRaw('LOWER(jenis_kendaraan) = ?', [$jenis]);
            });
        }

        return $query;
    }

    private function hitungRingkasan(Builder $query): array
    {
        $row = $query->select([
            DB::raw('COALESCE(SUM(tb_transaksi.biaya_total), 0) as total_pendapatan'),
            DB::raw('COUNT(*) as jumlah_transaksi'),
            DB::raw('COALESCE(SUM(tb_transaksi.durasi_jam), 0) as total_durasi_jam'),
        ])->first();

        return [
            'total_pendapatan' => (float) ($row->total_pendapatan ?? 0),
            'jumlah_transaksi' => (int) ($row->jumlah_transaksi ?? 0),
            'total_durasi_jam' => (int) ($row->total_durasi_jam ?? 0),
        ];
    }

    private function hitungBreakdownJenis(Builder $query)
    {
        return $query
            ->leftJoin('tb_kendaraan', 'tb_transaksi.id_kendaraan', '=', 'tb_kendaraan.id_kendaraan')
            ->select([
                DB::raw("COALESCE(NULLIF(LOWER(TRIM(tb_kendaraan.jenis_kendaraan)), ''), 'tidak diketahui') as jenis_kendaraan"),
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('COALESCE(SUM(tb_transaksi.durasi_jam), 0) as total_durasi_jam'),
                DB::raw('COALESCE(SUM(tb_transaksi.biaya_total), 0) as total_pendapatan'),
            ])
            ->groupBy(DB::raw("COALESCE(NULLIF(LOWER(TRIM(tb_kendaraan.jenis_kendaraan)), ''), 'tidak diketahui')"))
            ->get()
            ->map(fn ($row) => [
                'jenis_kendaraan' => $row->jenis_kendaraan,
                'jumlah_transaksi' => (int) $row->jumlah_transaksi,
                'total_durasi_jam' => (int) $row->total_durasi_jam,
                'total_pendapatan' => (float) $row->total_pendapatan,
            ])
            ->values();
    }

    private function hitungBreakdownArea(Builder $query)
    {
        return $query
            ->leftJoin('tb_area_parkir', 'tb_transaksi.id_area', '=', 'tb_area_parkir.id_area')
            ->select([
                DB::raw("COALESCE(NULLIF(TRIM(tb_area_parkir.nama_area), ''), 'Area Tidak Diketahui') as nama_area"),
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('COALESCE(SUM(tb_transaksi.biaya_total), 0) as total_pendapatan'),
            ])
            ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(tb_area_parkir.nama_area), ''), 'Area Tidak Diketahui')"))
            ->get()
            ->map(fn ($row) => [
                'nama_area' => $row->nama_area,
                'jumlah_transaksi' => (int) $row->jumlah_transaksi,
                'total_pendapatan' => (float) $row->total_pendapatan,
            ])
            ->values();
    }
}