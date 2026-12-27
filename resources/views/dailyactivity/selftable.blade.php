@extends('layouts.template')

@section('content')

<!-- Page Header -->
<div class="page-header row no-gutters py-4">
	<div class="col-12 col-sm-4 text-center text-sm-left mb-0">
		<span class="text-uppercase page-subtitle">Dashboard</span>
		<h3 class="page-title">Rekap Harian Ku</h3>
	</div>
</div>
<!-- End Page Header -->

<!-- Content -->
<!-- Default Light Table -->
<div class="row">
    <div class="col">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Filter Berdasarkan Waktu</h6>
            </div>
            <div class="card-body d-flex flex-column">
                <div class="col-sm-12 col-md-12">
                    <form action="{{ route('act.filterMonthYear')}}" method="GET" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="bulan">Bulan</label>
                                <select class="form-control" name="bulan" id="bulan">
                                    <option value="" selected disabled>Select</option>
                                    @foreach($months as $m)
                                        @if ($m['value'] == $bulan)
                                            <option value="{{$m['value']}}" selected> {{$m['name']}} </option>
                                            {{-- <option value="{{$y->year}}">{{$y->year}}</option> --}}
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

<!-- Triwulan & Tahunan Download Card -->
<div class="row">
    <div class="col">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Unduh Lembar Triwulan &amp; Tahunan</h6>
            </div>
            <div class="card-body">
                <form id="quarterForm" class="form-inline" onsubmit="return false;">
                    <div class="form-group mr-3">
                        <label for="q_year" class="mr-2">Tahun</label>
                        <select id="q_year" class="form-control">
                            <option value="" selected disabled>Select</option>
                            @foreach($years as $y)
                                <option value="{{$y->year}}">{{$y->year}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mr-3">
                        <label for="q_quarter" class="mr-2">Triwulan</label>
                        <select id="q_quarter" class="form-control">
                            <option value="" selected disabled>Select</option>
                        </select>
                    </div>
                    <div class="form-group mr-3">
                        <button id="downloadQuarter" class="btn btn-primary">Unduh Aktivitas Gabungan Triwulan</button>
                    </div>
                    <div class="form-group">
                        <button type="button" id="downloadYear" class="btn btn-success">Unduh Aktivitas Gabungan Tahunan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- End Triwulan & Tahunan Download Card -->

<!-- Default Light Table -->
<div class="row">
	<div class="col">
		<div class="card card-small mb-4">
			<div class="card-header border-bottom d-flex items-align-center h-100">
                <div class="col-sm-6">
                    <h6 class="m-0">List Kegiatan Ku</h6>
                </div>
                @if ($bulan <> "")
                <div class="col-sm-6 d-flex justify-content-end">
                    <div class="form-group m-0">
                        {{-- DEBUG: {{ $noProofCount }} --}}
                        <a href="{{ url('export-to-excel/'. $tahun . '/' . $bulan) }}" class="btn btn-primary position-relative" id="export">
                            Export to Excel
                            @if ($noProofCount > 0)
                                <span style="display:inline-block; background:#dc3545; color:#fff; font-size:0.82rem; padding:0.25rem 0.55rem; border-radius:0.4rem; margin-left:0.6rem;">{{ $noProofCount }} tanpa bukti</span>
                            @endif
                        </a>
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
                            <th>Tanggal</th>
                            <th>Jenis Kegiatan</th>
                            <th>Nama Kegiatan</th>
                            <th>Progres</th>
                            <th>Bukti Dukung</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $act)
                        <tr>
                            <td>{{ ++$i }}</td>
                            <td>{{ Carbon\Carbon::parse($act->tgl)->format('d-M-Y')  }}</td>
                            <td>{{ $act->jenis_kegiatan }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($act->kegiatan , limit: 100) }}</td>
                            <td>
                                @if($act->is_done == 2)
                                    <span class="badge badge-warning">Selesai?</span>
                                @else
                                    <span class="badge badge-success">Selesai</span>
                                @endif
                            </td>

                            <td>
                                @if ($act->berkas == NULL AND $act->link == NULL )
                                    <strong class="text-danger no-proof">Tidak ada!</strong>
                                @elseif ($act->berkas != NULL AND $act->link == NULL )
                                    <strong class="text-success">Berkas</strong>
                                @elseif ($act->berkas == NULL AND $act->link != NULL )
                                    <strong class="text-success">Link</strong>
                                @elseif ($act->berkas != NULL AND $act->link != NULL )
                                    <strong class="text-success">Berkas dan Link</strong>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('act.destroy',$act->id) }}" method="POST">

                                    <a class="btn btn-info btn-sm" href="{{ route('act.show',$act->id) }}">Show</a>
                                    <a class="btn btn-primary btn-sm" href="{{ route('act.edit',$act->id) }}">Edit</a>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
		</div>
	</div>
