<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityController extends Controller
{
    /**
     * Kegiatan milik pemilik token saja.
     * Filter: ?date=YYYY-MM-DD atau ?from=YYYY-MM-DD&to=YYYY-MM-DD,
     * ?jenis_kegiatan=UTAMA|TAMBAHAN, ?per_page=1..100 (default 20).
     */
    public function index(Request $request)
    {
        if ($response = $this->requireAbility($request, 'activities:read')) {
            return $response;
        }

        $validated = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'jenis_kegiatan' => ['nullable', Rule::in(['UTAMA', 'TAMBAHAN'])],
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = $this->activityQuery()
            ->where('daily_activity.nip', $request->user()->nip)
            ->orderByDesc('daily_activity.tgl')
            ->orderByDesc('daily_activity.id');

        if (! empty($validated['date'])) {
            $query->whereDate('daily_activity.tgl', $validated['date']);
        }

        if (! empty($validated['from'])) {
            $query->whereDate('daily_activity.tgl', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $query->whereDate('daily_activity.tgl', '<=', $validated['to']);
        }

        if (! empty($validated['jenis_kegiatan'])) {
            $query->where('daily_activity.jenis_kegiatan', $validated['jenis_kegiatan']);
        }

        return $query->paginate($validated['per_page'] ?? 20);
    }

    /**
     * Tambah kegiatan harian milik pemilik token.
     * Validasi mengikuti form web (ActivitiesController::store):
     * UTAMA wajib tim kerja + project + kegiatan utama yang relasinya
     * konsisten, TAMBAHAN tanpa master.
     *
     * Anti-dobel: kirim external_id (atau header Idempotency-Key) yang
     * unik per sumber; pengiriman ulang dengan external_id sama akan
     * mengembalikan kegiatan yang sudah ada, bukan membuat baris baru.
     */
    public function store(Request $request)
    {
        if ($response = $this->requireAbility($request, 'activities:create')) {
            return $response;
        }

        $user = $request->user();

        // Sakit/Cuti/Izin: nama kegiatan terisi otomatis dari statusnya.
        $tidakBekerja = \App\Helpers\Kehadiran::apakahTidakBekerja($request->input('wfo_wfh'));
        if ($tidakBekerja && ! trim((string) $request->input('kegiatan'))) {
            $request->merge(['kegiatan' => $request->input('wfo_wfh')]);
        }

        $validated = $request->validate([
            'wfo_wfh' => ['required', Rule::in(['WFO', 'WFH', 'WFA', 'Lembur', 'Adhoc', 'TL', 'Sakit', 'Cuti', 'Izin', 'Lainnya'])],
            'jenis_kegiatan' => ['required', Rule::in(['UTAMA', 'TAMBAHAN'])],
            'kegiatan' => 'required|string|max:1000',
            'keterangan' => 'nullable|string|max:5000',
            'tgl' => 'required|date_format:Y-m-d',
            'kuantitas' => 'nullable|numeric|min:0',
            'satuan' => 'nullable|string|max:100',
            'link' => 'nullable|url|max:2048',
            'is_done' => 'nullable|boolean',
            'tim_kerja_id' => 'nullable|integer|exists:master_tim_kerja,id',
            'project_id' => 'nullable|integer|exists:master_project,id',
            'kegiatan_utama_id' => 'nullable|integer|exists:master_kegiatan_utama,id',
            'source' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'external_id' => 'nullable|string|max:100',
        ]);

        $isUtama = $validated['jenis_kegiatan'] === 'UTAMA';

        // Sama seperti web: user id 2 dan status Sakit/Cuti/Izin boleh UTAMA tanpa master.
        if ($isUtama && $user->id != 2 && ! $tidakBekerja) {
            $missing = [];
            foreach (['tim_kerja_id', 'project_id', 'kegiatan_utama_id'] as $field) {
                if (empty($validated[$field])) {
                    $missing[$field] = ['Wajib diisi untuk kegiatan UTAMA.'];
                }
            }
            if ($missing) {
                throw ValidationException::withMessages($missing);
            }

            $this->assertMasterConsistent(
                $validated['tim_kerja_id'],
                $validated['project_id'],
                $validated['kegiatan_utama_id']
            );
        }

        $source = $validated['source'] ?? 'api';
        $externalId = $validated['external_id'] ?? $request->header('Idempotency-Key');
        $externalId = $externalId !== null ? trim((string) $externalId) : null;
        if ($externalId === '') {
            $externalId = null;
        }
        if ($externalId !== null && strlen($externalId) > 100) {
            throw ValidationException::withMessages([
                'external_id' => ['Maksimal 100 karakter.'],
            ]);
        }

        $hasSourceColumns = $this->hasSourceColumns();

        if ($externalId !== null && $hasSourceColumns) {
            $existing = Activity::where('nip', $user->nip)
                ->where('source', $source)
                ->where('external_id', $externalId)
                ->first();

            if ($existing) {
                return response()->json([
                    'data' => $this->present($existing->id),
                    'duplicate' => true,
                ], 200);
            }
        }

        $isDone = ! empty($validated['is_done']);

        $data = [
            'nip' => $user->nip,
            'wfo_wfh' => $validated['wfo_wfh'],
            'jenis_kegiatan' => $validated['jenis_kegiatan'],
            'kegiatan' => $validated['kegiatan'],
            'keterangan' => $validated['keterangan'] ?? null,
            // Kolom kuantitas NOT NULL: kosong tidak boleh membuat insert
            // gagal. Sakit/Cuti/Izin tersimpan 1 hari.
            'satuan' => ! empty($validated['satuan']) ? $validated['satuan'] : ($tidakBekerja ? 'hari' : 'kegiatan'),
            'kuantitas' => ($validated['kuantitas'] ?? null) !== null && $validated['kuantitas'] !== '' ? $validated['kuantitas'] : 1,
            'created_by' => $user->nip,
            'is_done' => $isDone ? 1 : 0,
            'tgl' => $validated['tgl'],
            'tgl_selesai' => $isDone ? now()->toDateString() : null,
            'link' => $validated['link'] ?? null,
            'berkas' => null,
            'is_reminded' => 0,
            'reminder_at' => null,
            // TAMBAHAN tidak menyimpan master, sama seperti form web.
            'tim_kerja_id' => ($isUtama && ! $tidakBekerja) ? ($validated['tim_kerja_id'] ?? null) : null,
            'project_id' => ($isUtama && ! $tidakBekerja) ? ($validated['project_id'] ?? null) : null,
            'kegiatan_utama_id' => ($isUtama && ! $tidakBekerja) ? ($validated['kegiatan_utama_id'] ?? null) : null,
        ];

        if ($hasSourceColumns) {
            $data['source'] = $source;
            $data['external_id'] = $externalId;
        }

        if (Schema::hasColumn('daily_activity', 'fungsional')) {
            $data['fungsional'] = $user->fungsional ?? null;
        }

        try {
            $activity = Activity::create($data);
        } catch (QueryException $e) {
            // Balapan dua kiriman bersamaan dengan external_id sama:
            // unique index menolak yang kedua, kembalikan yang pertama.
            if ($externalId !== null && $hasSourceColumns) {
                $existing = Activity::where('nip', $user->nip)
                    ->where('source', $source)
                    ->where('external_id', $externalId)
                    ->first();

                if ($existing) {
                    return response()->json([
                        'data' => $this->present($existing->id),
                        'duplicate' => true,
                    ], 200);
                }
            }

            throw $e;
        }

        return response()->json([
            'data' => $this->present($activity->id),
            'duplicate' => false,
        ], 201);
    }

    protected function assertMasterConsistent($timKerjaId, $projectId, $kegiatanUtamaId)
    {
        $project = DB::table('master_project')->where('id', $projectId)->first();
        if (! $project || (int) $project->tim_kerja_id !== (int) $timKerjaId) {
            throw ValidationException::withMessages([
                'project_id' => ['Project tidak berada di bawah tim kerja yang dipilih.'],
            ]);
        }

        $kegiatanUtama = DB::table('master_kegiatan_utama')->where('id', $kegiatanUtamaId)->first();
        if (! $kegiatanUtama || (int) $kegiatanUtama->project_id !== (int) $projectId) {
            throw ValidationException::withMessages([
                'kegiatan_utama_id' => ['Kegiatan utama tidak berada di bawah project yang dipilih.'],
            ]);
        }

        if (! empty($kegiatanUtama->tim_kerja_id)
            && (int) $kegiatanUtama->tim_kerja_id !== (int) $timKerjaId) {
            throw ValidationException::withMessages([
                'kegiatan_utama_id' => ['Kegiatan utama tidak berada di bawah tim kerja yang dipilih.'],
            ]);
        }
    }

    protected function activityQuery()
    {
        $columns = [
            'daily_activity.id',
            'daily_activity.nip',
            'daily_activity.tgl',
            'daily_activity.wfo_wfh',
            'daily_activity.jenis_kegiatan',
            'daily_activity.tim_kerja_id',
            'master_tim_kerja.nama_tim_kerja',
            'daily_activity.project_id',
            'master_project.nama_project',
            'daily_activity.kegiatan_utama_id',
            'master_kegiatan_utama.nama_kegiatan_utama',
            'daily_activity.kegiatan',
            'daily_activity.keterangan',
            'daily_activity.satuan',
            'daily_activity.kuantitas',
            'daily_activity.is_done',
            'daily_activity.tgl_selesai',
            'daily_activity.link',
            'daily_activity.created_at',
            'daily_activity.updated_at',
        ];

        if ($this->hasSourceColumns()) {
            $columns[] = 'daily_activity.source';
            $columns[] = 'daily_activity.external_id';
        }

        return DB::table('daily_activity')
            ->leftJoin('master_tim_kerja', 'master_tim_kerja.id', '=', 'daily_activity.tim_kerja_id')
            ->leftJoin('master_project', 'master_project.id', '=', 'daily_activity.project_id')
            ->leftJoin('master_kegiatan_utama', 'master_kegiatan_utama.id', '=', 'daily_activity.kegiatan_utama_id')
            ->select($columns);
    }

    protected function present($id)
    {
        return $this->activityQuery()->where('daily_activity.id', $id)->first();
    }

    protected function hasSourceColumns(): bool
    {
        static $result = null;

        if ($result === null) {
            $result = Schema::hasColumn('daily_activity', 'source')
                && Schema::hasColumn('daily_activity', 'external_id');
        }

        return $result;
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
