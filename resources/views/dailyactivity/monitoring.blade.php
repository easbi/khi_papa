@extends('layouts.template')

@section('content')

<!-- Page Header -->
<div class="page-header row no-gutters py-4">
	<div class="col-12 col-sm-4 text-center text-sm-left mb-0">
		<span class="text-uppercase page-subtitle">Dashboard</span>
		<h3 class="page-title">Monitoring</h3>
	</div>
</div>
<!-- End Page Header -->

<!-- Content -->
<!-- Default Light Table -->
<div class="row">
    <div class="col">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Filter Berdasarkan Bulan/Tahun</h6>
            </div>
            <div class="card-body d-flex flex-column">
                <div class="col-sm-12 col-md-12">
                    <form action="{{ route('act.filterMonthYear2')}}" method="GET" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="bulan">Bulan</label>
                                <select class="form-control" name="bulan" id="bulan">
                                    <option value="" selected disabled>Select</option>
                                    @foreach($months as $m)
                                        @if ($m['value'] == $bulan)
                                            <option value="{{$m['value']}}" selected> {{$m['name']}} </option>
                                        @else
                                            <option value="{{$m['value']}}"> {{$m['name']}} </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="tahun">Tahun</label>
                                <select class="form-control" name="tahun" id="tahun">
                                    <option value="" selected disabled>Select</option>
                                    @foreach($years as $y)
                                    @if ($y->year == $tahun)
                                        <option value="{{$y->year}}" selected>{{$y->year}}</option>
                                    @else
                                        <option value="{{$y->year}}">{{$y->year}}</option>
                                    @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-success">Filter</button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Default Pencarian -->


<!-- Tren Kerajinan Pengisian -->
<div class="row">
    <div class="col">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Tren Kerajinan Pengisian KHI</h6>
                <small class="text-muted">Rata-rata persentase keaktifan pegawai per bulan, 12 bulan terakhir sampai bulan terpilih. Hari kerja Senin&ndash;Jumat dikurangi hari libur terdaftar; garis putus-putus adalah target 80%.</small>
            </div>
            <div class="card-body">
                <div style="position:relative;height:320px;max-height:60vh;">
                    <canvas id="trenKerajinan"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Tren Kerajinan Pengisian -->

<!-- Grafik Tambahan Monitoring -->
<div class="row">
    <div class="col-12 col-md-6">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Sebaran Keaktifan Pegawai</h6>
                <small class="text-muted">Jumlah pegawai per rentang persentase keaktifan bulan terpilih. Hitungannya sama dengan tren di atas: hari kerja Senin&ndash;Jumat dikurangi hari libur terdaftar, maksimal 100%.</small>
            </div>
            <div class="card-body">
                <div style="position:relative;height:280px;max-height:60vh;">
                    <canvas id="grafikSebaran"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Pola Hari Kosong</h6>
                <small class="text-muted">Rata-rata persentase pegawai yang tidak mengisi per hari pada bulan terpilih. Hari libur terdaftar tidak dihitung; sakit/cuti/izin terhitung mengisi.</small>
            </div>
            <div class="card-body">
                <div style="position:relative;height:280px;max-height:60vh;">
                    <canvas id="grafikPolaHari"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12 col-md-6">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Keaktifan per Tim Kerja</h6>
                <small class="text-muted">Rata-rata persentase keaktifan anggota tim bulan terpilih, urut dari yang terendah. Anggota diambil dari alokasi tahun terpilih; pegawai yang masuk beberapa tim dihitung di tiap timnya. Garis putus-putus adalah target 80%.</small>
            </div>
            <div class="card-body">
                <div style="position:relative;height:280px;max-height:60vh;">
                    <canvas id="grafikTim"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Kelengkapan Bukti Kegiatan</h6>
                <small class="text-muted">Persentase kegiatan yang punya bukti berkas atau link dari seluruh kegiatan per bulan, 12 bulan terakhir sampai bulan terpilih.</small>
            </div>
            <div class="card-body">
                <div style="position:relative;height:280px;max-height:60vh;">
                    <canvas id="grafikBukti"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Grafik Tambahan Monitoring -->

