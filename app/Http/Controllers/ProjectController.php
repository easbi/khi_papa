<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Timkerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use DB;

class ProjectController extends Controller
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
        $query = DB::table('master_project')
            ->join('master_tim_kerja', 'master_tim_kerja.id', '=', 'master_project.tim_kerja_id')
            ->join('users', 'master_tim_kerja.nip_ketua_tim', '=', 'users.nip')
            ->select('master_tim_kerja.nama_tim_kerja', 'users.fullname as nama_ketua_tim', 'users.nip as nip_ketua_tim', 'master_tim_kerja.tahun_kerja', 'master_project.*');

        $tahun = request()->get('tahun', date('Y'));
        $query->where('master_tim_kerja.tahun_kerja', $tahun);

        $project = $query->get();
        return view('masterproject.index', compact('project'))->with('i');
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
        return view('masterproject.create', compact('timkerja'));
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
            'nama_project' => 'required',
        ]);
        $this->pastikanKetuaAtauAdmin($request->tim_kerja_id);

        $result = Project::create([
            'tim_kerja_id' => $request->tim_kerja_id,
            'nama_project' => $request->nama_project,
            'created_by' => Auth::user()->id,
        ]);

        return redirect()->route('project.index', ['tahun' => $this->tahunTim($request->tim_kerja_id)])
                        ->with('success','Lisensi Aplikasi Sukses Ditambahkan!');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function show(Project $project)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function edit(Project $project)
    {
        $this->pastikanKetuaAtauAdmin($project->tim_kerja_id);
        if (Auth::user()->id == 1) {
            $timkerja=  DB::table('master_tim_kerja')->select('id', 'nama_tim_kerja')->get();
        } else {
            $timkerja=  DB::table('master_tim_kerja')->where('master_tim_kerja.nip_ketua_tim','=', Auth::user()->nip)->select('id', 'nama_tim_kerja')->get();
        }
        return view('masterproject.edit', compact('timkerja', 'project'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Project $project)
    {
        $request->validate([
            'tim_kerja_id' => 'required',
            'nama_project' => 'required',
        ]);
        $this->pastikanKetuaAtauAdmin($project->tim_kerja_id);
        $this->pastikanKetuaAtauAdmin($request->tim_kerja_id);

        $project->update([
            'tim_kerja_id' => $request->tim_kerja_id,
            'nama_project' => $request->nama_project,
            'created_by' => Auth::user()->id,
        ]);

        // Redirect ke halaman yang sesuai dengan pesan sukses
        return redirect()->route('project.index', ['tahun' => $this->tahunTim($project->tim_kerja_id)])->with('success', 'Project berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function destroy(Project $project)
    {
        $this->pastikanKetuaAtauAdmin($project->tim_kerja_id);
        $tahun = $this->tahunTim($project->tim_kerja_id);
        DB::transaction(function () use ($project) {
            $kegiatanIds = DB::table('master_kegiatan_utama')->where('project_id', $project->id)->pluck('id');
            DB::table('master_assign_anggota')->whereIn('kegiatan_utama_id', $kegiatanIds)->delete();
            DB::table('master_assign_anggota')->where('project_id', $project->id)->delete();
            DB::table('master_kegiatan_utama')->where('project_id', $project->id)->delete();
            $project->delete();
        });
        return redirect()->route('project.index', ['tahun' => $tahun])->with('success', 'Project berhasil dihapus!');

    }
    /** Tahun kerja tim induk, untuk redirect index tetap di tahun data. */
    private function tahunTim($timKerjaId)
    {
        return DB::table('master_tim_kerja')->where('id', $timKerjaId)->value('tahun_kerja') ?? date('Y');
    }

    /** Mutasi tim existing: hanya ketua tim itu atau admin id 1. */
    private function pastikanKetuaAtauAdmin($timKerjaId): void
    {
        $nipKetua = DB::table('master_tim_kerja')->where('id', $timKerjaId)->value('nip_ketua_tim');
        abort_unless(Auth::user()->id == 1 || ($nipKetua !== null && Auth::user()->nip == $nipKetua), 403);
    }
}
