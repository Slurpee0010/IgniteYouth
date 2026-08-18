<?php

namespace Database\Seeders;

use App\Models\AnakPa;
use App\Models\Blesscomn;
use App\Models\Buku;
use App\Models\LaporanPa;
use App\Models\Pembimbing;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\AnakPaService;
use App\Services\LaporanPaService;
use App\Services\PembimbingService;
use Illuminate\Database\Seeder;

class PemuridanSeeder extends Seeder
{
    public function run(): void
    {
        $pembimbingService = app(PembimbingService::class);
        $anakPaService = app(AnakPaService::class);
        $laporanPaService = app(LaporanPaService::class);

        $admin = User::query()->where('email', 'adminpusat@igniteyouth.test')->first();
        $operator = User::query()->where('email', 'operator@igniteyouth.test')->first()
            ?? $admin;

        $wilayahPusat = Wilayah::query()->where('nama', 'Pusat')->firstOrFail();
        $wilayahUtara = Wilayah::query()->where('nama', 'Utara')->firstOrFail();
        $wilayahTimur = Wilayah::query()->where('nama', 'Timur')->firstOrFail();
        $wilayahBarat = Wilayah::query()->where('nama', 'Barat')->firstOrFail();
        $wilayahSelatan = Wilayah::query()->where('nama', 'Selatan')->firstOrFail();

        $bethelPusat = Blesscomn::query()->where('nama_blesscomn', 'Bethel Pusat')->firstOrFail();
        $kasihUtara = Blesscomn::query()->where('nama_blesscomn', 'Kasih Utara')->firstOrFail();
        $harapanTimur = Blesscomn::query()->where('nama_blesscomn', 'Harapan Timur')->firstOrFail();
        $imanBarat = Blesscomn::query()->where('nama_blesscomn', 'Iman Barat')->firstOrFail();
        $shalomSelatan = Blesscomn::query()->where('nama_blesscomn', 'Shalom Selatan')->firstOrFail();

        $bookOne = Buku::query()->where('id_buku', 'PDM-101')->firstOrFail();
        $bookTwo = Buku::query()->where('id_buku', 'PDM-201')->firstOrFail();
        $bookThree = Buku::query()->where('id_buku', 'PDM-301')->firstOrFail();

        $samuel = $this->firstOrCreatePembimbing($pembimbingService, [
            'nama' => 'Samuel Pratama',
            'email' => 'samuel.pratama@igniteyouth.test',
            'nomor_wa' => '081100000001',
            'wilayah_id' => $wilayahPusat->id,
            'blesscomn_id' => $bethelPusat->id,
            'buku_id' => $bookOne->id,
        ], $admin);

        $lydia = $this->firstOrCreatePembimbing($pembimbingService, [
            'nama' => 'Lydia Marpaung',
            'email' => 'lydia.marpaung@igniteyouth.test',
            'nomor_wa' => '081100000002',
            'wilayah_id' => $wilayahUtara->id,
            'blesscomn_id' => $kasihUtara->id,
            'buku_id' => $bookTwo->id,
        ], $admin);

        $ezra = $this->firstOrCreatePembimbing($pembimbingService, [
            'nama' => 'Ezra Kurniawan',
            'email' => 'ezra.kurniawan@igniteyouth.test',
            'nomor_wa' => '081100000003',
            'wilayah_id' => $wilayahTimur->id,
            'blesscomn_id' => $harapanTimur->id,
            'buku_id' => $bookThree->id,
        ], $admin);

        $maria = $this->firstOrCreatePembimbing($pembimbingService, [
            'nama' => 'Maria Paulus',
            'email' => 'maria.paulus@igniteyouth.test',
            'nomor_wa' => '081100000004',
            'wilayah_id' => $wilayahPusat->id,
            'blesscomn_id' => $bethelPusat->id,
            'parent_pembimbing_id' => $samuel->id,
            'buku_id' => $bookTwo->id,
        ], $admin);

        $ruth = $this->firstOrCreatePembimbing($pembimbingService, [
            'nama' => 'Ruth Christina',
            'email' => 'ruth.christina@igniteyouth.test',
            'nomor_wa' => '081100000005',
            'wilayah_id' => $wilayahBarat->id,
            'blesscomn_id' => $imanBarat->id,
            'buku_id' => 'lainnya',
            'buku_lainnya' => 'Modul Pendalaman Pribadi',
        ], $admin);

        $archivedMentor = $this->firstOrCreatePembimbing($pembimbingService, [
            'nama' => 'Yosef Arsip',
            'email' => 'yosef.arsip@igniteyouth.test',
            'nomor_wa' => '081100000006',
            'wilayah_id' => $wilayahSelatan->id,
            'blesscomn_id' => $shalomSelatan->id,
            'buku_id' => $bookOne->id,
        ], $admin);

        $andi = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Andi Setiawan',
            'email' => 'andi.setiawan@igniteyouth.test',
            'nomor_wa' => '082200000001',
            'wilayah_id' => $wilayahPusat->id,
            'blesscomn_id' => $bethelPusat->id,
            'pembimbing_id' => $samuel->id,
            'buku_id' => $bookOne->id,
        ], $admin);

        $beni = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Beni Salim',
            'email' => 'beni.salim@igniteyouth.test',
            'nomor_wa' => '082200000002',
            'wilayah_id' => $wilayahPusat->id,
            'blesscomn_id' => $bethelPusat->id,
            'pembimbing_id' => $samuel->id,
            'buku_id' => $bookTwo->id,
        ], $admin);

        $felix = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Felix Darmawan',
            'email' => 'felix.darmawan@igniteyouth.test',
            'nomor_wa' => '082200000003',
            'wilayah_id' => $wilayahPusat->id,
            'blesscomn_id' => $bethelPusat->id,
            'pembimbing_id' => $maria->id,
            'buku_id' => $bookTwo->id,
        ], $admin);

        $dina = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Dina Hutagalung',
            'email' => 'dina.hutagalung@igniteyouth.test',
            'nomor_wa' => '082200000004',
            'wilayah_id' => $wilayahUtara->id,
            'blesscomn_id' => $kasihUtara->id,
            'pembimbing_id' => $lydia->id,
            'buku_id' => $bookOne->id,
        ], $admin);

        $ester = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Ester Simanjuntak',
            'email' => 'ester.simanjuntak@igniteyouth.test',
            'nomor_wa' => '082200000005',
            'wilayah_id' => $wilayahUtara->id,
            'blesscomn_id' => $kasihUtara->id,
            'pembimbing_id' => $lydia->id,
            'buku_id' => $bookThree->id,
        ], $admin);

        $gina = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Gina Pangaribuan',
            'email' => 'gina.pangaribuan@igniteyouth.test',
            'nomor_wa' => '082200000006',
            'wilayah_id' => $wilayahBarat->id,
            'blesscomn_id' => $imanBarat->id,
            'pembimbing_id' => $ruth->id,
            'buku_id' => 'lainnya',
            'buku_lainnya' => 'Panduan Belajar Iman',
        ], $admin);

        $archivedChild = $this->firstOrCreateAnakPa($anakPaService, [
            'nama' => 'Nadia Arsip',
            'email' => 'nadia.arsip@igniteyouth.test',
            'nomor_wa' => '082200000007',
            'wilayah_id' => $wilayahSelatan->id,
            'blesscomn_id' => $shalomSelatan->id,
            'pembimbing_id' => $archivedMentor->id,
            'buku_id' => $bookOne->id,
        ], $admin);

        $pembimbingService->update($samuel, [
            'nama' => $samuel->nama,
            'email' => $samuel->email,
            'nomor_wa' => $samuel->nomor_wa,
            'wilayah_id' => $samuel->wilayah_id,
            'blesscomn_id' => $samuel->blesscomn_id,
            'parent_pembimbing_id' => $samuel->parent_pembimbing_id,
            'buku_id' => $samuel->buku_id,
            'anak_pa_ids' => [$andi->id, $beni->id],
        ], $admin);

        $pembimbingService->update($maria, [
            'nama' => $maria->nama,
            'email' => $maria->email,
            'nomor_wa' => $maria->nomor_wa,
            'wilayah_id' => $maria->wilayah_id,
            'blesscomn_id' => $maria->blesscomn_id,
            'parent_pembimbing_id' => $maria->parent_pembimbing_id,
            'buku_id' => $maria->buku_id,
            'anak_pa_ids' => [$felix->id],
        ], $admin);

        $pembimbingService->update($lydia, [
            'nama' => $lydia->nama,
            'email' => $lydia->email,
            'nomor_wa' => $lydia->nomor_wa,
            'wilayah_id' => $lydia->wilayah_id,
            'blesscomn_id' => $lydia->blesscomn_id,
            'parent_pembimbing_id' => $lydia->parent_pembimbing_id,
            'buku_id' => $lydia->buku_id,
            'anak_pa_ids' => [$dina->id, $ester->id],
        ], $admin);

        $pembimbingService->update($ruth, [
            'nama' => $ruth->nama,
            'email' => $ruth->email,
            'nomor_wa' => $ruth->nomor_wa,
            'wilayah_id' => $ruth->wilayah_id,
            'blesscomn_id' => $ruth->blesscomn_id,
            'parent_pembimbing_id' => $ruth->parent_pembimbing_id,
            'buku_id' => 'lainnya',
            'buku_lainnya' => $ruth->buku_lainnya,
            'anak_pa_ids' => [$gina->id],
        ], $admin);

        $entries = [
            [$samuel, $andi, $bookOne, 1, 7],
            [$samuel, $beni, $bookOne, 2, 14],
            [$samuel, $andi, $bookTwo, 3, 21],
            [$samuel, $beni, $bookTwo, 4, 35],
            [$samuel, $andi, $bookThree, 2, 48],
            [$lydia, $dina, $bookOne, 1, 12],
            [$lydia, $ester, $bookOne, 2, 40],
            [$maria, $felix, $bookTwo, 1, 8],
            [$maria, $felix, $bookTwo, 2, 15],
            [$maria, $felix, $bookTwo, 3, 22],
            [$maria, $felix, $bookThree, 1, 29],
            [$ruth, $gina, $bookThree, 1, 75],
        ];

        foreach ($entries as [$pembimbing, $anakPa, $buku, $bab, $daysAgo]) {
            $this->firstOrCreateLaporanPa($laporanPaService, [
                'wilayah_id' => $pembimbing->wilayah_id,
                'pembimbing_id' => $pembimbing->id,
                'anak_pa_id' => $anakPa->id,
                'buku_id' => $buku->id,
                'bab' => $bab,
                'tanggal_pa' => now()->subDays($daysAgo)->toDateString(),
            ], $operator);
        }

        $deletedReport = $this->firstOrCreateLaporanPa($laporanPaService, [
            'wilayah_id' => $samuel->wilayah_id,
            'pembimbing_id' => $samuel->id,
            'anak_pa_id' => $andi->id,
            'buku_id' => $bookOne->id,
            'bab' => 5,
            'tanggal_pa' => now()->subDays(5)->toDateString(),
        ], $operator);

        if (! $deletedReport->trashed()) {
            $laporanPaService->delete($deletedReport, $admin);
        }

        if (! $archivedChild->trashed()) {
            $anakPaService->delete($archivedChild, $admin);
        }

        if (! $archivedMentor->trashed()) {
            $pembimbingService->delete($archivedMentor, $admin);
        }
    }

    private function firstOrCreatePembimbing(PembimbingService $service, array $payload, ?User $actor): Pembimbing
    {
        $existing = Pembimbing::withTrashed()->where('email', $payload['email'])->first();

        if ($existing) {
            return $existing;
        }

        return $service->create($payload, $actor);
    }

    private function firstOrCreateAnakPa(AnakPaService $service, array $payload, ?User $actor): AnakPa
    {
        $existing = AnakPa::withTrashed()->where('email', $payload['email'])->first();

        if ($existing) {
            return $existing;
        }

        return $service->create($payload, $actor);
    }

    private function firstOrCreateLaporanPa(LaporanPaService $service, array $payload, ?User $actor): LaporanPa
    {
        $existing = LaporanPa::withTrashed()
            ->where('pembimbing_id', $payload['pembimbing_id'])
            ->where('anak_pa_id', $payload['anak_pa_id'])
            ->whereDate('tanggal_pa', $payload['tanggal_pa'])
            ->first();

        if ($existing) {
            return $existing;
        }

        return $service->create($payload, $actor);
    }
}
