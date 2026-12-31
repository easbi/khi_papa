@extends('layouts.template')

@section('content')
    @php
        $bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $formatTanggal = function ($tanggal) use ($bulanId) {
            if (!$tanggal) {
                return '-';
            }
            try {
                $d = \Carbon\Carbon::parse($tanggal);
                return $d->day . ' ' . $bulanId[$d->month] . ' ' . $d->year;
            } catch (\Throwable $e) {
                return $tanggal;
            }
        };
        $warnaKondisi = [
            'WFO' => 'badge-wfo',
            'WFA' => 'badge-wfa',
            'WFH' => 'badge-wfh',
            'Sakit' => 'badge-sakit',
            'Cuti' => 'badge-cuti',
            'Izin' => 'badge-izin',
            'Lembur' => 'badge-lembur',
        ][$activity->wfo_wfh] ?? 'badge-lainnya';
    @endphp

    <style>
        .detail-kartu { background:#fff; border:0; border-radius:14px; box-shadow:0 2px 10px rgba(52,58,64,.08); overflow:hidden; }
        .detail-kepala { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid #e9ecef; flex-wrap:wrap; }
        .detail-kepala h6 { margin:0; font-size:16px; font-weight:700; color:#343a40; }
        .detail-isi { padding:8px 20px 16px; }
        .detail-baris { display:grid; grid-template-columns:210px 1fr; gap:8px 20px; padding:11px 0; border-bottom:1px solid #f1f3f5; align-items:start; }
        .detail-baris:last-child { border-bottom:0; }
        .detail-label { display:flex; align-items:center; gap:8px; color:#5a6169; font-size:13px; font-weight:600; padding-top:2px; }
        .detail-label .material-icons { font-size:18px; color:#868e96; }
        .detail-nilai { color:#343a40; font-size:15px; line-height:1.55; overflow-wrap:anywhere; }
        .detail-nilai-utama { font-size:16px; font-weight:600; }
        .detail-nilai .keterangan-kegiatan-content p:last-child { margin-bottom:0; }
        .detail-badge { display:inline-block; padding:3px 12px; border-radius:999px; font-size:13px; font-weight:700; }
        .badge-wfo { background:#e7f1fd; color:#0069d9; }
        .badge-wfa { background:#e6f7f5; color:#0f766e; }
        .badge-wfh { background:#eceafd; color:#4f46e5; }
        .badge-sakit { background:#fdecec; color:#c92a2a; }
        .badge-cuti { background:#f3eafd; color:#7048b6; }
        .badge-izin { background:#fff4e0; color:#b25e09; }
        .badge-lembur { background:#e9ecef; color:#343a40; }
        .badge-lainnya { background:#f1f3f5; color:#5a6169; }
        .badge-selesai { background:#e6f7ee; color:#0f6b3c; }
        .badge-belum { background:#fff4e0; color:#b25e09; }
        .detail-bukti { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .btn-detail-utama { background:#0069d9; border-color:#0069d9; color:#fff; }
        .btn-detail-utama:hover { background:#0056b3; border-color:#0056b3; color:#fff; }
        .btn-detail-outline { background:#fff; border:1px solid #adb5bd; color:#343a40; }
        .btn-detail-outline:hover { background:#f1f3f5; color:#343a40; }
        .detail-kosong { color:#c92a2a; font-weight:600; }
        @media (max-width: 767px) {
            .detail-baris { grid-template-columns:1fr; gap:4px; }
            .detail-isi { padding:4px 16px 12px; }
        }
    </style>

    <!-- Page Header -->
    <div class="page-header row no-gutters py-4">
        <div class="col-12 col-sm-4 text-center text-sm-left mb-0">
            <span class="text-uppercase page-subtitle">Kegiatan-ku Hari Ini (KHI)</span>
            <h3 class="page-title">Detail Kegiatan</h3>
        </div>
    </div>
    <!-- End Page Header -->

    <div class="row">
        <div class="col">
            <div class="card detail-kartu mb-3">
                <div class="detail-kepala">
                    <h6>Rincian Kegiatan</h6>
                    <a class="btn btn-detail-outline btn-sm" href="{{ route('act.duplicate', $activity->id) }}">
                        <i class="material-icons" style="font-size:16px;vertical-align:-3px;">content_copy</i>
                        Duplikat Kegiatan
                    </a>
                </div>

                @if ($message = Session::get('success'))
                    <div class="alert alert-success m-3 mb-0">
                        <p class="mb-0">{{ $message }}</p>
                    </div>
                @endif

                <div class="detail-isi">
                    <div class="detail-baris">
                        <div class="detail-label"><i class="material-icons">calendar_today</i>Tanggal</div>
                        <div class="detail-nilai">{{ $formatTanggal($activity->tgl) }}</div>
                    </div>

                    <div class="detail-baris">
                        <div class="detail-label"><i class="material-icons">work</i>Kondisi Pekerjaan</div>
                        <div class="detail-nilai">
                            <span class="detail-badge {{ $warnaKondisi }}">{{ $activity->wfo_wfh }}</span>
                        </div>
                    </div>

                    @if (!empty($activity->nama_tim_kerja))
                        <div class="detail-baris">
                            <div class="detail-label"><i class="material-icons">groups</i>Tim Kerja</div>
                            <div class="detail-nilai">{{ $activity->nama_tim_kerja }}</div>
                        </div>
                    @endif

                    @if (!empty($activity->nama_project))
                        <div class="detail-baris">
                            <div class="detail-label"><i class="material-icons">folder_open</i>Proyek</div>
                            <div class="detail-nilai">{{ $activity->nama_project }}</div>
                        </div>
                    @endif

                    @if (!empty($activity->nama_kegiatan_utama))
                        <div class="detail-baris">
                            <div class="detail-label"><i class="material-icons">assignment</i>Kegiatan Utama</div>
                            <div class="detail-nilai">{{ $activity->nama_kegiatan_utama }}</div>
                        </div>
                    @endif

                    <div class="detail-baris">
                        <div class="detail-label"><i class="material-icons">task_alt</i>Kegiatan Individu</div>
                        <div class="detail-nilai detail-nilai-utama">{{ $activity->kegiatan }}</div>
                    </div>

                    @if (!empty($activity->keterangan))
                        <div class="detail-baris">
                            <div class="detail-label"><i class="material-icons">description</i>Keterangan Kegiatan</div>
                            <div class="detail-nilai">
                                <div class="keterangan-kegiatan-content">
                                    {!! $activity->keterangan !!}
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="detail-baris">
                        <div class="detail-label"><i class="material-icons">score</i>Kuantitas dan Satuan</div>
                        <div class="detail-nilai">{{ $activity->kuantitas }} {{ $activity->satuan }}</div>
                    </div>

                    <div class="detail-baris">
                        <div class="detail-label"><i class="material-icons">attach_file</i>Berkas/Bukti Kegiatan</div>
                        <div class="detail-nilai">
                            @if ($activity->berkas == null && $activity->link == null)
                                <span class="detail-kosong">Belum ada bukti penyelesaian</span>
                            @else
                                <span class="detail-bukti">
                                    @if ($activity->berkas != null)
                                        @if ($activity->berkas_storage === 'gdrive' && $activity->berkas_url)
                                            <a class="btn btn-detail-utama btn-sm" href="{{ $activity->berkas_url }}"
                                                target="_blank" rel="noopener">
                                                <i class="fas fa-cloud"></i> Berkas
                                            </a>
                                        @else
                                            <a class="btn btn-detail-outline btn-sm"
                                                href="{{ url('/bukti', $activity->berkas) }}" target="_blank"
                                                rel="noopener">
                                                <i class="fas fa-file"></i> Berkas
                                            </a>
                                        @endif
                                    @endif

                                    @if ($activity->link != null)
                                        <a class="btn btn-detail-utama btn-sm" href="{{ $activity->link }}"
                                            target="_blank" rel="noopener">
                                            <i class="fas fa-link"></i> Link
                                        </a>
                                    @endif
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="detail-baris">
                        <div class="detail-label"><i class="material-icons">check_circle</i>Status Pengerjaan</div>
                        <div class="detail-nilai">
                            @if ($activity->is_done == 1)
                                <span class="detail-badge badge-selesai">Selesai</span>
                            @else
                                <span class="detail-badge badge-belum">Belum Selesai</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