<!-- Default Light Table -->
<div class="row">
	<div class="col">
		<div class="card card-small mb-4">
			<div class="card-header border-bottom d-flex items-align-center h-100">
                <div class="col-sm-6">
                    <h6 class="m-0">
                        Ranking Per 
                        @if(!$bulan || !$tahun || (\Carbon\Carbon::createFromDate($tahun, $bulan, 1)->isToday()))
                            {{ \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->isoFormat('MMMM YYYY') }}
                        @else
                            {{ \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->timezone('Asia/Jakarta')->isoFormat('MMMM YYYY, HH:mm') }} WIB
                        @endif                        
                    </h6>
                </div>
                @if ($bulan != "")
                <div class="col-sm-6 d-flex justify-content-end">
                    <div class="form-group m-0">
                        <a href="{{ route('indeks.khi.export.excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-primary" id="export">Export to Excel</a>
                    </div>
                </div>
                @endif
			</div>
			@if ($message = Session::get('success'))
            <div class="alert alert-success alert-dismissible fade show mb-0" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">×</span>
                </button>
                <i class="fa fa-check mx-2"></i>
                <strong>Success!</strong> {{ $message }}
              </div>
            @endif
            <div class="card-body d-flex flex-column">
                <table id="example"  class="display responsive nowrap" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pegawai</th>
                            <th>Indeks Keaktifan KHI</th>
                            <th>Jumlah Kegiatan</th>
                            <th>Jumlah Hari Mengisi</th>
                            <th>Jumlah Hari Tidak Mengisi</th>
                        </tr>
                    </thead>
                    @php $i = 0; @endphp
                    <tbody>
                        @foreach ($rankTodayEmployees as $rankTodayEmployee)
                        <tr>
                            <td>{{ ++$i }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($rankTodayEmployee->fullname , 17) }}</td>
                            <td>{{ number_format($rankTodayEmployee->score, 2) }}</td>   
                            <td>{{ $rankTodayEmployee->jumlah_pengisian }}</td>
                            <td>{{ $rankTodayEmployee->filled_days }}</td>
                            <td>{{ $rankTodayEmployee->missed_days }}</td>   
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
		</div>
	</div>
</div>
<!-- End Default Light Table -->
<!-- End of Content -->
@endsection

