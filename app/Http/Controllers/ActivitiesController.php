<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Helpers\DateHelper;

use App\Jobs\SendWaPenugasan;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Str;
use App\Models\PublicLink;

class ActivitiesController extends Controller
{
    public function __construct()
    {
        // allow public access to the one-off public link show page
        $this->middleware('auth')->except(['publicLinkShow']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $today = Carbon::now();
        $activities = DB::table('daily_activity')->join('users', 'daily_activity.nip', 'users.nip')->whereDate('daily_activity.tgl', Carbon::today())->select('daily_activity.*', 'users.fullname')->orderBy('id', 'desc')->get();
        $act_count_today = Activity::whereDate('tgl', Carbon::today())->count();

        $yesterday = date("Y-m-d", strtotime('-1 days'));
        $act_count_yesterday = Activity::whereDate('tgl', $yesterday)->count();

        $userfill = Activity::whereDate('tgl', Carbon::today())->distinct('nip')->count();

        // Query to get the top 5 employees with the most daily activity submissions
        $topEmployees = DB::table('daily_activity')
            ->join('users', 'daily_activity.nip', '=', 'users.nip')
            ->select('users.fullname', 'daily_activity.nip', DB::raw('COUNT(*) as jumlah_kegiatan'))
            ->whereMonth('daily_activity.tgl', '=', date('m'))
            ->whereYear('daily_activity.tgl', '=', date('Y'))
            ->whereDay('daily_activity.tgl', '<=', date('d'))
            ->where('users.unit_kerja', '=', 'BPS Kota Padang Panjang')
            ->groupBy('daily_activity.nip', 'users.fullname')
            ->orderByDesc('jumlah_kegiatan')
            ->limit(5)
            ->get();

        // Convert the data to a single array containing employee data
        $topEmployeesData = $topEmployees->map(function ($employee) {
            return [
                'nama' => $employee->fullname,
                'jumlah_kegiatan' => $employee->jumlah_kegiatan
            ];
        })->toArray();

        // Convert the employee data to JSON for JavaScript usage
        $topEmployeesDataJson = json_encode($topEmployeesData);

        // Query to get the 5 employees with the least daily activity submissions for the current month
        $leastEmployees = DB::table('users')
            ->leftJoin('daily_activity', function ($join) {
                $join->on('users.nip', '=', 'daily_activity.nip')
                    ->whereMonth('daily_activity.tgl', '=', date('m'))
                    ->whereYear('daily_activity.tgl', '=', date('Y'));
            })
            ->whereNotIn('users.nip', ['197612291999011001']) // Mengecualikan pegawai tertentu
            ->where('users.unit_kerja', '=', 'BPS Kota Padang Panjang')
            ->select('users.nip', 'users.fullname', DB::raw('COALESCE(COUNT(daily_activity.id), 0) as jumlah_pengisian'))
            ->groupBy('users.nip', 'users.fullname')
            ->orderBy('jumlah_pengisian', 'asc')
            ->limit(5)
            ->get()
            ->map(function ($user) use ($today) {
                $maxWorkDaysFiltered = Carbon::createFromDate($today->format('Y'), $today->format('m'))->startOfMonth()->diffInDaysFiltered(
                    fn($date) => $date->isWeekday(), // Hanya menghitung hari Senin - Jumat
                    Carbon::today()
                ) + 1; //adjustment to the day
                $datenow = (new \DateTime())->format('Y-m-d');
                // Hari Libur dalam Senin-Jumat

                $bulan = $today->format('m');
                $tahun = $today->format('Y');

                $hariLibur = DateHelper::countWeekdayHolidaysUntilToday($bulan, $tahun);

                // Hitung hari yang sudah diisi oleh pengguna
                $filledDays = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', date('m'))
                    ->whereYear('tgl', date('Y'))
                    ->select(DB::raw('DATE(tgl) as date'))
                    ->distinct()
                    ->get()
                    ->count();

                $maxWorkDays = $maxWorkDaysFiltered - $hariLibur;

                // Menghitung hari kerja yang tidak diisi
                $user->missed_days = $maxWorkDays - $filledDays;

                return $user;
            })
            ->filter(fn($user) => $user->missed_days > 0)
            ->sortByDesc('missed_days')
            ->values();


        // dd($leastEmployees);

        // Convert the data to a single array containing employee data
        $leastEmployeesData = $leastEmployees->map(function ($employee) {
            return [
                'nama' => $employee->fullname,
                'jumlah_hari_tdk_mengisi' => $employee->missed_days
            ];
        })->toArray();

        // Convert the employee data to JSON for JavaScript usage
        $leastEmployeesDataJson = json_encode($leastEmployeesData);

        // statuspenyelesaian pekerjaan
        $record_status_penyelesaian = Activity::whereDate('tgl', Carbon::today())
            ->select('is_done', \DB::raw("COUNT('id') as count"))
            ->groupBy('is_done')
            ->get();
        $status_penyelesaian = [];
        foreach ($record_status_penyelesaian as $row) {
            $status_penyelesaian['label'][] = $row->is_done;
            $status_penyelesaian['data'][] = (int) $row->count;
        }

        $status_penyelesaian = json_encode($status_penyelesaian);

        // Query Siapa yang ulang tahun sekarang ini
        $birthdayToday = User::whereRaw('SUBSTRING(nip,5,2) = ?', [$today->format('m')])
            ->whereRaw('SUBSTRING(nip,7,2) = ?', [$today->format('d')])
            ->pluck('fullname');


        // dd($birthdayToday);
        return view(
            'dailyactivity.index',
            compact(
                'activities',
                'userfill',
                'act_count_today',
                'act_count_yesterday',
                'status_penyelesaian',
                'topEmployeesDataJson',
                'leastEmployeesDataJson',
                'birthdayToday'
            )
        )
            ->with('i');
    }

    public function allActivity()
    {
        $years = DB::table('daily_activity')
            ->select(DB::raw('YEAR(tgl) as year'))
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        return view('dailyactivity.allactivity', compact('years'));
    }

    public function allActivityData(Request $request)
    {
        $query = DB::table('daily_activity')
            ->join('users', 'daily_activity.nip', '=', 'users.nip')
            ->select('daily_activity.*', 'users.fullname');

        if ($request->filled('filter_tanggal')) {
            $query->whereDate('daily_activity.tgl', $request->input('filter_tanggal'));
        }

        if ($request->filled('filter_bulan')) {
            $query->whereMonth('daily_activity.tgl', $request->input('filter_bulan'));
        }

        if ($request->filled('filter_tahun')) {
            $query->whereYear('daily_activity.tgl', $request->input('filter_tahun'));
        }

        if ($request->filled('search_custom')) {
            $search = '%' . $request->input('search_custom') . '%';
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('users.fullname', 'like', $search)
                    ->orWhere('daily_activity.kegiatan', 'like', $search)
                    ->orWhere('daily_activity.jenis_kegiatan', 'like', $search)
                    ->orWhere('daily_activity.berkas', 'like', $search)
                    ->orWhere('daily_activity.link', 'like', $search);
            });
        }

        $recordsTotal = DB::table('daily_activity')->count();
        $recordsFiltered = $query->count();

        $columns = [
            'daily_activity.id',
            'users.fullname',
            'daily_activity.tgl',
            'daily_activity.jenis_kegiatan',
            'daily_activity.kegiatan',
            'daily_activity.is_done',
            'daily_activity.berkas',
        ];

        if ($request->has('order')) {
            $order = $request->input('order')[0];
            $orderColumn = $columns[$order['column']] ?? 'daily_activity.id';
            $orderDir = $order['dir'] === 'asc' ? 'asc' : 'desc';
            $query->orderBy($orderColumn, $orderDir);
        } else {
            $query->orderBy('daily_activity.id', 'desc');
        }

        if ($request->filled('length') && $request->input('length') != -1) {
            $query->skip($request->input('start', 0))
                ->take($request->input('length', 10));
        }

        $activities = $query->get();

        $data = $activities->map(function ($act, $index) use ($request) {
            $badge = $act->is_done == 2
                ? '<span class="badge badge-warning">Selesai?</span>'
                : '<span class="badge badge-success">Selesai</span>';

            $bukti = '<strong class="text-danger">Tidak ada!</strong>';
            if ($act->berkas != null && $act->link == null) {
                $bukti = '<strong class="text-success">Berkas</strong>';
            } elseif ($act->berkas == null && $act->link != null) {
                $bukti = '<strong class="text-success">Link</strong>';
            } elseif ($act->berkas != null && $act->link != null) {
                $bukti = '<strong class="text-success">Berkas dan Link</strong>';
            }

            $actions = '<a class="btn btn-info btn-sm mr-1" href="' . route('act.show', $act->id) . '">Show</a>';
            if ($act->nip == Auth::user()->nip || $act->created_by == Auth::user()->nip) {
                $actions .= '<a class="btn btn-primary btn-sm mr-1" href="' . route('act.edit', $act->id) . '">Edit</a>';
                $actions .= '<form action="' . route('act.destroy', $act->id) . '" method="POST" class="d-inline-block" onsubmit="return confirm(\'Apakah Anda yakin ingin menghapus data ini?\')">'
                    . csrf_field()
                    . method_field('DELETE')
                    . '<button type="submit" class="btn btn-danger btn-sm">Delete</button>'
                    . '</form>';
            }

            return [
                'no' => intval($request->input('start', 0)) + $index + 1,
                'fullname' => $act->fullname,
                'tgl' => Carbon::parse($act->tgl)->format('d-M-Y'),
                'jenis_kegiatan' => $act->jenis_kegiatan,
                'kegiatan' => strlen($act->kegiatan) > 65 ? substr($act->kegiatan, 0, 65) . '...' : $act->kegiatan,
                'progres' => $badge,
                'bukti' => $bukti,
                'actions' => $actions,
            ];
        })->toArray();

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function selftable()
    {
        $today = Carbon::today();
        $bulan = "";
        $tahun = "";
        $noProofCount = 0;

        $months = [
            ['value' => 1, 'name' => 'Januari'],
            ['value' => 2, 'name' => 'Februari'],
            ['value' => 3, 'name' => 'Maret'],
            ['value' => 4, 'name' => 'April'],
            ['value' => 5, 'name' => 'Mei'],
            ['value' => 6, 'name' => 'Juni'],
            ['value' => 7, 'name' => 'Juli'],
            ['value' => 8, 'name' => 'Agustus'],
            ['value' => 9, 'name' => 'September'],
            ['value' => 10, 'name' => 'Oktober'],
            ['value' => 11, 'name' => 'November'],
            ['value' => 12, 'name' => 'Desember']
        ];


        $years = DB::table('daily_activity')
            ->select(DB::raw('YEAR(tgl) year'))
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        // compute available quarters per year for the authenticated user
        $quartersByYear = [];
        foreach ($years as $y) {
            $q = DB::table('daily_activity')
                ->whereYear('tgl', $y->year)
                ->where('nip', Auth::user()->nip)
                ->select(DB::raw('DISTINCT QUARTER(tgl) as quarter'))
                ->pluck('quarter')
                ->toArray();
            sort($q);
            $quartersByYear[$y->year] = $q;
        }

        $missedDaysFormatted = $this->formatMissedDaysForMonthYear($today->month, $today->year);

        $activities = DB::table('daily_activity')
            ->where('daily_activity.nip', Auth::user()->nip)
            ->join('users', 'daily_activity.nip', 'users.nip')
            ->select('daily_activity.*', 'users.fullname')
            ->orderBy('id', 'desc')
            ->get();

        $noProofCount = $activities->filter(function ($act) {
            return empty($act->berkas) && empty($act->link);
        })->count();

        return view('dailyactivity.selftable', compact('activities', 'months', 'years', 'bulan', 'tahun', 'missedDaysFormatted', 'noProofCount', 'quartersByYear'))->with('i', (request()->input('page', 1) - 1) * 5);
    }