</div>
<!-- End Default Light Table -->


<!-- Modal Pop-up untuk Pemberitahuan -->
<div class="modal fade" id="notificationModal" tabindex="-1" role="dialog" aria-labelledby="notificationModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="notificationModalLabel">Pemberitahuan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Pastikan Anda telah mengisi seluruh kegiatan harian Anda dengan benar sebelum melakukan export.</p>
                 @if (!empty($missedDaysFormatted))
                    <p>Anda pernah tidak mengisi KHI pada tanggal berikut:</p>
                    <ul>
                        @foreach ($missedDaysFormatted as $missedDate)
                            <li>{{ $missedDate }}</li>
                        @endforeach
                    </ul>
                @else
                    <p>Anda telah mengisi KHI pada seluruh hari kerja hingga saat ini.</p>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- End of Content -->
@endsection

@push('scripts')
<script type="text/javascript">
  $(document).ready(function() {
    var table = $('#example').DataTable({
      "scrollX": true,
       responsive: true
    });
    $('#notificationModal').modal('show');

    $('#export').on('click', function (event) {
        event.preventDefault();
        var missingCount = table.rows().nodes().to$().find('strong.no-proof').length;
        var href = $(this).attr('href');

        if (missingCount > 0) {
            var message = 'Terdapat ' + missingCount + ' kegiatan yang belum memiliki bukti dukung. Kegiatan tersebut tidak akan diekspor. Lanjutkan?';
            if (confirm(message)) {
                window.location.href = href;
            }
        } else {
            window.location.href = href;
        }
    });

    // Triwulan & tahunan download logic
    var quartersByYear = {!! json_encode($quartersByYear ?? []) !!};
    var baseExportQuarter = "{{ url('act/export-quarter') }}";
    var baseExportYear = "{{ url('act/export-year') }}";

    $('#q_year').on('change', function() {
        var y = $(this).val();
        var qlist = quartersByYear[y] || [];
        var $q = $('#q_quarter');
        $q.empty();
        if (qlist.length === 0) {
            $q.append($('<option>').attr('disabled', true).text('Tidak ada data untuk tahun ini'));
        } else {
            $q.append($('<option>').attr('value', '').attr('disabled', true).text('Select'));
            qlist.forEach(function(q) {
                $q.append($('<option>').val(q).text('Triwulan ' + q));
            });
        }
    });

    $('#downloadQuarter').on('click', function(e) {
        e.preventDefault();
        var y = $('#q_year').val();
        var q = $('#q_quarter').val();
        if (!y || !q) {
            alert('Pilih tahun dan triwulan yang tersedia');
            return;
        }
        var href = baseExportQuarter + '/' + y + '/' + q;
        window.location.href = href;
    });

    $('#downloadYear').on('click', function(e) {
        e.preventDefault();
        var y = $('#q_year').val();
        if (!y) {
            alert('Pilih tahun yang tersedia');
            return;
        }
        var href = baseExportYear + '/' + y;
        window.location.href = href;
    });
  });
</script>
@endpush