@push('scripts')
<script type="text/javascript">
  $(document).ready(function() {
    $('#example').DataTable({
      "scrollX": true,
       responsive: true
    });

    var canvas = document.getElementById('trenKerajinan');
    if (canvas && typeof Chart !== 'undefined') {
      var label = {!! json_encode($trenKerajinan['label'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
      var nilai = {!! json_encode($trenKerajinan['nilai'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
      new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
          labels: label,
          datasets: [
            {
              label: 'Rata-rata keaktifan (%)',
              data: nilai,
              borderColor: '#0069d9',
              backgroundColor: 'rgba(0, 105, 217, 0.12)',
              pointBackgroundColor: '#0069d9',
              pointRadius: 3,
              lineTension: 0.25,
              fill: true,
              spanGaps: false
            },
            {
              label: 'Target 80%',
              data: label.map(function () { return 80; }),
              borderColor: '#d97706',
              borderDash: [6, 6],
              pointRadius: 0,
              fill: false
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          tooltips: {
            callbacks: {
              label: function (item, data) {
                var v = data.datasets[item.datasetIndex].data[item.index];
                return data.datasets[item.datasetIndex].label + ': ' + (v === null ? '-' : v + '%');
              }
            }
          },
          scales: {
            yAxes: [{
              ticks: { min: 0, max: 100, stepSize: 20, callback: function (v) { return v + '%'; } }
            }]
          }
        }
      });
    }

    // Empat grafik tambahan; semua datanya dari filter bulan/tahun
    // yang sama dengan tren di atas.
    if (typeof Chart !== 'undefined') {
      var sumbuPersen = function () {
        return {
          yAxes: [{
            ticks: { min: 0, max: 100, stepSize: 20, callback: function (v) { return v + '%'; } }
          }]
        };
      };
      var tooltipPersen = function (item, data) {
        var v = data.datasets[item.datasetIndex].data[item.index];
        return data.datasets[item.datasetIndex].label + ': ' + (v === null ? '-' : v + '%');
      };

      var canvasSebaran = document.getElementById('grafikSebaran');
      if (canvasSebaran) {
        new Chart(canvasSebaran.getContext('2d'), {
          type: 'bar',
          data: {
            labels: ['90-100%', '80-89%', '60-79%', '<60%'],
            datasets: [{
              label: 'Pegawai',
              data: {!! json_encode($grafikMonitoring['sebaran'] ?? [0, 0, 0, 0], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
              backgroundColor: ['#28a745', '#0069d9', '#d97706', '#dc3545']
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            tooltips: {
              callbacks: {
                label: function (item, data) {
                  return data.datasets[item.datasetIndex].data[item.index] + ' orang';
                }
              }
            },
            scales: {
              yAxes: [{
                ticks: {
                  beginAtZero: true,
                  callback: function (v) { return Math.floor(v) === v ? v : ''; }
                }
              }]
            }
          }
        });
      }

      var canvasPolaHari = document.getElementById('grafikPolaHari');
      if (canvasPolaHari) {
        new Chart(canvasPolaHari.getContext('2d'), {
          type: 'bar',
          data: {
            labels: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            datasets: [{
              label: 'Pegawai tidak mengisi',
              data: {!! json_encode($grafikMonitoring['polaHari'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
              backgroundColor: 'rgba(220, 53, 69, 0.75)'
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            tooltips: { callbacks: { label: tooltipPersen } },
            scales: sumbuPersen()
          }
        });
      }

      var canvasTim = document.getElementById('grafikTim');
      if (canvasTim) {
        var timLabel = {!! json_encode($grafikMonitoring['tim']['label'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
        var timNilai = {!! json_encode($grafikMonitoring['tim']['nilai'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
        var timAnggota = {!! json_encode($grafikMonitoring['tim']['anggota'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
        new Chart(canvasTim.getContext('2d'), {
          type: 'bar',
          data: {
            labels: timLabel,
            datasets: [
              {
                label: 'Rata-rata keaktifan (%)',
                data: timNilai,
                backgroundColor: timNilai.map(function (v) {
                  if (v === null) { return '#adb5bd'; }
                  if (v >= 80) { return '#28a745'; }
                  if (v >= 60) { return '#d97706'; }
                  return '#dc3545';
                })
              },
              {
                label: 'Target 80%',
                type: 'line',
                data: timLabel.map(function () { return 80; }),
                borderColor: '#0069d9',
                borderDash: [6, 6],
                pointRadius: 0,
                fill: false
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            tooltips: {
              callbacks: {
                label: function (item, data) {
                  var teks = tooltipPersen(item, data);
                  if (item.datasetIndex === 0 && timAnggota[item.index] !== undefined) {
                    teks += ' (' + timAnggota[item.index] + ' anggota)';
                  }
                  return teks;
                }
              }
            },
            scales: {
              xAxes: [{
                ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 }
              }],
              yAxes: [{
                ticks: { min: 0, max: 100, stepSize: 20, callback: function (v) { return v + '%'; } }
              }]
            }
          }
        });
      }

      var canvasBukti = document.getElementById('grafikBukti');
      if (canvasBukti) {
        new Chart(canvasBukti.getContext('2d'), {
          type: 'line',
          data: {
            labels: {!! json_encode($grafikMonitoring['bukti']['label'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
            datasets: [{
              label: 'Kegiatan berbukti (%)',
              data: {!! json_encode($grafikMonitoring['bukti']['nilai'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
              borderColor: '#0f766e',
              backgroundColor: 'rgba(15, 118, 110, 0.12)',
              pointBackgroundColor: '#0f766e',
              pointRadius: 3,
              lineTension: 0.25,
              fill: true,
              spanGaps: false
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            tooltips: { callbacks: { label: tooltipPersen } },
            scales: sumbuPersen()
          }
        });
      }
    }
  } );
</script>
@endpush