    public function filterMonthYear(Request $request)
    {
        $bulan = $request->bulan;
        $tahun = $request->tahun;
        $noProofCount = 0;

        $activities = DB::table('daily_activity')
            ->whereYear('tgl', '=', $tahun)
            ->whereMonth('tgl', '=', $bulan)
            ->where('daily_activity.nip', Auth::user()->nip)
            ->join('users', 'daily_activity.nip', 'users.nip')
            ->select('daily_activity.*', 'users.fullname')
            ->orderBy('id', 'desc')
            ->get();

        $noProofCount = $activities->filter(function ($act) {
            return empty($act->berkas) && empty($act->link);
        })->count();

        $months = [
            ['value' => 1, 'name' => 'Januari'],
            ['value' => 2, 'name' => 'Februari'],
            ['value' => 3, 'name' => 'Maret'],
            ['value' => 4, 'name' => 'April'],
            ['value' => 5, 'name' => 'Mei'],
            ['value' => 6, 'name' => 'Juni'],
            ['value' => 7, 'name' => 'Juli'],
            ['value' => 8, 'name' => 'Agustus'],
            ['value' => 9, 'name' => 'September'],
            ['value' => 10, 'name' => 'Oktober'],
            ['value' => 11, 'name' => 'November'],
            ['value' => 12, 'name' => 'Desember']
        ];

        $years = DB::table('daily_activity')
            ->select(DB::raw('YEAR(tgl) year'))
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        // compute available quarters per year for the authenticated user
        $quartersByYear = [];
        foreach ($years as $y) {
            $q = DB::table('daily_activity')
                ->whereYear('tgl', $y->year)
                ->where('nip', Auth::user()->nip)
                ->select(DB::raw('DISTINCT QUARTER(tgl) as quarter'))
                ->pluck('quarter')
                ->toArray();
            sort($q);
            $quartersByYear[$y->year] = $q;
        }

        $missedDaysFormatted = $this->formatMissedDaysForMonthYear($bulan, $tahun);

        return view('dailyactivity.selftable', compact('activities', 'months', 'years', 'bulan', 'tahun', 'missedDaysFormatted', 'noProofCount', 'quartersByYear'))->with('i', (request()->input('page', 1) - 1) * 5);
    }

    public function exportQuarter($year, $quarter)
    {
        // map quarter to start and end month
        $map = [1 => [1, 3], 2 => [4, 6], 3 => [7, 9], 4 => [10, 12]];
        if (!isset($map[$quarter])) {
            return redirect()->back()->with('error', 'Triwulan tidak valid');
        }
        [$startMonth, $endMonth] = $map[$quarter];

        return $this->exportCombinedActivities(
            $year,
            $startMonth,
            $endMonth,
            "triwulan_{$quarter}_{$year}.xlsx",
            'Data triwulan tersebut kosong'
        );
    }

    public function exportYear($year)
    {
        if (!preg_match('/^\d{4}$/', (string) $year)) {
            return redirect()->back()->with('error', 'Tahun tidak valid');
        }

        return $this->exportCombinedActivities(
            $year,
            1,
            12,
            "tahunan_{$year}.xlsx",
            'Data tahun tersebut kosong'
        );
    }

    private function exportCombinedActivities($year, $startMonth, $endMonth, $fileName, $emptyMessage)
    {
        $nip = Auth::user()->nip;

        $rows = DB::table('daily_activity')
            ->leftJoin('master_project', 'daily_activity.project_id', '=', 'master_project.id')
            ->where('daily_activity.nip', $nip)
            ->whereYear('daily_activity.tgl', $year)
            ->whereBetween(DB::raw('MONTH(daily_activity.tgl)'), [$startMonth, $endMonth])
            ->select('daily_activity.*', 'master_project.nama_project')
            ->get();

        if ($rows->isEmpty()) {
            return redirect()->back()->with('error', $emptyMessage);
        }

        // First, collect activities per project (projectText) so we can create one public link per project
        $projectActivities = [];
        foreach ($rows as $r) {
            $proj = !empty($r->nama_project) ? $r->nama_project : 'Tambahan';
            if (!isset($projectActivities[$proj]))
                $projectActivities[$proj] = [];
            $projectActivities[$proj][] = $r->id;
        }

        // aggregate by kegiatan + satuan (kept for row-level aggregation), but we'll attach project text later
        $groups = [];
        foreach ($rows as $r) {
            $kegiatanKey = trim(strip_tags((string) $r->kegiatan));
            $satuanKey = $r->satuan ?? '';
            $key = $kegiatanKey . '||' . $satuanKey;

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'projects' => [],
                    'start_date' => $r->tgl,
                    'end_date' => $r->tgl,
                    'kegiatan' => $kegiatanKey,
                    'satuan' => $satuanKey,
                    'total_kuantitas' => 0,
                    'kuantitas_is_numeric' => true,
                    'links' => [],
                    'activity_ids' => [],
                ];
            }

            // projects
            $projName = !empty($r->nama_project) ? $r->nama_project : 'Tambahan';
            $groups[$key]['projects'][] = $projName;

            // dates
            if ($r->tgl < $groups[$key]['start_date'])
                $groups[$key]['start_date'] = $r->tgl;
            if ($r->tgl > $groups[$key]['end_date'])
                $groups[$key]['end_date'] = $r->tgl;

            // kuantitas
            if (is_numeric($r->kuantitas)) {
                $groups[$key]['total_kuantitas'] += floatval($r->kuantitas);
            } else {
                $groups[$key]['kuantitas_is_numeric'] = false;
            }

