<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MasterController extends Controller
{
    /**
     * Daftar tim kerja. Default tahun berjalan; ?tahun=YYYY atau ?tahun=all.
     */
    public function timKerja(Request $request)
    {
        if ($response = $this->requireAbility($request, 'master:read')) {
            return $response;
        }

        $validated = $request->validate([
            'tahun' => 'nullable|string|max:10',
        ]);

        $query = DB::table('master_tim_kerja')
            ->select('id', 'nama_tim_kerja', 'nip_ketua_tim', 'tahun_kerja')
            ->orderBy('nama_tim_kerja');

        $tahun = $validated['tahun'] ?? (string) now()->year;
        if ($tahun !== 'all') {
            $query->where('tahun_kerja', $tahun);
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * Daftar project, opsional difilter ?tim_kerja_id=.
     */
    public function projects(Request $request)
    {
        if ($response = $this->requireAbility($request, 'master:read')) {
            return $response;
        }

        $validated = $request->validate([
            'tim_kerja_id' => 'nullable|integer',
        ]);

        $query = DB::table('master_project')
            ->select('id', 'tim_kerja_id', 'nama_project')
            ->orderBy('nama_project');

        if (! empty($validated['tim_kerja_id'])) {
            $query->where('tim_kerja_id', $validated['tim_kerja_id']);
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * Daftar kegiatan utama, opsional difilter ?project_id= dan/atau ?tim_kerja_id=.
     */
    public function kegiatanUtama(Request $request)
    {
        if ($response = $this->requireAbility($request, 'master:read')) {
            return $response;
        }

        $validated = $request->validate([
            'project_id' => 'nullable|integer',
            'tim_kerja_id' => 'nullable|integer',
        ]);

        $query = DB::table('master_kegiatan_utama')
            ->select('id', 'tim_kerja_id', 'project_id', 'nama_kegiatan_utama', 'weight', 'periode_awal', 'periode_akhir')
            ->orderBy('nama_kegiatan_utama');

        if (! empty($validated['project_id'])) {
            $query->where('project_id', $validated['project_id']);
        }

        if (! empty($validated['tim_kerja_id'])) {
            $query->where('tim_kerja_id', $validated['tim_kerja_id']);
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * Penugasan pemilik token: kombinasi tim/project/kegiatan utama yang
     * sah untuknya, lengkap dengan nama. Ini yang dipakai pemanggil API
     * untuk memetakan kegiatan ke master yang benar.
     * Default tahun berjalan; ?tahun=YYYY atau ?tahun=all.
     */
    public function assignments(Request $request)
    {
        if ($response = $this->requireAbility($request, 'master:read')) {
            return $response;
        }

        $validated = $request->validate([
            'tahun' => 'nullable|string|max:10',
        ]);

        $query = DB::table('master_assign_anggota')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_assign_anggota.tim_kerja_id')
            ->join('master_project', 'master_project.id', '=', 'master_assign_anggota.project_id')
            ->join('master_kegiatan_utama', 'master_kegiatan_utama.id', '=', 'master_assign_anggota.kegiatan_utama_id')
            ->where('master_assign_anggota.anggota_nip', $request->user()->nip)
            ->select(
                'master_assign_anggota.tim_kerja_id',
                'master_tim_kerja.nama_tim_kerja',
                'master_tim_kerja.tahun_kerja',
                'master_assign_anggota.project_id',
                'master_project.nama_project',
                'master_assign_anggota.kegiatan_utama_id',
                'master_kegiatan_utama.nama_kegiatan_utama'
            )
            ->orderBy('master_tim_kerja.nama_tim_kerja')
            ->orderBy('master_project.nama_project')
            ->orderBy('master_kegiatan_utama.nama_kegiatan_utama');

        $tahun = $validated['tahun'] ?? (string) now()->year;
        if ($tahun !== 'all') {
            $query->where('master_tim_kerja.tahun_kerja', $tahun);
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * Master pegawai untuk token layanan (sinkronisasi dropdown aplikasi
     * lain). Hanya token layanan ber-ability employees:read; token
     * pribadi tidak diberi daftar pegawai.
     */
    public function employees(Request $request)
    {
        $service = $request->user();

        if (! $service instanceof ApiService || ! $service->tokenCan('employees:read')) {
            return response()->json([
                'error' => 'Endpoint ini hanya untuk token layanan ber-izin employees:read',
            ], 403);
        }

        $columns = ['id', 'fullname', 'username', 'email', 'nip', 'organisasi', 'unit_kerja'];
        if (Schema::hasColumn('users', 'no_hp')) {
            $columns[] = 'no_hp';
        }

        $employees = DB::table('users')
            ->select($columns)
            ->orderBy('fullname')
            ->get()
            ->map(function ($employee) {
                if (! isset($employee->no_hp)) {
                    $employee->no_hp = null;
                }

                return $employee;
            });

        return response()->json(['data' => $employees]);
    }

    protected function requireAbility(Request $request, string $ability)
    {
        if (! $request->user()->tokenCan($ability)) {
            return response()->json([
                'error' => 'Token tidak memiliki izin ' . $ability,
            ], 403);
        }

        return null;
    }
}
