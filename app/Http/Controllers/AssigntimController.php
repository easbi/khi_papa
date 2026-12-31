<?php

namespace App\Http\Controllers;

use App\Models\Assigntim;
use App\Models\Project;
use App\Models\Timkerja;
use App\Models\Kegiatanutama;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use DB;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AssigntimController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $tahun = (int) request()->get('tahun', date('Y'));
        $tims = DB::table('master_tim_kerja')
            ->leftJoin('users as ketua_tim', 'master_tim_kerja.nip_ketua_tim', '=', 'ketua_tim.nip')
            ->where('master_tim_kerja.tahun_kerja', $tahun)
            ->select('master_tim_kerja.*', 'ketua_tim.fullname as nama_ketua_tim')
            ->orderBy('master_tim_kerja.nama_tim_kerja')->get();
        foreach ($tims as $tim) {
            $tim->bolehUbah = Auth::user()->id == 1 || Auth::user()->nip == $tim->nip_ketua_tim;
            $tim->projects = DB::table('master_project')->where('tim_kerja_id', $tim->id)
                ->orderBy('nama_project')->get();
            $anggotaUnik = [];
            $jumlahKegiatan = 0;
            foreach ($tim->projects as $project) {
                $project->kegiatan = DB::table('master_kegiatan_utama')->where('project_id', $project->id)
                    ->orderBy('nama_kegiatan_utama')->get();
                $jumlahKegiatan += $project->kegiatan->count();
                foreach ($project->kegiatan as $kegiatan) {
                    $kegiatan->anggota = DB::table('master_assign_anggota')
                        ->leftJoin('users', 'users.nip', '=', 'master_assign_anggota.anggota_nip')
                        ->where('master_assign_anggota.kegiatan_utama_id', $kegiatan->id)
                        ->select('master_assign_anggota.*', 'users.fullname as nama_anggota_tim')
                        ->orderBy('users.fullname')->get();
                    foreach ($kegiatan->anggota as $a) { $anggotaUnik[$a->anggota_nip] = true; }
                }
            }
            $tim->jumlahKegiatan = $jumlahKegiatan;
            $tim->jumlahAnggota = count($anggotaUnik);
        }
        $candidate = DB::table('users')->select('nip', 'fullname')->whereNotIn('id', [2, 14])
            ->orderBy('fullname')->get();
        return view('assignteam.index', compact('tims', 'tahun', 'candidate'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $currentYear = date('Y');
        if (Auth::user()->id == 1) {
            $timkerja=  DB::table('master_tim_kerja')->whereIn('tahun_kerja', [$currentYear, $currentYear + 1])->select('id', 'nama_tim_kerja', 'tahun_kerja')->orderBy('tahun_kerja')->get();
        } else {
            $timkerja=  DB::table('master_tim_kerja')->where('master_tim_kerja.nip_ketua_tim','=', Auth::user()->nip)->whereIn('tahun_kerja', [$currentYear, $currentYear + 1])->select('id', 'nama_tim_kerja', 'tahun_kerja')->orderBy('tahun_kerja')->get();
        }
        $candidate=  DB::table('users')->select('nip', 'fullname')->whereNotIn('id', [2, 14])->get();
        return view('assignteam.create', compact('timkerja', 'candidate'));
    }



    public function getProject(Request $request)
    {
        $currentYear = date('Y');
        $projects = DB::table('master_project')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_project.tim_kerja_id')
            ->where('master_project.tim_kerja_id', $request->tim_kerja_id)
            ->whereIn('master_tim_kerja.tahun_kerja', [$currentYear, $currentYear + 1])
            ->pluck('nama_project', 'master_project.id');

        return response()->json($projects);
    }



    public function getKegiatanutama(Request $request)
    {
        $currentYear = date('Y');
        $kegiatanutama = DB::table('master_kegiatan_utama')
            ->join('master_project', 'master_project.id', '=', 'master_kegiatan_utama.project_id')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_project.tim_kerja_id')
            ->where('master_kegiatan_utama.project_id', $request->project_id)
            ->whereIn('master_tim_kerja.tahun_kerja', [$currentYear, $currentYear + 1])
            ->pluck('nama_kegiatan_utama', 'master_kegiatan_utama.id');

        return response()->json($kegiatanutama);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'tim_kerja_id' => 'required',
            'project_id' => 'required',
            'kegiatan_utama_id' => 'required',
            'anggota_nip' => 'required',
        ]);
        $this->pastikanKetuaAtauAdmin($request->tim_kerja_id);
        $this->pastikanKonsisten($request->tim_kerja_id, $request->project_id, $request->kegiatan_utama_id);

        $isDuplicate = DB::table('master_assign_anggota')
            ->where('anggota_nip', $request->anggota_nip)
            ->where('kegiatan_utama_id', '=', $request->kegiatan_utama_id)
            ->exists();

        if ($isDuplicate) {
            $candidate=  DB::table('users')->select('nip', 'fullname')->where('nip', '=', $request->anggota_nip)->first();
            return redirect()->route('assigntim.create')
                ->withErrors(['anggota_nip' => 'Anggota dengan nama ' . ($candidate->fullname ?? 'Unknown') . ' ini sudah dialokasikan pada Kegaitan Utama yang sama.'])
                ->withInput();
        }

        foreach ((array) $request->anggota_nip as $nip) {
            AssignTim::create([
                'tim_kerja_id' => $request->tim_kerja_id,
                'project_id' => $request->project_id,
                'kegiatan_utama_id' => $request->kegiatan_utama_id,
                'anggota_nip' => $nip,
                'created_by' => Auth::user()->id,
            ]);
        }

        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($request->tim_kerja_id)])
                        ->with('success','Alokasi Anggota Sukses Ditambahkan!');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Assigntim  $assigntim
     * @return \Illuminate\Http\Response
     */
    public function show(Assigntim $assigntim)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Assigntim  $assigntim
     * @return \Illuminate\Http\Response
     */
    public function edit(Assigntim $assigntim)
    {
        $this->pastikanKetuaAtauAdmin($assigntim->tim_kerja_id);
        if (Auth::user()->id == 1) {
            $timkerja=  DB::table('master_tim_kerja')->select('id', 'nama_tim_kerja')->get();
            $projects = DB::table('master_project')->select('id', 'nama_project', 'tim_kerja_id')->get();
        } else {
            $timkerja =  DB::table('master_tim_kerja')->where('master_tim_kerja.nip_ketua_tim','=', Auth::user()->nip)->select('id', 'nama_tim_kerja')->get();
            $projects = DB::table('master_project')
                ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_project.tim_kerja_id')
                ->join('users', 'master_tim_kerja.nip_ketua_tim', '=', 'users.nip')
                ->select('master_tim_kerja.nama_tim_kerja', 'master_tim_kerja.nip_ketua_tim', 'users.fullname as nama_ketua_tim', 'master_tim_kerja.tahun_kerja', 'master_project.nama_project', 'master_kegiatan_utama.*')
                ->where('master_tim_kerja.nip_ketua_tim','=', Auth::user()->nip)
                ->select('master_project.id', 'master_project.nama_project', 'tim_kerja_id')
                ->get();
        }

        $kegiatanutama = DB::table('master_kegiatan_utama')->get();

        $candidate=  DB::table('users')->select('nip', 'fullname')->where('id', '!=', 2)->get(); //gass
        return view('assignteam.edit', compact('candidate', 'assigntim', 'timkerja', 'projects', 'kegiatanutama'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Assigntim  $assigntim
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Assigntim $assigntim)
    {
        // dd($request);
        $request->validate([
            'anggota_nip' => 'required',
        ]);
        $this->pastikanKetuaAtauAdmin($assigntim->tim_kerja_id);
        if ($request->filled('tim_kerja_id')) { $this->pastikanKetuaAtauAdmin($request->tim_kerja_id); }

        $isDuplicate = DB::table('master_assign_anggota')
        ->where('anggota_nip', $request->anggota_nip)
        ->where('kegiatan_utama_id', '=', $request->kegiatan_utama_id)
        ->exists();

        if ($isDuplicate) {
            $candidate=  DB::table('users')->select('nip', 'fullname')->where('nip', '=', $request->anggota_nip)->first();
            return redirect()->route('assigntim.edit', $assigntim->id)
                ->withErrors(['anggota_nip' => 'Pegawai dengan nama '. ($candidate->fullname ?? 'Unknown') . ' ini sudah dialokasikan pada Kegiatan Utama yang sama.'])
                ->withInput();
        }

        $assigntim->update([
            'anggota_nip' => $request->anggota_nip,
            'created_by' => Auth::user()->id,
        ]);

        // Redirect ke halaman yang sesuai dengan pesan sukses
        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($assigntim->tim_kerja_id)])->with('success', 'Anggota berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Assigntim  $assigntim
     * @return \Illuminate\Http\Response
     */
    public function destroy(Assigntim $assigntim)
    {
        $this->pastikanKetuaAtauAdmin($assigntim->tim_kerja_id);
        $tahun = $this->tahunTim($assigntim->tim_kerja_id);
        $assigntim->delete();
        return redirect()->route('assigntim.index', ['tahun' => $tahun])->with('success', 'Anggota berhasil dihapus!');
    }


    // ===== Tampilan berkelompok: edit di tempat (ketua tim / admin id 1) =====

    public function tambahAnggota(Request $request, $kegiatanId)
    {
        $kegiatan = DB::table('master_kegiatan_utama')->where('id', $kegiatanId)->first();
        abort_unless($kegiatan, 404);
        $this->pastikanKetuaAtauAdmin($kegiatan->tim_kerja_id);
        $request->validate(['anggota_nip' => 'required|exists:users,nip']);
        $tahun = $this->tahunTim($kegiatan->tim_kerja_id);
        $sudah = DB::table('master_assign_anggota')->where('kegiatan_utama_id', $kegiatan->id)
            ->where('anggota_nip', $request->anggota_nip)->exists();
        if ($sudah) {
            return redirect()->route('assigntim.index', ['tahun' => $tahun])
                ->withErrors(['anggota_nip' => 'Pegawai itu sudah dialokasikan pada kegiatan utama yang sama.']);
        }
        DB::table('master_assign_anggota')->insert([
            'tim_kerja_id' => $kegiatan->tim_kerja_id, 'project_id' => $kegiatan->project_id,
            'kegiatan_utama_id' => $kegiatan->id, 'anggota_nip' => $request->anggota_nip,
            'created_by' => Auth::user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->route('assigntim.index', ['tahun' => $tahun])->with('success', 'Anggota ditambahkan.');
    }

    /** Tambah banyak anggota sekaligus dari checklist panel kegiatan. */
    public function tambahAnggotaBulk(Request $request, $kegiatanId)
    {
        $kegiatan = DB::table('master_kegiatan_utama')->where('id', $kegiatanId)->first();
        abort_unless($kegiatan, 404);
        $this->pastikanKetuaAtauAdmin($kegiatan->tim_kerja_id);
        $request->validate([
            'anggota_nips' => 'required|array|min:1',
            'anggota_nips.*' => 'required|exists:users,nip',
        ]);
        $tahun = $this->tahunTim($kegiatan->tim_kerja_id);
        $nips = collect($request->anggota_nips)->unique()->values();
        $sudahAda = DB::table('master_assign_anggota')->where('kegiatan_utama_id', $kegiatan->id)
            ->whereIn('anggota_nip', $nips)->pluck('anggota_nip');
        $baru = $nips->diff($sudahAda);
        DB::transaction(function () use ($kegiatan, $baru) {
            foreach ($baru as $nip) {
                DB::table('master_assign_anggota')->insert([
                    'tim_kerja_id' => $kegiatan->tim_kerja_id, 'project_id' => $kegiatan->project_id,
                    'kegiatan_utama_id' => $kegiatan->id, 'anggota_nip' => $nip,
                    'created_by' => Auth::user()->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
        $pesan = $baru->count() . ' anggota ditambahkan';
        if ($sudahAda->count() > 0) {
            $pesan .= ', ' . $sudahAda->count() . ' dilewati karena sudah anggota';
        }
        return redirect()->route('assigntim.index', ['tahun' => $tahun])->with('success', $pesan . '.');
    }

    public function tambahKegiatan(Request $request, $projectId)
    {
        $project = DB::table('master_project')->where('id', $projectId)->first();
        abort_unless($project, 404);
        $this->pastikanKetuaAtauAdmin($project->tim_kerja_id);
        $request->validate(['nama_kegiatan_utama' => 'required|string|max:255']);
        $data = ['tim_kerja_id' => $project->tim_kerja_id, 'project_id' => $project->id,
            'nama_kegiatan_utama' => $request->nama_kegiatan_utama,
            'created_by' => Auth::user()->id, 'created_at' => now(), 'updated_at' => now()];
        $kolom = \Illuminate\Support\Facades\Schema::getColumnListing('master_kegiatan_utama');
        if (in_array('weight', $kolom, true)) { $data['weight'] = $request->input('weight', 0); }
        DB::table('master_kegiatan_utama')->insert(array_intersect_key($data, array_flip($kolom)));
        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($project->tim_kerja_id)])
            ->with('success', 'Kegiatan utama ditambahkan.');
    }

    public function tambahProyek(Request $request, $timId)
    {
        $this->pastikanKetuaAtauAdmin($timId);
        $request->validate(['nama_project' => 'required|string|max:255']);
        DB::table('master_project')->insert([
            'tim_kerja_id' => $timId, 'nama_project' => $request->nama_project,
            'created_by' => Auth::user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($timId)])
            ->with('success', 'Proyek ditambahkan.');
    }

    public function ubahNamaTim(Request $request, $timId)
    {
        $this->pastikanKetuaAtauAdmin($timId);
        $request->validate(['nama_tim_kerja' => 'required|string|max:255']);
        DB::table('master_tim_kerja')->where('id', $timId)
            ->update(['nama_tim_kerja' => $request->nama_tim_kerja, 'updated_at' => now()]);
        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($timId)])
            ->with('success', 'Nama tim diperbarui.');
    }

    public function ubahNamaProyek(Request $request, $projectId)
    {
        $project = DB::table('master_project')->where('id', $projectId)->first();
        abort_unless($project, 404);
        $this->pastikanKetuaAtauAdmin($project->tim_kerja_id);
        $request->validate(['nama_project' => 'required|string|max:255']);
        DB::table('master_project')->where('id', $project->id)
            ->update(['nama_project' => $request->nama_project, 'updated_at' => now()]);
        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($project->tim_kerja_id)])
            ->with('success', 'Nama proyek diperbarui.');
    }

    public function ubahNamaKegiatan(Request $request, $kegiatanId)
    {
        $kegiatan = DB::table('master_kegiatan_utama')->where('id', $kegiatanId)->first();
        abort_unless($kegiatan, 404);
        $this->pastikanKetuaAtauAdmin($kegiatan->tim_kerja_id);
        $request->validate(['nama_kegiatan_utama' => 'required|string|max:255']);
        DB::table('master_kegiatan_utama')->where('id', $kegiatan->id)
            ->update(['nama_kegiatan_utama' => $request->nama_kegiatan_utama, 'updated_at' => now()]);
        return redirect()->route('assigntim.index', ['tahun' => $this->tahunTim($kegiatan->tim_kerja_id)])
            ->with('success', 'Nama kegiatan utama diperbarui.');
    }

    public function hapusProyek($projectId)
    {
        $project = DB::table('master_project')->where('id', $projectId)->first();
        abort_unless($project, 404);
        $this->pastikanKetuaAtauAdmin($project->tim_kerja_id);
        $tahun = $this->tahunTim($project->tim_kerja_id);
        DB::transaction(function () use ($project) {
            $kegiatanIds = DB::table('master_kegiatan_utama')->where('project_id', $project->id)->pluck('id');
            DB::table('master_assign_anggota')->whereIn('kegiatan_utama_id', $kegiatanIds)->delete();
            DB::table('master_assign_anggota')->where('project_id', $project->id)->delete();
            DB::table('master_kegiatan_utama')->where('project_id', $project->id)->delete();
            DB::table('master_project')->where('id', $project->id)->delete();
        });
        return redirect()->route('assigntim.index', ['tahun' => $tahun])->with('success', 'Proyek beserta isinya dihapus.');
    }

    public function hapusKegiatan($kegiatanId)
    {
        $kegiatan = DB::table('master_kegiatan_utama')->where('id', $kegiatanId)->first();
        abort_unless($kegiatan, 404);
        $this->pastikanKetuaAtauAdmin($kegiatan->tim_kerja_id);
        $tahun = $this->tahunTim($kegiatan->tim_kerja_id);
        DB::transaction(function () use ($kegiatan) {
            DB::table('master_assign_anggota')->where('kegiatan_utama_id', $kegiatan->id)->delete();
            DB::table('master_kegiatan_utama')->where('id', $kegiatan->id)->delete();
        });
        return redirect()->route('assigntim.index', ['tahun' => $tahun])->with('success', 'Kegiatan utama beserta alokasinya dihapus.');
    }

    /** Mutasi tim existing: hanya ketua tim itu atau admin id 1. */
    private function pastikanKetuaAtauAdmin($timKerjaId): void
    {
        $nipKetua = DB::table('master_tim_kerja')->where('id', $timKerjaId)->value('nip_ketua_tim');
        abort_unless(Auth::user()->id == 1 || ($nipKetua !== null && Auth::user()->nip == $nipKetua), 403);
    }

    private function pastikanKonsisten($timId, $projectId, $kegiatanId): void
    {
        abort_unless(DB::table('master_project')->where('id', $projectId)->where('tim_kerja_id', $timId)->exists(), 422);
        abort_unless(DB::table('master_kegiatan_utama')->where('id', $kegiatanId)->where('project_id', $projectId)->exists(), 422);
    }

    public function exportToExcel()
    {
        // Ambil data dari tabel
        $assigntim =  DB::table('master_assign_anggota')
        ->join('master_kegiatan_utama', 'master_assign_anggota.kegiatan_utama_id', '=', 'master_kegiatan_utama.id')
        ->join('master_project', 'master_project.id', '=', 'master_assign_anggota.project_id')
        ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_assign_anggota.tim_kerja_id')
        ->join('users as ketua_tim', 'master_tim_kerja.nip_ketua_tim', '=', 'ketua_tim.nip')
        ->join('users as anggota_tim', 'master_assign_anggota.anggota_nip', '=', 'anggota_tim.nip')
        ->select(
            'master_tim_kerja.nama_tim_kerja',
            'ketua_tim.fullname as nama_ketua_tim',
            'ketua_tim.nip as nip_ketua_tim',
            'master_tim_kerja.tahun_kerja',
            'master_project.nama_project',
            'master_kegiatan_utama.nama_kegiatan_utama',
            'anggota_tim.fullname as nama_anggota_tim',
            'master_assign_anggota.*')
        ->get();

        // Buat Spreadsheet baru
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Atur header kolom
        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'Nama Tim Kerja');
        $sheet->setCellValue('C1', 'Project');
        $sheet->setCellValue('D1', 'Kegiatan Utama');
        $sheet->setCellValue('E1', 'Anggota Tim Kerja');

        // Gaya untuk header
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4CAF50'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];

        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        // Masukkan data ke baris berikutnya
        $row = 2;
        $i = 1;
        foreach ($assigntim as $assigntim) {
            $sheet->setCellValue("A{$row}", $i);
            $sheet->setCellValue("B{$row}", $assigntim->nama_tim_kerja);
            $sheet->setCellValue("C{$row}", $assigntim->nama_project);
            $sheet->setCellValue("D{$row}", $assigntim->nama_kegiatan_utama);
            $sheet->setCellValue("E{$row}", $assigntim->nama_anggota_tim);
            $row++;
            $i++;
        }

        // Atur ukuran kolom otomatis
        foreach (range('A', 'E') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        // Berikan nama file dan download
        $fileName = 'alokasitim2025.xlsx';
        $writer = new Xlsx($spreadsheet);

        // Set response untuk download
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$fileName}\"");
        $writer->save('php://output');
        exit;
    }
    /** Tahun kerja tim induk, untuk redirect index tetap di tahun data. */
    private function tahunTim($timKerjaId)
    {
        return DB::table('master_tim_kerja')->where('id', $timKerjaId)->value('tahun_kerja') ?? date('Y');
    }
}