            // links and berkas
            if (!empty($r->link)) {
                $groups[$key]['links'][] = trim($r->link);
            }
            if (!empty($r->berkas)) {
                $groups[$key]['links'][] = asset('bukti/' . $r->berkas);
            }
            $groups[$key]['activity_ids'][] = $r->id;
        }

        // build spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Nama Proyek');
        $sheet->setCellValue('B1', 'Tanggal Mulai');
        $sheet->setCellValue('C1', 'Tanggal Akhir');
        $sheet->setCellValue('D1', 'Kegiatan');
        $sheet->setCellValue('E1', 'Satuan');
        $sheet->setCellValue('F1', 'Target Kuantitas');
        $sheet->setCellValue('G1', 'Link/Data Dukung');

        // Create public links per project, then write rows sorted by project name
        $projectTokens = [];
        foreach ($projectActivities as $projName => $actIds) {
            // create or reuse token for this project+period+user
            $token = Str::random(12);
            $pl = PublicLink::create([
                'token' => $token,
                'title' => $projName,
                'activity_ids' => array_values(array_unique($actIds)),
                'created_by_nip' => $nip,
            ]);
            $projectTokens[$projName] = url('public-link/' . $token);
        }

        // Sort groups by project name (use first project name in the group's projects list)
        $groups = array_values($groups);
        usort($groups, function ($a, $b) {
            $pa = array_values(array_filter($a['projects']))[0] ?? 'Tambahan';
            $pb = array_values(array_filter($b['projects']))[0] ?? 'Tambahan';
            return strcmp($pa, $pb);
        });

        $rowNum = 2;
        foreach ($groups as $g) {
            $projName = array_values(array_filter($g['projects']))[0] ?? 'Tambahan';
            $projectText = $projName;
            $linksText = $projectTokens[$projName] ?? '';

            $sheet->setCellValue("A{$rowNum}", $projectText);
            $sheet->setCellValue("B{$rowNum}", Carbon::parse($g['start_date'])->format('Y-m-d'));
            $sheet->setCellValue("C{$rowNum}", Carbon::parse($g['end_date'])->format('Y-m-d'));
            $sheet->setCellValue("D{$rowNum}", $g['kegiatan']);
            $sheet->setCellValue("E{$rowNum}", $g['satuan']);
            $sheet->setCellValue("F{$rowNum}", $g['kuantitas_is_numeric'] ? $g['total_kuantitas'] : '');
            $sheet->setCellValue("G{$rowNum}", $linksText);
            $rowNum++;
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$fileName}\"");
        $writer->save('php://output');
        exit;
    }

    public function publicLinkShow($token)
    {
        $record = PublicLink::where('token', $token)->first();
        if (!$record) {
            abort(404);
        }

        $ids = $record->activity_ids ?? [];
        $activities = DB::table('daily_activity')
            ->whereIn('daily_activity.id', $ids)
            ->leftJoin('users', 'daily_activity.nip', '=', 'users.nip')
            ->select('daily_activity.*', 'users.fullname')
            ->orderBy('daily_activity.tgl', 'asc')
            ->get();

        return view('public_links.show', compact('activities', 'record'));
    }

    private function formatMissedDaysForMonthYear($bulan, $tahun)
    {
        $today = Carbon::today();
        $selectedMonth = $bulan ?: $today->month;
        $selectedYear = $tahun ?: $today->year;

        $workingDaysWithoutHolidays = DateHelper::getWorkingDaysWithoutHolidaysUntilToday($selectedMonth, $selectedYear);

        $filledDays = DB::table('daily_activity')
            ->where('nip', Auth::user()->nip)
            ->whereMonth('tgl', $selectedMonth)
            ->whereYear('tgl', $selectedYear)
            ->select(DB::raw('DATE(tgl) as date'))
            ->pluck('date')
            ->toArray();

        $missedDays = array_diff($workingDaysWithoutHolidays, $filledDays);

        return array_map(function ($date) {
            $carbonDate = Carbon::parse($date);
            return $carbonDate->isoFormat('dddd, DD MMMM YYYY');
        }, $missedDays);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $currentYear = date('Y');
        $assigntim = DB::table('master_assign_anggota')
            ->where('anggota_nip', '=', Auth::user()->nip)
            ->join('master_kegiatan_utama', 'master_assign_anggota.kegiatan_utama_id', '=', 'master_kegiatan_utama.id')
            ->join('master_project', 'master_project.id', '=', 'master_assign_anggota.project_id')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_assign_anggota.tim_kerja_id')
            ->join('users as ketua_tim', 'master_tim_kerja.nip_ketua_tim', '=', 'ketua_tim.nip')
            ->where('master_tim_kerja.tahun_kerja', $currentYear)
            ->select(
                'master_tim_kerja.nama_tim_kerja',
                'ketua_tim.fullname as nama_ketua_tim',
                'master_project.nama_project',
                'master_kegiatan_utama.nama_kegiatan_utama',
                'master_assign_anggota.*'
            )
            ->get();

        $isKetuaTimKerja = DB::table('master_tim_kerja')->where('master_tim_kerja.nip_ketua_tim', '=', Auth::user()->nip)->where('tahun_kerja', $currentYear)->select('id as tim_kerja_id', 'nama_tim_kerja')->get();

        $TimKerja = $assigntim->unique('nama_tim_kerja', 'tim_kerja_id')->pluck('tim_kerja_id', 'nama_tim_kerja', 'isKetuaTimKerja');

        return view('dailyactivity.create', compact('TimKerja'));
    }

    public function createdbyteam()
    {
        $currentYear = date('Y');
        $teammember = DB::table('master_assign_anggota')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_assign_anggota.tim_kerja_id')
            ->where('master_tim_kerja.nip_ketua_tim', '=', Auth::user()->nip)
            ->where('master_tim_kerja.tahun_kerja', $currentYear)
            ->join('users', 'users.nip', '=', 'master_assign_anggota.anggota_nip')
            ->select(
                'users.fullname',
                'users.nip'
            )
            ->get()
            ->unique('nip');

        $candidate = DB::table('users')->select('nip', 'fullname')->whereNotIn('id', [2, 14])->get();

        $TimKerja = DB::table('master_tim_kerja')->where('master_tim_kerja.nip_ketua_tim', '=', Auth::user()->nip)->where('tahun_kerja', $currentYear)->select('id as tim_kerja_id', 'nama_tim_kerja')->get();



        return view('dailyactivity.createdbyteam', compact('TimKerja', 'teammember'));
    }

    public function duplicate($id)
    {
        $activity = Activity::findOrFail($id);
        $prefill = $activity->toArray();
        unset($prefill['id'], $prefill['created_at'], $prefill['updated_at']);

        // Ambil data TimKerja sama seperti di method create()
        $currentYear = date('Y');
        $assigntim = DB::table('master_assign_anggota')
            ->where('anggota_nip', '=', Auth::user()->nip)
            ->join('master_kegiatan_utama', 'master_assign_anggota.kegiatan_utama_id', '=', 'master_kegiatan_utama.id')
            ->join('master_project', 'master_project.id', '=', 'master_assign_anggota.project_id')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_assign_anggota.tim_kerja_id')
            ->join('users as ketua_tim', 'master_tim_kerja.nip_ketua_tim', '=', 'ketua_tim.nip')
            ->where('master_tim_kerja.tahun_kerja', $currentYear)
            ->select(
                'master_tim_kerja.nama_tim_kerja',
                'ketua_tim.fullname as nama_ketua_tim',
                'master_project.nama_project',
                'master_kegiatan_utama.nama_kegiatan_utama',
                'master_assign_anggota.*'
            )
            ->get();

        $isKetuaTimKerja = DB::table('master_tim_kerja')->where('master_tim_kerja.nip_ketua_tim', '=', Auth::user()->nip)->where('tahun_kerja', $currentYear)->select('id as tim_kerja_id', 'nama_tim_kerja')->get();

        $TimKerja = $assigntim->unique('nama_tim_kerja', 'tim_kerja_id')->pluck('tim_kerja_id', 'nama_tim_kerja', 'isKetuaTimKerja');

        // Ambil data project berdasarkan tim_kerja_id dari activity
        $projects = [];
        $kegiatanUtamas = [];
        if ($activity->tim_kerja_id) {
            $projects = DB::table('master_project')
                ->join('master_assign_anggota', 'master_project.id', '=', 'master_assign_anggota.project_id')
                ->where('master_assign_anggota.tim_kerja_id', $activity->tim_kerja_id)
                ->select('master_project.id', 'master_project.nama_project')
                ->distinct()
                ->pluck('nama_project', 'id')
                ->toArray();

            // Ambil data kegiatan utama berdasarkan project_id dari activity
            if ($activity->project_id) {
                $kegiatanUtamas = DB::table('master_kegiatan_utama')
                    ->where('project_id', $activity->project_id)
                    ->select('id', 'nama_kegiatan_utama')
                    ->pluck('nama_kegiatan_utama', 'id')
                    ->toArray();
            }
        }

        // kirim ke view create sebagai $activity (dipakai untuk prefill)
        return view('dailyactivity.create', [
            'activity' => (object) $prefill,
            'isDuplicate' => true,
            'TimKerja' => $TimKerja,
            'projects' => $projects,
            'kegiatanUtamas' => $kegiatanUtamas,
        ]);

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // ============================================================
        // [GDRIVE] Variabel penampung metadata file
        // ============================================================
        $filename = null;       // nama file (untuk kolom 'berkas')
        $driveId = null;       // file ID Google Drive
        $driveUrl = null;       // URL view Google Drive
        $storage = 'local';    // 'local' | 'gdrive'

        if ($request->hasFile('berkas')) {
            $file = $request->file('berkas');
            $filename = \Carbon\Carbon::now()->format('Y-m-d H-i') . '_'
                . Auth::user()->nip . '_'
                . str_replace(' ', '', substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 25))
                . '.' . $file->getClientOriginalExtension();

            // ============================================================
            // [GDRIVE] Upload ke Drive atau lokal
            // ============================================================
            if (config('services.gdrive.enabled')) {
                $uploaded = app(\App\Services\GoogleDriveService::class)->upload(
                    $file->getRealPath(),
                    $filename,
                    $file->getMimeType(),
                    Auth::user()->fullname,      // ✅ pakai NAMA user sebagai folder
                    now()->format('Y')
                );

                if ($uploaded) {
                    $driveId = $uploaded['id'];
                    $driveUrl = $uploaded['url'];
                    $storage = 'gdrive';
                    // $filename TETAP nama file (tidak ditimpa ID)
                } else {
                    // Auto-fallback: Drive gagal → simpan lokal
                    \Log::warning('GDrive upload gagal, fallback ke lokal', [
                        'filename' => $filename,
                        'user' => Auth::user()->nip,
                    ]);
                    $file->move('bukti', $filename);
                    $storage = 'local';
                }
            } else {
                // GDrive disabled → simpan lokal seperti biasa
                $file->move('bukti', $filename);
            }
        }

        if ($request->is_done == '1') {
            $tgl_selesai = date('Y-m-d');
        } else {
            $tgl_selesai = NULL;
        }

        $tidakBekerja = \App\Helpers\Kehadiran::apakahTidakBekerja($request->wfo_wfh);

        if ($request->is_repeated == '1' || $tidakBekerja) {
            // Sakit/Cuti/Izin: isian kuantitas/satuan disembunyikan form,
            // tersimpan 1 hari. Kolom kuantitas NOT NULL di database,
            // nilai kosong membuat insert gagal (error 1048).
            $kuantitas = 1;
            $satuan = $tidakBekerja ? 'hari' : 'Hari';
        } else {
            // Kegiatan lain pun kuantitas kosong tidak boleh 500.
            $kuantitas = ($request->kuantitas === null || $request->kuantitas === '') ? 1 : $request->kuantitas;
            $satuan = trim((string) $request->satuan) !== '' ? $request->satuan : 'kegiatan';
        }

        $tglMulai = Carbon::createFromFormat('Y-m-d', $request->tgl);
        $tglendLoop = $request->tgl_akhir ? Carbon::createFromFormat('Y-m-d', $request->tgl_akhir) : $tglMulai;

        // Sakit/Cuti/Izin: nama kegiatan terisi otomatis dari statusnya.
        if ($tidakBekerja && ! trim((string) $request->kegiatan)) {
            $request->merge(['kegiatan' => $request->wfo_wfh]);
        }

        $request->validate([
            'wfo_wfh' => 'required',
            'jenis_kegiatan' => 'required',
            'kegiatan' => 'required',
            'satuan' => 'nullable',
            'kuantitas' => 'nullable',
            'tgl' => 'required',
            'tgl_akhir' => 'nullable|date|after_or_equal:tgl',
            'reminder_time' => 'nullable|date_format:H:i',
        ]);

        // Server-side: validasi kegiatan berulang (tidak berubah).
        // Sakit/Cuti/Izin berulang tidak dibatasi 3 hari (cuti bisa panjang).
        if ($request->is_repeated == '1' && ! $tidakBekerja) {
            if (!$request->tgl_akhir) {
                return back()->withErrors([
                    'tgl_akhir' => 'Tanggal akhir wajib diisi untuk kegiatan berulang.'
                ])->withInput();
            }

            $kegiatanRaw = $request->kegiatan ?? '';
            $kegiatanText = trim(strip_tags((string) $kegiatanRaw));

            try {
                $start = Carbon::parse($request->tgl)->startOfDay();
                $end = Carbon::parse($request->tgl_akhir)->startOfDay();
            } catch (\Exception $ex) {
                \Log::warning('ActivitiesController::store - tanggal parse error', ['tgl' => $request->tgl, 'tgl_akhir' => $request->tgl_akhir, 'error' => $ex->getMessage()]);
                return back()->withErrors([
                    'tgl_akhir' => 'Tanggal tidak valid.'
                ])->withInput();
            }

            $period = $start->copy();
            $jumlahHari = 0;
            while ($period->lte($end)) {
                if ($period->isWeekday()) {
                    $jumlahHari++;
                }
                $period->addDay();
            }

            $isPelatihan = mb_stripos($kegiatanText, 'pelatihan') !== false;

            \Log::info('ActivitiesController::store - repeat validation', [
                'kegiatan_raw' => $kegiatanRaw,
                'kegiatan_text' => $kegiatanText,
                'is_pelatihan' => $isPelatihan,
                'tgl' => $start->toDateString(),
                'tgl_akhir' => $end->toDateString(),
                'jumlah_hari' => $jumlahHari,
                'is_repeated' => $request->is_repeated,
            ]);

            if ($isPelatihan && $jumlahHari > 7) {
                return back()->withErrors([
                    'tgl_akhir' => 'Kegiatan berulang dengan kata "pelatihan" maksimal 7 hari.'
                ])->withInput();
            }

            if (!$isPelatihan && $jumlahHari > 3) {
                return back()->withErrors([
                    'tgl_akhir' => 'Kegiatan berulang selain "pelatihan" maksimal 3 hari.'
                ])->withInput();
            }
        }

        // ============================================================
        // [GDRIVE] 
        // ============================================================
        if (Auth::user()->id == 2 || $request->jenis_kegiatan == 'TAMBAHAN' || $tidakBekerja) {
            $data = [
                'nip' => Auth::user()->nip,
                'wfo_wfh' => $request->wfo_wfh,
                'jenis_kegiatan' => $request->jenis_kegiatan,
                'kegiatan' => $request->kegiatan,
                'keterangan' => $request->keterangan_kegiatan,
                'satuan' => $satuan,
                'kuantitas' => $kuantitas,
                'created_by' => Auth::user()->nip,
                'is_done' => $request->is_done,
                'tgl_selesai' => $tgl_selesai,
                'berkas' => $filename,
                'berkas_drive_id' => $driveId,      // ✅ BARU
                'berkas_url' => $driveUrl,           // ✅ BARU
                'berkas_storage' => $storage,        // ✅ BARU
                'link' => $request->link,
            ];
        } elseif (Auth::user()->id != 2 && $request->jenis_kegiatan == 'UTAMA') {
            $request->validate([
                'tim_kerja_id' => 'required',
                'project_id' => 'required',
                'kegiatan_utama_id' => 'required',
            ]);
            $data = [
                'nip' => Auth::user()->nip,
                'wfo_wfh' => $request->wfo_wfh,
                'jenis_kegiatan' => $request->jenis_kegiatan,
                'kegiatan' => $request->kegiatan,
                'keterangan' => $request->keterangan_kegiatan,
                'satuan' => $satuan,
                'kuantitas' => $kuantitas,
                'created_by' => Auth::user()->nip,
                'is_done' => $request->is_done,
                'tgl_selesai' => $tgl_selesai,
                'berkas' => $filename,
                'berkas_drive_id' => $driveId,      // ✅ BARU
                'berkas_url' => $driveUrl,           // ✅ BARU
                'berkas_storage' => $storage,        // ✅ BARU
                'link' => $request->link,
                'tim_kerja_id' => $request->tim_kerja_id,
                'project_id' => $request->project_id,
                'kegiatan_utama_id' => $request->kegiatan_utama_id,
                'is_reminded' => $request->enable_reminder == '1' ? 1 : 0
            ];
        }

        $insertData = [];
        $reminderTime = $request->reminder_time;

        if ($tglMulai->format('Y-m-d') == $tglendLoop->format('Y-m-d')) {
            $insertData[] = array_merge($data, [
                'tgl' => $tglMulai->format('Y-m-d'),
                'reminder_at' => ($request->enable_reminder == '1' && $reminderTime)
                    ? Carbon::createFromFormat('Y-m-d H:i', $tglMulai->format('Y-m-d') . ' ' . $reminderTime)
                    : null
            ]);
        } else {
            while ($tglMulai->format('Y-m-d') <= $tglendLoop->format('Y-m-d')) {
                if ($tglMulai->dayOfWeek != 6 && $tglMulai->dayOfWeek != 0) {
                    $insertData[] = array_merge($data, [
                        'tgl' => $tglMulai->format('Y-m-d'),
                        'reminder_at' => ($request->enable_reminder == '1' && $reminderTime)
                            ? Carbon::createFromFormat('Y-m-d H:i', $tglMulai->format('Y-m-d') . ' ' . $reminderTime)
                            : null
                    ]);
                }
                $tglMulai->addDay();
            }
        }

        $result = Activity::insert($insertData);

        return redirect()->route('act.index')->with('success', 'Kegiatan Sukses Ditambahkan!');
    }

    public function storebyteam(Request $request)
    {
        try {
            // Validasi input dengan tambahan field untuk kegiatan berulang
            $request->validate([
                'anggota_nip' => 'required|array|min:1',
                'anggota_nip.*' => 'required|exists:users,nip',
                'wfo_wfh' => 'required|in:WFO,TL,Lainnya',
                'jenis_kegiatan' => 'required|in:UTAMA,TAMBAHAN',
                'kegiatan' => 'required|string|max:255',
                'satuan' => 'required|string|max:50',
                'kuantitas' => 'required|numeric|min:1',
                'tgl' => 'required|date',
                'tgl_akhir' => 'nullable|date|after:tgl',
                'is_repeated' => 'nullable|boolean',
                'keterangan_kegiatan' => 'nullable|string',
            ]);

            // Validasi tambahan untuk jenis kegiatan UTAMA
            if ($request->jenis_kegiatan == 'UTAMA') {
                $request->validate([
                    'tim_kerja_id' => 'required|exists:master_tim_kerja,id',
                    'project_id' => 'required|exists:master_project,id',
                    'kegiatan_utama_id' => 'required|exists:master_kegiatan_utama,id',
                ]);
            }

            // Validasi kegiatan berulang
            if ($request->is_repeated == '1' && !$request->tgl_akhir) {
                return redirect()->back()
                    ->withErrors(['tgl_akhir' => 'Tanggal akhir wajib diisi untuk kegiatan berulang'])
                    ->withInput();
            }

            // Server-side: validasi tambahan untuk aturan kegiatan berulang
            if ($request->is_repeated == '1') {
                // Normalisasi nama kegiatan: hapus tag HTML dan trim
                $kegiatanRaw = $request->kegiatan ?? '';
                $kegiatanText = trim(strip_tags((string) $kegiatanRaw));

                // Gunakan parse yang lebih fleksibel
                try {
                    $start = Carbon::parse($request->tgl)->startOfDay();
                    $end = Carbon::parse($request->tgl_akhir)->startOfDay();
                } catch (\Exception $ex) {
                    \Log::warning('ActivitiesController::storebyteam - tanggal parse error', ['tgl' => $request->tgl, 'tgl_akhir' => $request->tgl_akhir, 'error' => $ex->getMessage()]);
                    return redirect()->back()->withErrors([
                        'tgl_akhir' => 'Tanggal tidak valid.'
                    ])->withInput();
                }

                // Hitung jumlah hari kerja (Senin-Jumat) yang akan disisipkan (inklusif)
                $period = $start->copy();
                $jumlahHari = 0;
                while ($period->lte($end)) {
                    if ($period->isWeekday()) {
                        $jumlahHari++;
                    }
                    $period->addDay();
                }

                $isPelatihan = mb_stripos($kegiatanText, 'pelatihan') !== false;

                // Log detail ketika validasi berulang berjalan
                \Log::info('ActivitiesController::storebyteam - repeat validation', [
                    'kegiatan_raw' => $kegiatanRaw,
                    'kegiatan_text' => $kegiatanText,
                    'is_pelatihan' => $isPelatihan,
                    'tgl' => $start->toDateString(),
                    'tgl_akhir' => $end->toDateString(),
                    'jumlah_hari' => $jumlahHari,
                    'is_repeated' => $request->is_repeated,
                ]);

                if ($isPelatihan && $jumlahHari > 7) {
                    return redirect()->back()->withErrors([
                        'tgl_akhir' => 'Kegiatan berulang dengan kata "pelatihan" maksimal 7 hari kerja.'
                    ])->withInput();
                }

                if (!$isPelatihan && $jumlahHari > 3) {
                    return redirect()->back()->withErrors([
                        'tgl_akhir' => 'Kegiatan berulang selain "pelatihan" maksimal 3 hari kerja.'
                    ])->withInput();
                }
            }

            // Generate tanggal-tanggal yang akan digunakan (exclude weekends)
            $tanggalList = $this->generateWorkingDates($request->tgl, $request->tgl_akhir, $request->is_repeated);

            // Cek duplikasi untuk setiap anggota dan setiap tanggal
            $duplicates = [];
            foreach ($request->anggota_nip as $nip) {
                foreach ($tanggalList as $tanggal) {
                    $isDuplicate = DB::table('daily_activity')
                        ->where('nip', $nip)
                        ->where('tgl', $tanggal)
                        ->where('kegiatan', $request->kegiatan)
                        ->exists();

                    if ($isDuplicate) {
                        $member = DB::table('users')
                            ->where('nip', $nip)
                            ->select('fullname')
                            ->first();

                        $duplicates[] = ($member->fullname ?? 'NIP: ' . $nip) . ' pada tanggal ' . Carbon::parse($tanggal)->format('d-m-Y');
                    }
                }
            }

            // Jika ada duplikasi, kembalikan dengan error
            if (!empty($duplicates)) {
                return redirect()->back()
                    ->withErrors(['anggota_nip' => 'Duplikasi ditemukan: ' . implode(', ', array_slice($duplicates, 0, 3)) . (count($duplicates) > 3 ? ' dan ' . (count($duplicates) - 3) . ' lainnya...' : '')])
                    ->withInput();
            }

            // Mulai transaksi database
            DB::beginTransaction();

            $successCount = 0;
            $activities = [];
            $notifications = [];

            // Proses setiap anggota yang dipilih
            foreach ($request->anggota_nip as $nip) {
                $insertData = [];

                // Buat data untuk setiap tanggal
                foreach ($tanggalList as $tanggal) {
                    $activityData = [
                        'nip' => $nip,
                        'wfo_wfh' => $request->wfo_wfh,
                        'jenis_kegiatan' => $request->jenis_kegiatan,
                        'kegiatan' => $request->kegiatan,
                        'keterangan' => $request->keterangan_kegiatan,
                        'satuan' => $request->satuan,
                        'kuantitas' => $request->kuantitas,
                        'tgl' => $tanggal,
                        'created_by' => Auth::user()->nip,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // Tambahkan field tambahan jika jenis kegiatan UTAMA
                    if ($request->jenis_kegiatan == 'UTAMA') {
                        $activityData['tim_kerja_id'] = $request->tim_kerja_id;
                        $activityData['project_id'] = $request->project_id;
                        $activityData['kegiatan_utama_id'] = $request->kegiatan_utama_id;
                    }

                    $insertData[] = $activityData;
                }

                // Bulk insert untuk semua tanggal user ini
                if (!empty($insertData)) {
                    Activity::insert($insertData);
                    $successCount += count($insertData);

                    // Siapkan data untuk notifikasi WhatsApp (sekali per user)
                    $member = DB::table('users')->where('nip', $nip)->select('fullname', 'no_hp')->first();
                    if ($member && $member->no_hp) {
                        // Ambil activity terakhir untuk link (bisa ambil yang pertama saja)
                        $latestActivity = Activity::where('nip', $nip)
                            ->where('kegiatan', $request->kegiatan)
                            ->where('created_by', Auth::user()->nip)
                            ->orderBy('id', 'desc')
                            ->first();

                        $taskLink = route('act.show', ['act' => $latestActivity->id]);
                        $timestamp = date('d-m-Y H:i:s');
                        $ketua = Auth::user()->fullname;

                        // Format tanggal untuk pesan
                        $tanggalInfo = count($tanggalList) > 1
                            ? Carbon::parse($tanggalList[0])->format('d-m-Y') . ' s.d ' . Carbon::parse(end($tanggalList))->format('d-m-Y')
                            : Carbon::parse($tanggalList[0])->format('d-m-Y');

                        $message = "*Notifikasi Penugasan dari Ketua Tim*.
    Hari berganti hari, Anda dapat tugas dari KHI.
    Tugas ini diberikan oleh {$ketua} kepada Anda untuk segera ditindaklanjuti:

    Tugas : {$request->kegiatan}
    Waktu Mulai/Selesai : {$tanggalInfo}
    Link Tugas (Klik Aja) : {$taskLink}
    -----------

    Harap memastikan bahwa tugas tersebut diselesaikan dalam jadwal yang telah diberikan dan jangan lupa berkomunikasi dengan ketua tim anda.
    Semangat, dan mari selesaikan ini dengan baik! 💪 KHI Selalu mengingatkan bahwa tugas dengan status tidak selesai akan di-exclude dari CKP reallisasi anda.

    _Pesan ini dikirimkan oleh *KHI* BPS Kota Padang Panjang Pada waktu {$timestamp} WIB_";

                        $notifications[] = [
                            'message' => $message,
                            'no_hp' => $member->no_hp,
                            'member_name' => $member->fullname
                        ];
                    }
                }
            }

            // Commit transaksi
            DB::commit();

            // Kirim notifikasi WhatsApp untuk setiap anggota (sekali per user)
            // Pacing anti-blokir: jeda 5 menit antar anggota, pesan
            // pertama langsung, lewat antrean database.
            $intervalSeconds = 300;

            foreach ($notifications as $index => $notification) {
                $delaySeconds = $index * $intervalSeconds;
                $delayTime = now()->addSeconds($delaySeconds);

                $queue = new SendWaPenugasan($notification);
                dispatch($queue->onConnection('database')->delay($delayTime));

                Log::info('WhatsApp job scheduled', [
                    'index' => $index + 1,
                    'member_name' => $notification['member_name'],
                    'delay_seconds' => $delaySeconds,
                    'scheduled_at' => $delayTime->format('Y-m-d H:i:s')
                ]);
            }

            // Log aktivitas
            Log::info('Multiple team assignments created by user: ' . Auth::user()->nip, [
                'assignments_count' => $successCount,
                'members' => $request->anggota_nip,
                'date_range' => count($tanggalList) > 1 ? $tanggalList[0] . ' to ' . end($tanggalList) : $tanggalList[0],
                'working_days' => count($tanggalList),
                'activity' => $request->kegiatan,
                'notifications_sent' => count($notifications),
                'is_repeated' => $request->is_repeated == '1'
            ]);

            $dateRangeText = count($tanggalList) > 1
                ? 'rentang ' . Carbon::parse($tanggalList[0])->format('d-m-Y') . ' s.d ' . Carbon::parse(end($tanggalList))->format('d-m-Y') . ' (' . count($tanggalList) . ' hari kerja)'
                : 'tanggal ' . Carbon::parse($tanggalList[0])->format('d-m-Y');

            // Redirect dengan pesan sukses
            return redirect()->route('act.index')
                ->with('success', "Penugasan berhasil disimpan untuk " . count($request->anggota_nip) . " anggota tim pada {$dateRangeText}! Total {$successCount} kegiatan dibuat. Notifikasi WhatsApp dijadwalkan terkirim bertahap (jeda 5 menit antar anggota) ke " . count($notifications) . " anggota.");

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollback();
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Error in storebyteam: ' . $e->getMessage(), [
                'user_id' => Auth::user()->id,
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.'])
                ->withInput();
        }
    }

    /**
     * Generate working dates (excluding weekends)
     */
    private function generateWorkingDates($startDate, $endDate = null, $isRepeated = false)
    {
        $dates = [];
        $start = Carbon::createFromFormat('Y-m-d', $startDate);

        if (!$isRepeated || !$endDate) {
            // Single date
            return [$start->format('Y-m-d')];
        }

        $end = Carbon::createFromFormat('Y-m-d', $endDate);

        // Generate working days (Monday to Friday)
        $current = $start->copy();
        while ($current->lte($end)) {
            // Check if it's a weekday (Monday = 1, Friday = 5)
            if ($current->dayOfWeek >= 1 && $current->dayOfWeek <= 5) {
                $dates[] = $current->format('Y-m-d');
            }
            $current->addDay();
        }

        return $dates;
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Activity  $activity
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $activity = DB::table('daily_activity')
            ->where('daily_activity.id', $id)
            ->leftJoin('master_kegiatan_utama', 'daily_activity.kegiatan_utama_id', '=', 'master_kegiatan_utama.id')
            ->leftJoin('master_project', 'master_project.id', '=', 'daily_activity.project_id')
            ->leftJoin('master_tim_kerja', 'master_tim_kerja.id', '=', 'daily_activity.tim_kerja_id')
            ->select(
                'master_tim_kerja.nama_tim_kerja',
                'master_project.nama_project',
                'master_kegiatan_utama.nama_kegiatan_utama',
                'daily_activity.*'
            )
            ->first();
        return view('dailyactivity.show', compact('activity'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Activity  $activity
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $activity = DB::table('daily_activity')
            ->where('daily_activity.id', $id)
            ->leftJoin('master_kegiatan_utama', 'daily_activity.kegiatan_utama_id', '=', 'master_kegiatan_utama.id')
            ->leftJoin('master_project', 'master_project.id', '=', 'daily_activity.project_id')
            ->leftJoin('master_tim_kerja', 'master_tim_kerja.id', '=', 'daily_activity.tim_kerja_id')
            ->select(
                'master_tim_kerja.nama_tim_kerja',
                'master_project.nama_project',
                'master_kegiatan_utama.nama_kegiatan_utama',
                'daily_activity.*'
            )
            ->first();
        // dd($activity);
        return view('dailyactivity.edit', compact('activity'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Activity  $activity
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $activity = Activity::findOrFail($id);

        // ============================================================
        // [GDRIVE] Simpan nilai LAMA sebelum diubah
        // ============================================================
        $oldDriveId = $activity->berkas_drive_id;
        $oldBerkas = $activity->berkas;
        $oldStorage = $activity->berkas_storage ?? 'local';

        // ============================================================
        // [GDRIVE] Nilai default = pertahankan yang lama
        // ============================================================
        $filename = $oldBerkas;
        $driveId = $oldDriveId;
        $driveUrl = $activity->berkas_url;
        $storage = $oldStorage;

        $pakaiLink = $request->filled('link');

        // ------------------------------------------------------------
        // Skenario C: user pakai LINK (tidak upload file)
        // ------------------------------------------------------------
        if ($pakaiLink) {
            $filename = null;
            $driveId = null;
            $driveUrl = null;
            $storage = 'local';

            // Hapus file lama HANYA kalau tidak dipakai record lain
            if ($oldStorage === 'gdrive' && $oldDriveId) {
                $this->hapusFileGdriveJikaTidakDipakai($oldDriveId, $activity->id);
            } elseif ($oldStorage === 'local' && $oldBerkas) {
                $this->hapusFileLokalJikaTidakDipakai($oldBerkas, $activity->id);
            }
        }
        // ------------------------------------------------------------
        // Skenario A: user upload file BARU
        // ------------------------------------------------------------
        elseif ($request->hasFile('berkas')) {
            $file = $request->file('berkas');
            $newFilename = \Carbon\Carbon::now()->format('Y-m-d H-i') . '_'
                . Auth::user()->nip . '_'
                . str_replace(' ', '', substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 25))
                . '.' . $file->getClientOriginalExtension();

            if (config('services.gdrive.enabled')) {
                $uploaded = app(\App\Services\GoogleDriveService::class)->upload(
                    $file->getRealPath(),
                    $newFilename,
                    $file->getMimeType(),
                    Auth::user()->fullname ?: 'User_' . Auth::user()->nip,
                    now()->format('Y')
                );

                if ($uploaded) {
                    $filename = $newFilename;
                    $driveId = $uploaded['id'];
                    $driveUrl = $uploaded['url'];
                    $storage = 'gdrive';

                    // Hapus file lama HANYA kalau tidak dipakai record lain
                    if ($oldStorage === 'gdrive' && $oldDriveId && $oldDriveId !== $driveId) {
                        $this->hapusFileGdriveJikaTidakDipakai($oldDriveId, $activity->id);
                    } elseif ($oldStorage === 'local' && $oldBerkas) {
                        $this->hapusFileLokalJikaTidakDipakai($oldBerkas, $activity->id);
                    }
                } else {
                    // Fallback lokal
                    \Log::warning('GDrive update gagal, fallback ke lokal', ['filename' => $newFilename]);
                    $file->move('bukti', $newFilename);
                    $filename = $newFilename;
                    $driveId = null;
                    $driveUrl = null;
                    $storage = 'local';
                }
            } else {
                // Lokal biasa
                $file->move('bukti', $newFilename);

                // Hapus file lokal lama kalau tidak dipakai record lain
                if ($oldStorage === 'local' && $oldBerkas && $oldBerkas !== $newFilename) {
                    $this->hapusFileLokalJikaTidakDipakai($oldBerkas, $activity->id);
                }

                $filename = $newFilename;
                $driveId = null;
                $driveUrl = null;
                $storage = 'local';
            }
        }
        // ------------------------------------------------------------
        // Skenario B: tidak upload & tidak isi link → pertahankan lama
        // ------------------------------------------------------------

        // ============================================================
        // Validasi (sama seperti store)
        // ============================================================
        $request->validate([
            'wfo_wfh' => 'required',
            'jenis_kegiatan' => 'required',
            'kegiatan' => 'required',
            'satuan' => 'nullable',
            'kuantitas' => 'nullable',
            'tgl' => 'required',
            'tgl_akhir' => 'nullable|date|after_or_equal:tgl',
            'reminder_time' => 'nullable|date_format:H:i',
        ]);

        // ============================================================
        // Status selesai & kuantitas
        // ============================================================
        $tgl_selesai = $request->is_done == '1' ? date('Y-m-d') : null;

        $tidakBekerjaUpdate = \App\Helpers\Kehadiran::apakahTidakBekerja($request->wfo_wfh);
        if ($request->is_repeated == '1' || $tidakBekerjaUpdate) {
            $kuantitas = 1;
            $satuan = $tidakBekerjaUpdate ? 'hari' : 'Hari';
        } else {
            $kuantitas = ($request->kuantitas === null || $request->kuantitas === '') ? 1 : $request->kuantitas;
            $satuan = trim((string) $request->satuan) !== '' ? $request->satuan : 'kegiatan';
        }

        // ============================================================
        // Susun data update — HANYA record ini (id = $id)
        // ============================================================
        $data = [
            'nip' => Auth::user()->nip,
            'wfo_wfh' => $request->wfo_wfh,
            'jenis_kegiatan' => $request->jenis_kegiatan,
            'kegiatan' => $request->kegiatan,
            'keterangan' => $request->keterangan_kegiatan,
            'satuan' => $satuan,
            'kuantitas' => $kuantitas,
            'created_by' => Auth::user()->nip,
            'is_done' => $request->is_done,
            'tgl_selesai' => $tgl_selesai,
            'tgl' => $request->tgl,
            'berkas' => $filename,
            'berkas_drive_id' => $driveId,
            'berkas_url' => $driveUrl,
            'berkas_storage' => $storage,
            'link' => $request->link,
        ];

        // Field kondisional untuk UTAMA
        if (Auth::user()->id != 2 && $request->jenis_kegiatan == 'UTAMA') {
            $data['tim_kerja_id'] = $request->tim_kerja_id;
            $data['project_id'] = $request->project_id;
            $data['kegiatan_utama_id'] = $request->kegiatan_utama_id;
            $data['is_reminded'] = $request->enable_reminder == '1' ? 1 : 0;
        }

        // Reminder
        $reminderTime = $request->reminder_time;
        $data['reminder_at'] = ($request->enable_reminder == '1' && $reminderTime)
            ? \Carbon\Carbon::createFromFormat('Y-m-d H:i', $request->tgl . ' ' . $reminderTime)
            : null;

        // ============================================================
        // Update — HANYA record ini
        // ============================================================
        $activity->update($data);

        return redirect()->route('act.index')->with('success', 'Kegiatan berhasil diupdate!');
    }

    // ============================================================
// Helper: hapus file Drive kalau tidak dipakai record lain
// ============================================================
    private function hapusFileGdriveJikaTidakDipakai(string $driveId, int $excludeActivityId): void
    {
        $masihDipakai = Activity::where('berkas_drive_id', $driveId)
            ->where('id', '!=', $excludeActivityId)
            ->exists();

        if ($masihDipakai) {
            \Log::info('GDrive file masih dipakai record lain, tidak dihapus', [
                'drive_id' => $driveId,
            ]);
            return;
        }

        try {
            app(\App\Services\GoogleDriveService::class)->delete($driveId);
        } catch (\Throwable $e) {
            \Log::warning('GDrive delete lama gagal', [
                'drive_id' => $driveId,
                'msg' => $e->getMessage(),
            ]);
        }
    }

    // ============================================================
    // Helper: hapus file lokal kalau tidak dipakai record lain
    // ============================================================
    private function hapusFileLokalJikaTidakDipakai(string $berkas, int $excludeActivityId): void
    {
        $masihDipakai = Activity::where('berkas', $berkas)
            ->where('berkas_storage', 'local')
            ->where('id', '!=', $excludeActivityId)
            ->exists();

        if ($masihDipakai) {
            return;
        }

        $path = public_path('bukti/' . $berkas);
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Activity  $activity
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $activity = Activity::findOrFail($id);

        // ============================================================
        // 1. Hapus file Drive — HANYA kalau tidak dipakai record lain
        // ============================================================
        if ($activity->berkas_storage === 'gdrive' && $activity->berkas_drive_id) {
            // cek apakah masih ada record lain yang refer ke file yang sama
            $masihDipakai = Activity::where('berkas_drive_id', $activity->berkas_drive_id)
                ->where('id', '!=', $activity->id)
                ->exists();

            if (!$masihDipakai) {
                try {
                    app(\App\Services\GoogleDriveService::class)->delete($activity->berkas_drive_id);
                } catch (\Throwable $e) {
                    \Log::warning('GDrive delete gagal saat destroy', [
                        'activity_id' => $activity->id,
                        'file_id' => $activity->berkas_drive_id,
                        'msg' => $e->getMessage(),
                    ]);
                }
            }
        }
        // ============================================================
        // 2. Hapus file lokal — HANYA kalau tidak dipakai record lain
        // ============================================================
        elseif ($activity->berkas_storage === 'local' && $activity->berkas) {
            $masihDipakai = Activity::where('berkas', $activity->berkas)
                ->where('berkas_storage', 'local')
                ->where('id', '!=', $activity->id)
                ->exists();

            if (!$masihDipakai) {
                $path = public_path('bukti/' . $activity->berkas);
                if (file_exists($path)) {
                    @unlink($path);
                }
            }
        }

        // ============================================================
        // 3. Hapus record dari DB
        // ============================================================
        $activity->delete();

        return redirect()->route('act.index')->with('success', 'Kegiatan berhasil dihapus.');
    }
    public function delete(string $fileId): bool
    {
        try {
            $response = Http::timeout(30)->asJson()->post(config('services.gdrive.url'), [
                'action' => 'delete',
                'token' => config('services.gdrive.token'),
                'file_id' => $fileId,
            ]);

            return ($response->json()['success'] ?? false) === true;
        } catch (\Throwable $e) {
            Log::error('GDrive delete exception', ['id' => $fileId, 'msg' => $e->getMessage()]);
            return false;
        }
    }

    public function monitoring()
    {
        $bulan = date('m');
        $tahun = date('Y');

        $months = [
            ['value' => 1, 'name' => 'Januari'],
            ['value' => 2, 'name' => 'Februari'],
            ['value' => 3, 'name' => 'Maret'],
            ['value' => 4, 'name' => 'April'],
            ['value' => 5, 'name' => 'Mei'],
            ['value' => 6, 'name' => 'Juni'],
            ['value' => 7, 'name' => 'Juli'],
            ['value' => 8, 'name' => 'Agustus'],
            ['value' => 9, 'name' => 'September'],
            ['value' => 10, 'name' => 'Oktober'],
            ['value' => 11, 'name' => 'November'],
            ['value' => 12, 'name' => 'Desember']
        ];

        $years = DB::table('daily_activity')
            ->select(DB::raw('YEAR(tgl) year'))
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        $today = Carbon::today();
        $datenow = $today->format('Y-m-d');

        $holidayDates = DateHelper::getWeekdayHolidaysUntilToday($bulan, $tahun);

        // Ambil seluruh pegawai aktif (tanpa dua NIP tertentu)
        $rankTodayEmployees = DB::table('users')
            ->leftJoin('daily_activity', function ($join) {
                $join->on('users.nip', '=', 'daily_activity.nip')
                    ->whereMonth('daily_activity.tgl', '=', date('m'))
                    ->whereYear('daily_activity.tgl', '=', date('Y'));
            })
            ->whereNotIn('users.nip', ['196701201993031001'])
            ->where('users.unit_kerja', '=', 'BPS Kota Padang Panjang')
            ->select('users.nip', 'users.fullname', DB::raw('COALESCE(COUNT(daily_activity.id), 0) as jumlah_pengisian'))
            ->groupBy('users.nip', 'users.fullname')
            ->orderBy('jumlah_pengisian', 'desc')
            ->get()
            ->map(function ($user) use ($bulan, $tahun, $holidayDates, $datenow) {
                // Hitung semua hari kerja (weekday) dari awal bulan sampai hari ini
                $allWorkingDays = [];
                $startOfMonth = Carbon::createFromDate($tahun, $bulan)->startOfMonth();
                $endOfMonth = Carbon::today();
                while ($startOfMonth <= $endOfMonth) {
                    if ($startOfMonth->isWeekday()) {
                        $allWorkingDays[] = $startOfMonth->format('Y-m-d');
                    }
                    $startOfMonth->addDay();
                }

                // Kurangi hari libur dari daftar hari kerja
                $workingDaysWithoutHolidays = array_diff($allWorkingDays, $holidayDates);
                $maxWorkDays = count($workingDaysWithoutHolidays);

                // Ambil daftar hari yang diisi user
                $filledDays = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->select(DB::raw('DATE(tgl) as date'))
                    ->pluck('date')
                    ->toArray();

                // Hitung hari kerja yang belum diisi
                $missedDays = array_diff($workingDaysWithoutHolidays, $filledDays);
                $filledDayCount = count($filledDays);

                // Skor pengisian (maks 50)
                $filledDaysScore = ($maxWorkDays > 0) ? (($filledDayCount / $maxWorkDays) * 50) : 0;

                // Hitung total aktivitas
                $totalActivities = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->count();

                $maxActivities = DB::table('daily_activity')
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->select(DB::raw('COUNT(id) as activity_count'))
                    ->groupBy('nip')
                    ->orderByDesc('activity_count')
                    ->limit(1)
                    ->value('activity_count') ?? 1;

                $activityScore = ($totalActivities / $maxActivities) * 50;

                $user->missed_days = count($missedDays);
                $user->filled_days = $filledDayCount;
                $user->score = $filledDaysScore + $activityScore;
                $user->filledDaysScore = $filledDaysScore;
                $user->maxWorkDays = $maxWorkDays;

                return $user;
            })
            ->sortByDesc('score')
            ->values();

        $trenKerajinan = $this->trenKerajinan($bulan, $tahun);
        $grafikMonitoring = $this->grafikMonitoring($bulan, $tahun);

        return view('dailyactivity.monitoring', compact('rankTodayEmployees', 'months', 'years', 'bulan', 'tahun', 'trenKerajinan', 'grafikMonitoring'))
            ->with('i', (request()->input('page', 1) - 1) * 5);
    }


    /**
     * Tren kerajinan pengisian KHI 12 bulan terakhir sampai bulan
     * terpilih: rata-rata persentase keaktifan pegawai per bulan.
     * Pegawai yang dihitung dan hari kerja (Senin-Jumat dikurangi
     * hari libur terdaftar) sama seperti laporan bulanan pimpinan.
     * Bulan berjalan dihitung sampai hari ini; bulan yang belum
     * berjalan nilainya null supaya garis grafik berhenti.
     */
    private function trenKerajinan($bulan, $tahun)
    {
        $akhir = Carbon::createFromDate((int) $tahun, (int) $bulan, 1)->startOfMonth();
        $awal = $akhir->copy()->subMonths(11);
        $hariIni = Carbon::today();

        $pegawai = User::whereNotIn('id', [2, 12, 26, 28, 29, 30])->pluck('nip');
        $jumlahPegawai = $pegawai->count();

        // Hari libur terdaftar dalam rentang tren, sekali query.
        $libur = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('holidays')) {
            $libur = DB::table('holidays')
                ->whereBetween('tanggal', [$awal->format('Y-m-d'), $akhir->copy()->endOfMonth()->format('Y-m-d')])
                ->pluck('tanggal')
                ->map(fn ($t) => Carbon::parse($t)->format('Y-m-d'))
                ->flip()
                ->all();
        }

        // Tanggal unik terisi per pegawai per bulan, sekali query.
        $terisi = [];
        if ($jumlahPegawai > 0) {
            $baris = DB::table('daily_activity')
                ->whereIn('nip', $pegawai)
                ->whereBetween('tgl', [$awal->format('Y-m-d'), $akhir->copy()->endOfMonth()->format('Y-m-d')])
                ->select('nip', DB::raw('DATE(tgl) as tanggal'))
                ->distinct()
                ->get();
            foreach ($baris as $b) {
                $kunciBulan = substr($b->tanggal, 0, 7);
                $terisi[$kunciBulan][$b->nip] = ($terisi[$kunciBulan][$b->nip] ?? 0) + 1;
            }
        }

        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $label = [];
        $nilai = [];
        $cursor = $awal->copy();
        for ($i = 0; $i < 12; $i++) {
            $label[] = $namaBulan[$cursor->month - 1] . ' ' . $cursor->year;

            if ($cursor->gt($hariIni->copy()->startOfMonth()) || $jumlahPegawai === 0) {
                $nilai[] = null;
                $cursor->addMonth();
                continue;
            }

            $batas = $cursor->isSameMonth($hariIni) ? $hariIni : $cursor->copy()->endOfMonth();
            $hariKerja = 0;
            for ($d = $cursor->copy()->startOfMonth(); $d->lte($batas); $d->addDay()) {
                if ($d->isWeekday() && ! isset($libur[$d->format('Y-m-d')])) {
                    $hariKerja++;
                }
            }

            if ($hariKerja === 0) {
                $nilai[] = null;
                $cursor->addMonth();
                continue;
            }

            $total = 0;
            foreach ($pegawai as $nip) {
                $hariIsi = $terisi[$cursor->format('Y-m')][$nip] ?? 0;
                $total += min(100, ($hariIsi / $hariKerja) * 100);
            }
            $nilai[] = round($total / $jumlahPegawai, 1);
            $cursor->addMonth();
        }

        return ['label' => $label, 'nilai' => $nilai];
    }

    /**
     * Empat grafik tambahan halaman monitoring, digerakkan filter
     * bulan/tahun yang sama dengan tren kerajinan:
     * 1. sebaran pegawai per rentang persentase keaktifan,
     * 2. rata-rata keaktifan per tim kerja (anggota dari alokasi
     *    master_assign_anggota tahun terpilih; pegawai yang masuk
     *    beberapa tim dihitung di tiap timnya),
     * 3. kelengkapan bukti (berkas/link) 12 bulan terakhir,
     * 4. pola hari kosong Senin-Jumat.
     * Pegawai yang dihitung (pengecualian id yang sama), hari kerja
     * (Senin-Jumat dikurangi hari libur terdaftar, bulan berjalan
     * dihitung sampai hari ini) dan cap 100% sama seperti
     * trenKerajinan()/laporan pimpinan. Sakit/cuti/izin tersimpan
     * sebagai baris kegiatan, jadi terhitung mengisi. Bulan yang
     * belum berjalan nilainya kosong/null. Query dibatasi beberapa
     * query agregat, tanpa query per pegawai/per tim.
     */
    private function grafikMonitoring($bulan, $tahun)
    {
        $bulanTerpilih = Carbon::createFromDate((int) $tahun, (int) $bulan, 1)->startOfMonth();
        $hariIni = Carbon::today();
        $bulanBerjalan = $hariIni->copy()->startOfMonth();
        $sudahBerjalan = $bulanTerpilih->lte($bulanBerjalan);
        $batas = $bulanTerpilih->isSameMonth($hariIni) ? $hariIni : $bulanTerpilih->copy()->endOfMonth();

        $pegawai = User::whereNotIn('id', [2, 12, 26, 28, 29, 30])->pluck('nip');
        $jumlahPegawai = $pegawai->count();
        $pegawaiSet = $pegawai->flip();

        // Hari libur terdaftar bulan terpilih, sekali query.
        $libur = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('holidays')) {
            $libur = DB::table('holidays')
                ->whereBetween('tanggal', [$bulanTerpilih->format('Y-m-d'), $bulanTerpilih->copy()->endOfMonth()->format('Y-m-d')])
                ->pluck('tanggal')
                ->map(fn ($t) => Carbon::parse($t)->format('Y-m-d'))
                ->flip()
                ->all();
        }

        // Hari kerja bulan terpilih; tanggalnya disimpan per nomor
        // hari ISO (1=Senin .. 5=Jumat) untuk pola hari kosong.
        $hariKerja = 0;
        $tanggalKerja = [];
        if ($sudahBerjalan) {
            for ($d = $bulanTerpilih->copy(); $d->lte($batas); $d->addDay()) {
                if ($d->isWeekday() && ! isset($libur[$d->format('Y-m-d')])) {
                    $hariKerja++;
                    $tanggalKerja[$d->format('Y-m-d')] = $d->dayOfWeekIso;
                }
            }
        }

        // Tanggal unik terisi per pegawai bulan terpilih, sekali
        // query. Sama seperti tren: semua tanggal unik dalam bulan
        // dihitung (termasuk isian akhir pekan/libur), hasil
        // persentasenya di-cap 100%.
        $hariIsi = [];
        $pengisiTanggal = [];
        if ($jumlahPegawai > 0 && $sudahBerjalan) {
            $baris = DB::table('daily_activity')
                ->whereIn('nip', $pegawai)
                ->whereBetween('tgl', [$bulanTerpilih->format('Y-m-d'), $bulanTerpilih->copy()->endOfMonth()->format('Y-m-d')])
                ->select('nip', DB::raw('DATE(tgl) as tanggal'))
                ->distinct()
                ->get();
            foreach ($baris as $b) {
                $hariIsi[$b->nip] = ($hariIsi[$b->nip] ?? 0) + 1;
                if (isset($tanggalKerja[$b->tanggal])) {
                    $pengisiTanggal[$b->tanggal] = ($pengisiTanggal[$b->tanggal] ?? 0) + 1;
                }
            }
        }

        // Persentase keaktifan per pegawai, null bila bulan belum
        // berjalan atau tidak ada hari kerja.
        $persenPegawai = [];
        foreach ($pegawai as $nip) {
            $persenPegawai[$nip] = $hariKerja > 0
                ? min(100, (($hariIsi[$nip] ?? 0) / $hariKerja) * 100)
                : null;
        }

        // 1. Sebaran pegawai: 90-100%, 80-89%, 60-79%, <60%.
        $sebaran = [0, 0, 0, 0];
        foreach ($persenPegawai as $persen) {
            if ($persen === null) {
                continue;
            }
            if ($persen >= 90) {
                $sebaran[0]++;
            } elseif ($persen >= 80) {
                $sebaran[1]++;
            } elseif ($persen >= 60) {
                $sebaran[2]++;
            } else {
                $sebaran[3]++;
            }
        }

        // 2. Rata-rata keaktifan per tim kerja dari alokasi tahun
        // terpilih, sekali query. Anggota yang dihitung hanya
        // pegawai terhitung yang sama dengan tren; tim tanpa
        // anggota alokasi seperti itu dilewati.
        $tim = ['label' => [], 'nilai' => [], 'anggota' => []];
        if (\Illuminate\Support\Facades\Schema::hasTable('master_assign_anggota')
            && \Illuminate\Support\Facades\Schema::hasTable('master_tim_kerja')) {
            $alokasi = DB::table('master_assign_anggota')
                ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_assign_anggota.tim_kerja_id')
                ->where('master_tim_kerja.tahun_kerja', (int) $tahun)
                ->select('master_tim_kerja.id', 'master_tim_kerja.nama_tim_kerja', 'master_assign_anggota.anggota_nip')
                ->distinct()
                ->get();
            $anggotaTim = [];
            foreach ($alokasi as $a) {
                if (! $pegawaiSet->has($a->anggota_nip)) {
                    continue;
                }
                $anggotaTim[$a->id]['nama'] = $a->nama_tim_kerja;
                $anggotaTim[$a->id]['nip'][$a->anggota_nip] = true;
            }
            $daftarTim = [];
            foreach ($anggotaTim as $t) {
                $nips = array_keys($t['nip']);
                $nilai = null;
                if ($hariKerja > 0) {
                    $total = 0;
                    foreach ($nips as $nip) {
                        $total += $persenPegawai[$nip] ?? 0;
                    }
                    $nilai = round($total / count($nips), 1);
                }
                $daftarTim[] = ['nama' => $t['nama'], 'nilai' => $nilai, 'anggota' => count($nips)];
            }
            // Urut terendah dulu; nilai null di akhir, seri urut nama.
            usort($daftarTim, function ($a, $b) {
                if ($a['nilai'] === null || $b['nilai'] === null) {
                    return (($a['nilai'] === null) <=> ($b['nilai'] === null))
                        ?: strcmp($a['nama'], $b['nama']);
                }

                return ($a['nilai'] <=> $b['nilai']) ?: strcmp($a['nama'], $b['nama']);
            });
            foreach ($daftarTim as $t) {
                $tim['label'][] = $t['nama'];
                $tim['nilai'][] = $t['nilai'];
                $tim['anggota'][] = $t['anggota'];
            }
        }

        // 3. Kelengkapan bukti 12 bulan terakhir sampai bulan
        // terpilih: persen kegiatan yang punya bukti berkas
        // (kolom berkas/berkas_url) atau link, sekali query agregat.
        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $awalBukti = $bulanTerpilih->copy()->subMonths(11);
        $kondisiBukti = "(berkas IS NOT NULL AND TRIM(berkas) <> '') OR (link IS NOT NULL AND TRIM(link) <> '')";
        if (\Illuminate\Support\Facades\Schema::hasColumn('daily_activity', 'berkas_url')) {
            $kondisiBukti .= " OR (berkas_url IS NOT NULL AND TRIM(berkas_url) <> '')";
        }
        $buktiPerBulan = DB::table('daily_activity')
            ->whereBetween('tgl', [$awalBukti->format('Y-m-d'), $bulanTerpilih->copy()->endOfMonth()->format('Y-m-d')])
            ->select(
                DB::raw("DATE_FORMAT(tgl, '%Y-%m') as kunci_bulan"),
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN {$kondisiBukti} THEN 1 ELSE 0 END) as berbukti")
            )
            ->groupBy('kunci_bulan')
            ->get()
            ->keyBy('kunci_bulan');
        $bukti = ['label' => [], 'nilai' => []];
        $cursor = $awalBukti->copy();
        for ($i = 0; $i < 12; $i++) {
            $bukti['label'][] = $namaBulan[$cursor->month - 1] . ' ' . $cursor->year;
            $barisBulan = $buktiPerBulan->get($cursor->format('Y-m'));
            if ($cursor->gt($bulanBerjalan) || ! $barisBulan || (int) $barisBulan->total === 0) {
                $bukti['nilai'][] = null;
            } else {
                $bukti['nilai'][] = round(((int) $barisBulan->berbukti / (int) $barisBulan->total) * 100, 1);
            }
            $cursor->addMonth();
        }

        // 4. Pola hari kosong Senin-Jumat: rata-rata persen pegawai
        // tidak mengisi pada tiap nama hari. Hari libur terdaftar
        // dan tanggal yang belum berjalan dikeluarkan; hari yang
        // belum pernah terjadi bulan ini nilainya null.
        $polaHari = [null, null, null, null, null];
        if ($jumlahPegawai > 0) {
            $totalKosong = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
            $jumlahTanggal = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
            foreach ($tanggalKerja as $tanggal => $hariIso) {
                $pengisi = $pengisiTanggal[$tanggal] ?? 0;
                $totalKosong[$hariIso] += (($jumlahPegawai - $pengisi) / $jumlahPegawai) * 100;
                $jumlahTanggal[$hariIso]++;
            }
            for ($hariIso = 1; $hariIso <= 5; $hariIso++) {
                if ($jumlahTanggal[$hariIso] > 0) {
                    $polaHari[$hariIso - 1] = round($totalKosong[$hariIso] / $jumlahTanggal[$hariIso], 1);
                }
            }
        }

        return [
            'sebaran' => $sebaran,
            'tim' => $tim,
            'bukti' => $bukti,
            'polaHari' => $polaHari,
        ];
    }

    public function filterMonthYear2(Request $request)
    {
        $bulan = $request->bulan ?? date('m');
        $tahun = $request->tahun ?? date('Y');

        $months = [
            ['value' => 1, 'name' => 'Januari'],
            ['value' => 2, 'name' => 'Februari'],
            ['value' => 3, 'name' => 'Maret'],
            ['value' => 4, 'name' => 'April'],
            ['value' => 5, 'name' => 'Mei'],
            ['value' => 6, 'name' => 'Juni'],
            ['value' => 7, 'name' => 'Juli'],
            ['value' => 8, 'name' => 'Agustus'],
            ['value' => 9, 'name' => 'September'],
            ['value' => 10, 'name' => 'Oktober'],
            ['value' => 11, 'name' => 'November'],
            ['value' => 12, 'name' => 'Desember']
        ];

        $years = DB::table('daily_activity')
            ->select(DB::raw('YEAR(tgl) year'))
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        // dd(date($bulan));

        // Query to get employees with the most daily activity submissions
        $rankTodayEmployees = DB::table('users')
            ->leftJoin('daily_activity', function ($join) use ($bulan, $tahun) {
                $join->on('users.nip', '=', 'daily_activity.nip')
                    ->whereMonth('daily_activity.tgl', '=', $bulan)
                    ->whereYear('daily_activity.tgl', '=', $tahun);
            })
            ->whereNotIn('users.nip', ['197612291999011001']) // Mengecualikan pegawai tertentu
            ->select('users.nip', 'users.fullname', DB::raw('COALESCE(COUNT(daily_activity.id), 0) as jumlah_pengisian'))
            ->groupBy('users.nip', 'users.fullname')
            ->orderBy('jumlah_pengisian', 'desc')
            ->get()
            ->map(function ($user) use ($bulan, $tahun) {
                // Tentukan maksimum hari kerja dalam bulan ini untuk skala hari pengisian
                // Hitung Hari Senin-Jumat
                $maxWorkDaysFiltered = Carbon::createFromDate($tahun, $bulan)->startOfMonth()->diffInDaysFiltered(
                    fn($date) => $date->isWeekday(), // Hanya menghitung hari Senin - Jumat
                    Carbon::createFromDate($tahun, $bulan)->endOfMonth()
                );

                // Hari Libur dalam Senin-Jumat
                $hariLibur = DateHelper::countWeekdayHolidaysFullMonth($bulan, $tahun);

                // Hitung hari yang sudah diisi oleh pengguna
                $filledDays = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->select(DB::raw('DATE(tgl) as date'))
                    ->distinct()
                    ->get()
                    ->count();

                $maxWorkDays = $maxWorkDaysFiltered - $hariLibur;

                // Menghitung hari kerja yang tidak diisi
                $user->missed_days = $maxWorkDays - $filledDays;

                // Menambahkan jumlah hari yang diisi ke objek pengguna
                $user->filled_days = $filledDays;

                // Skala 50 untuk hari pengisian
                $filledDaysScore = (($filledDays - $hariLibur) / $maxWorkDays) * 50;

                // Hitung total kegiatan (total aktivitas yang dilakukan karyawan dalam bulan ini)
                $totalActivities = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->count();

                // Tentukan maksimum kegiatan untuk skala kegiatan (misalnya ambil nilai tertinggi dalam database)
                $maxActivities = DB::table('daily_activity')
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->select(DB::raw('COUNT(id) as activity_count'))
                    ->groupBy('nip')
                    ->orderByDesc('activity_count')
                    ->limit(1)
                    ->value('activity_count') ?? 1; // Beri nilai default 1 agar tidak ada pembagian nol

                // Skala 50 untuk kegiatan
                $activityScore = ($totalActivities / $maxActivities) * 50;

                // Total skor dalam skala 100
                $user->score = $filledDaysScore + $activityScore;

                $user->maxWorkDays = $maxWorkDays;

                return $user;
            })
            ->sortByDesc('score') // Mengurutkan berdasarkan score secara menurun
            ->values();

        // dd($rankTodayEmployees);


        $trenKerajinan = $this->trenKerajinan($bulan, $tahun);
        $grafikMonitoring = $this->grafikMonitoring($bulan, $tahun);

        return view('dailyactivity.monitoring', compact('rankTodayEmployees', 'months', 'years', 'bulan', 'tahun', 'trenKerajinan', 'grafikMonitoring'))->with('i', (request()->input('page', 1) - 1) * 5);
    }

    public function indexkhiexportToExcel($bulan, $tahun)
    {
        $bulan = $bulan ?? date('m');
        $tahun = $tahun ?? date('Y');

        $months = [
            ['value' => 1, 'name' => 'Januari'],
            ['value' => 2, 'name' => 'Februari'],
            ['value' => 3, 'name' => 'Maret'],
            ['value' => 4, 'name' => 'April'],
            ['value' => 5, 'name' => 'Mei'],
            ['value' => 6, 'name' => 'Juni'],
            ['value' => 7, 'name' => 'Juli'],
            ['value' => 8, 'name' => 'Agustus'],
            ['value' => 9, 'name' => 'September'],
            ['value' => 10, 'name' => 'Oktober'],
            ['value' => 11, 'name' => 'November'],
            ['value' => 12, 'name' => 'Desember']
        ];

        $years = DB::table('daily_activity')
            ->select(DB::raw('YEAR(tgl) year'))
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        // dd(date($bulan));

        // Query to get employees with the most daily activity submissions
        $rankTodayEmployees = DB::table('users')
            ->leftJoin('daily_activity', function ($join) use ($bulan, $tahun) {
                $join->on('users.nip', '=', 'daily_activity.nip')
                    ->whereMonth('daily_activity.tgl', '=', $bulan)
                    ->whereYear('daily_activity.tgl', '=', $tahun);
            })
            ->whereNotIn('users.nip', ['197612291999011001']) // Mengecualikan pegawai tertentu
            ->select('users.nip', 'users.fullname', DB::raw('COALESCE(COUNT(daily_activity.id), 0) as jumlah_pengisian'))
            ->groupBy('users.nip', 'users.fullname')
            ->orderBy('jumlah_pengisian', 'desc')
            ->get()
            ->map(function ($user) use ($bulan, $tahun) {
                // Tentukan maksimum hari kerja dalam bulan ini untuk skala hari pengisian
                // Hitung Hari Senin-Jumat
                $maxWorkDaysFiltered = Carbon::createFromDate($tahun, $bulan)->startOfMonth()->diffInDaysFiltered(
                    fn($date) => $date->isWeekday(), // Hanya menghitung hari Senin - Jumat
                    Carbon::createFromDate($tahun, $bulan)->endOfMonth()
                );

                // Hari Libur dalam Senin-Jumat
                $hariLibur = DateHelper::countWeekdayHolidaysFullMonth($bulan, $tahun);

                // Hitung hari yang sudah diisi oleh pengguna
                $filledDays = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->select(DB::raw('DATE(tgl) as date'))
                    ->distinct()
                    ->get()
                    ->count();

                $maxWorkDays = $maxWorkDaysFiltered - $hariLibur;

                // Menghitung hari kerja yang tidak diisi
                $user->missed_days = $maxWorkDays - $filledDays;

                // Menambahkan jumlah hari yang diisi ke objek pengguna
                $user->filled_days = $filledDays;



                // Skala 50 untuk hari pengisian
                $filledDaysScore = (($filledDays - $hariLibur) / $maxWorkDays) * 50;

                // Hitung total kegiatan (total aktivitas yang dilakukan karyawan dalam bulan ini)
                $totalActivities = DB::table('daily_activity')
                    ->where('nip', $user->nip)
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->count();

                // Tentukan maksimum kegiatan untuk skala kegiatan (misalnya ambil nilai tertinggi dalam database)
                $maxActivities = DB::table('daily_activity')
                    ->whereMonth('tgl', $bulan)
                    ->whereYear('tgl', $tahun)
                    ->select(DB::raw('COUNT(id) as activity_count'))
                    ->groupBy('nip')
                    ->orderByDesc('activity_count')
                    ->limit(1)
                    ->value('activity_count') ?? 1; // Beri nilai default 1 agar tidak ada pembagian nol

                // Skala 50 untuk kegiatan
                $activityScore = ($totalActivities / $maxActivities) * 50;

                // Total skor dalam skala 100
                $user->score = $filledDaysScore + $activityScore;

                $user->maxWorkDays = $maxWorkDays;

                return $user;
            })
            ->sortByDesc('score') // Mengurutkan berdasarkan score secara menurun
            ->values();

        // dd($rankTodayEmployees);
        // Buat Spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header
        $sheet->setCellValue('A1', 'Nama Pegawai');
        $sheet->setCellValue('B1', 'Indeks Keaktifan KHI');
        $sheet->setCellValue('C1', 'Jumlah Kegiatan');
        $sheet->setCellValue('D1', 'Jumlah Hari Mengisi');
        $sheet->setCellValue('E1', 'Jumlah Hari Tidak Mengisi');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4CAF50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ];
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        // Isi Data
        $row = 2;
        foreach ($rankTodayEmployees as $employee) {
            $sheet->setCellValue("A{$row}", $employee->fullname);
            $sheet->setCellValue("B{$row}", number_format($employee->score, 2));
            $sheet->setCellValue("C{$row}", $employee->jumlah_pengisian);
            $sheet->setCellValue("D{$row}", $employee->filled_days);
            $sheet->setCellValue("E{$row}", $employee->missed_days);
            $row++;
        }

        // Otomatisasi Lebar Kolom
        foreach (range('A', 'E') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        // Unduh File
        $fileName = "laporan_pengisian_{$bulan}_{$tahun}.xlsx";
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$fileName}\"");
        $writer->save('php://output');
        exit;
    }

    public function showRecapStory()
    {
        $nip = Auth::user()->nip; // Asumsi NIP ada di tabel users
        // Jika NIP tidak di tabel user, sesuaikan, misal: $nip = Auth::user()->username;

        $year = date('Y') - 1;

        // 1. Total Kegiatan
        $totalKegiatan = DB::table('daily_activity')
            ->where('nip', $nip)
            ->whereYear('tgl', $year)
            ->count();

        // 2. Breakdown Satuan (Top 3)
        $summarySatuan = DB::table('daily_activity')
            ->select('satuan', DB::raw('count(*) as total'))
            ->where('nip', $nip)
            ->whereYear('tgl', $year)
            ->groupBy('satuan')
            ->orderByDesc('total')
            ->limit(3)
            ->get();

        // 3. Waktu Tersibuk (Bulan & Tanggal)
        // Note: Query ini disesuaikan untuk MySQL standar
        $busiestMonthQuery = DB::table('daily_activity')
            ->select(DB::raw('MONTH(tgl) as month'), DB::raw('count(*) as total'))
            ->where('nip', $nip)
            ->whereYear('tgl', $year)
            ->groupBy('month')
            ->orderByDesc('total')
            ->first();

        $busiestDayQuery = DB::table('daily_activity')
            ->select('tgl', DB::raw('count(*) as total'))
            ->where('nip', $nip)
            ->whereYear('tgl', $year)
            ->groupBy('tgl')
            ->orderByDesc('total')
            ->first();

        // Format data bulan/tanggal agar aman jika null
        $busiestMonth = $busiestMonthQuery ? Carbon::create()->month($busiestMonthQuery->month)->translatedFormat('F') : '-';
        $busiestDate = $busiestDayQuery ? Carbon::parse($busiestDayQuery->tgl)->translatedFormat('d F Y') : '-';
        $busiestCount = $busiestDayQuery ? $busiestDayQuery->total : 0;

        // 4. Jam Favorit (Berdasarkan created_at)
        $favHourQuery = DB::table('daily_activity')
            ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('count(*) as total'))
            ->where('nip', $nip)
            ->whereYear('created_at', $year)
            ->groupBy('hour')
            ->orderByDesc('total')
            ->first();

        $favHour = $favHourQuery ? str_pad($favHourQuery->hour, 2, '0', STR_PAD_LEFT) . ':00' : '-';

        // Kirim data ke View (pastikan Anda sudah membuat file view: resources/views/recap/story.blade.php)
        return view('recap.story', compact(
            'totalKegiatan',
            'summarySatuan',
            'busiestMonth',
            'busiestDate',
            'busiestCount',
            'favHour'
        ));
    }
}

