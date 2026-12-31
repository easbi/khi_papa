<!doctype html>
<html class="no-js h-100" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KHI - Kerjaan Harian Ku</title>
    <meta name="description" content="A high-quality &amp; application as your book journey.">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"
        integrity="sha384-MCw98/SFnGE8fJT3GXwEOngsV7Zt27NXFoaoApmYm81iuXoPkFOJwJ8ERdknLPMO" crossorigin="anonymous">
    <link rel="stylesheet" id="main-stylesheet" data-version="1.1.0"
        href="{{ asset('template/styles/shards-dashboards.1.1.0.min.css') }}">
    <link rel="stylesheet" href="{{ asset('template/styles/extras.1.1.0.min.css') }}">
    <script async defer src="https://buttons.github.io/buttons.js"></script>
    <!-- Datatable CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.25/css/jquery.dataTables.min.css">
    {{-- JS DataTables dimuat sekali di bawah, sesudah jQuery --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>



</head>

<body class="h-100">
    <div class="container-fluid">
        <div class="row">
            <!-- Main Sidebar -->
            <aside class="main-sidebar col-12 col-md-3 col-lg-2 px-0">
                <div class="main-navbar">
                    <nav class="navbar align-items-stretch navbar-light bg-white flex-md-nowrap border-bottom p-0">
                        <a class="navbar-brand w-100 mr-0" href="#" style="line-height: 25px;">
                            <div class="d-table m-auto">
                                <img id="main-logo" class="d-inline-block align-top mr-1" style="max-width: 25px;"
                                    src="{{ asset('template/images/shards-dashboards-logo.svg') }}"
                                    alt="Shards Dashboard" loading="lazy" width="25" height="25">
                                <span class="d-none d-md-inline ml-1">KHI Dashboards</span>
                            </div>
                        </a>
                        <a class="toggle-sidebar d-sm-inline d-md-none d-lg-none">
                            <i class="material-icons">&#xE5C4;</i>
                        </a>
                    </nav>
                </div>


                <!-- JavaScript untuk Notifikasi Pop-Up -->
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Fungsi untuk membaca cookie
                        function getCookie(name) {
                            const value = `; ${document.cookie}`;
                            const parts = value.split(`; ${name}=`);
                            if (parts.length === 2) return parts.pop().split(';').shift();
                            return null;
                        }

                        // Fungsi untuk menulis cookie
                        function setCookie(name, value, days = 1) {
                            const date = new Date();
                            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                            const expires = `expires=${date.toUTCString()}`;
                            document.cookie = `${name}=${value};${expires};path=/`;
                        }

                        function clearNotificationState() {
                            sessionStorage.removeItem('viewedNotifications');
                            localStorage.removeItem('viewedNotifications');
                            document.cookie = 'viewedNotifications=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
                        }

                        document.addEventListener('click', function(event) {
                            const logoutLink = event.target.closest('a[href="/logout"], a[href*="/logout"]');
                            if (logoutLink) {
                                clearNotificationState();
                            }
                        });

                        // Ambil data notifikasi dari API
                        fetch("{{ route('notifications.active') }}")
                            .then(response => response.json())
                            .then(data => {

                                // Baca notifikasi yang sudah dilihat hari ini dan yang sudah ditutup dalam sesi login
                                const dailyViewedNotifications = JSON.parse(getCookie('viewedNotifications')) || {};
                                const sessionViewedNotifications = JSON.parse(sessionStorage.getItem(
                                    'viewedNotifications') || localStorage.getItem('viewedNotifications') || 'null') ||
                                {};
                                const today = new Date().toISOString().split('T')[0]; // Hari ini (YYYY-MM-DD)

                                // Filter notifikasi yang belum dilihat
                                const filteredNotifications = data.filter(notification => {
                                    if (notification.always_show) {
                                        return !sessionViewedNotifications[notification.id];
                                    }

                                    return !dailyViewedNotifications[notification.id] || dailyViewedNotifications[
                                        notification
                                        .id] !== today;
                                });

                                if (filteredNotifications.length > 0) {
                                    let delay = 0; // Delay awal (dalam milidetik)

                                    filteredNotifications.forEach((notification, index) => {
                                        setTimeout(() => {
                                            const popupOptions = {
                                                title: notification.title,
                                                text: notification.description || '',
                                                icon: notification.type === 'info' ? 'info' : 'warning',
                                                confirmButtonText: 'Tutup'
                                            };

                                            if (notification.image_url) {
                                                popupOptions.title = '';
                                                popupOptions.text = '';
                                                popupOptions.icon = undefined;
                                                popupOptions.background = 'transparent';
                                                popupOptions.backdrop = 'rgba(0,0,0,0.45)';
                                                popupOptions.html = `
                                                    <div style="display:flex; flex-direction:column; align-items:center; gap:0.7rem; padding:0; background: transparent;">
                                                        <a href="${notification.image_url}" target="_blank" rel="noopener noreferrer"
                                                           style="display:block; width:100%; border-radius:16px; overflow:hidden; background:transparent;">
                                                            <img src="${notification.image_url}" alt="${notification.title}" style="display:block; width:100%; max-height:78vh; object-fit:contain;">
                                                        </a>
                                                        <a href="${notification.image_url}" target="_blank" rel="noopener noreferrer"
                                                           style="font-weight:600; color:#2563eb; text-decoration:none; font-size:0.95rem;">
                                                            Lihat penuh
                                                        </a>
                                                    </div>`;
                                                popupOptions.width = 'min(92vw, 1100px)';
                                                popupOptions.padding = '0.8rem';
                                                popupOptions.showCloseButton = true;
                                                popupOptions.customClass = {
                                                    popup: 'notification-image-popup',
                                                    htmlContainer: 'notification-image-html'
                                                };
                                            }

                                            Swal.fire(popupOptions).then(() => {
                                                if (notification.always_show) {
                                                    sessionViewedNotifications[notification.id] =
                                                        today;
                                                    sessionStorage.setItem('viewedNotifications',
                                                        JSON.stringify(
                                                            sessionViewedNotifications));
                                                } else {
                                                    dailyViewedNotifications[notification.id] =
                                                        today;
                                                    setCookie('viewedNotifications', JSON.stringify(
                                                            dailyViewedNotifications),
                                                        1); // Berlaku selama 1 hari
                                                }
                                            });
                                        }, delay);

                                        delay += 2000; // Tambahkan delay 2 detik (2000 ms) untuk setiap notifikasi
                                    });
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching notifications:', error);
                            });
                    });
                </script>

                <style>
                    .swal2-popup.notification-image-popup {
                        background: transparent !important;
                        box-shadow: none !important;
                    }

                    .swal2-popup.notification-image-popup .swal2-header,
                    .swal2-popup.notification-image-popup .swal2-content {
                        background: transparent !important;
                        border: none !important;
                        padding: 0 !important;
                    }

                    .swal2-popup.notification-image-popup .swal2-html-container.notification-image-html {
                        padding: 0 !important;
                        background: transparent !important;
                    }
                </style>

                <form action="#" class="main-sidebar__search w-100 border-right d-sm-flex d-md-none d-lg-none">
                    <div class="input-group input-group-seamless ml-3">
                        <div class="input-group-prepend">
                            <div class="input-group-text">
                                <i class="fas fa-search"></i>
                            </div>
                        </div>
                        <input class="navbar-search form-control" type="text" placeholder="Search for something..."
                            aria-label="Search">
                    </div>
                </form>
                <div class="nav-wrapper">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('act') ? 'active' : '' }}" href="{{ url('/act') }}">
                                <i class="material-icons">view_module</i>
                                <span>Aktivitas Hari Ini</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('act/allactivity') ? 'active' : '' }}"
                                href="{{ url('/act/allactivity') }}">
                                <i class="material-icons">view_module</i>
                                <span>Tampilan Semua Aktivitas</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('act/selftable') ? 'active' : '' }}"
                                href="{{ url('/act/selftable') }}">
                                <i class="material-icons">table_chart</i>
                                <span>Rekap Aktivitas Ku</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('act/create') ? 'active' : '' }}"
                                href="{{ url('/act/create') }}">
                                <i class="material-icons">edit</i>
                                <span>Tambahkan Aktivitas</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('act/monitoring') ? 'active' : '' }}"
                                href="{{ url('/act/monitoring') }}">
                                <i class="material-icons">assessment</i>
                                <span>Monitoring dan Indeks</span>
                            </a>
                        </li>

                        @php $timKerjaMenuOpen = Request::is('timkerja*', 'project*', 'kegiatanutama*', 'assigntim*'); @endphp
                        <li class="nav-item{{ $timKerjaMenuOpen ? ' menu-is-opening menu-open' : '' }}" id="menu-parent">
                            <a class="nav-link{{ $timKerjaMenuOpen ? ' active' : '' }}" href="#" id="toggle-menu"
                                aria-expanded="{{ $timKerjaMenuOpen ? 'true' : 'false' }}">
                                <i class="material-icons">{{ $timKerjaMenuOpen ? 'expand_less' : 'expand_more' }}</i>
                                <span>Manajemen Tim Kerja</span>
                            </a>
                        </li>
                        <ul id="submenu" class="nav-submenu" @if ($timKerjaMenuOpen) style="display: block;" @endif>
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('timkerja*') ? 'active' : '' }}"
                                    href="{{ url('/timkerja') }}">
                                    <i class="material-icons">assessment</i>
                                    <span>Tim Kerja</span>
                                </a>
                            </li>
                            {{-- Menu Proyek & Kegiatan Utama disembunyikan (2026-12-31): urusannya
                                 kini lewat tampilan pohon Alokasi Tim. Halaman/route lama tetap
                                 ada, hapus komentar ini untuk menampilkan lagi.
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('project*') ? 'active' : '' }}"
                                    href="{{ url('/project') }}">
                                    <i class="material-icons">assessment</i>
                                    <span>Proyek</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('kegiatanutama*') ? 'active' : '' }}"
                                    href="{{ url('/kegiatanutama') }}">
                                    <i class="material-icons">assessment</i>
                                    <span>Kegiatan Utama</span>
                                </a>
                            </li>
                            --}}
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('assigntim*') ? 'active' : '' }}"
                                    href="{{ url('/assigntim') }}">
                                    <i class="material-icons">assessment</i>
                                    <span>Alokasi Tim</span>
                                </a>
                            </li>
                        </ul>

                        <script>
                            document.getElementById("toggle-menu").addEventListener("click", function(event) {
                                event.preventDefault();
                                var menuParent = document.getElementById("menu-parent");
                                var submenu = document.getElementById("submenu");

                                if (menuParent.classList.contains("menu-is-opening")) {
                                    menuParent.classList.remove("menu-is-opening", "menu-open");
                                    submenu.style.display = "none";
                                } else {
                                    menuParent.classList.add("menu-is-opening", "menu-open");
                                    submenu.style.display = "block";
                                }
                            });
                        </script>

                        <style>
                            .nav-submenu {
                                display: none;
                                padding-left: 20px;
                            }

                            .menu-open .nav-submenu {
                                display: block;
                            }
                        </style>

                        @if (Auth::user()->id == 1)
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('notif') ? 'active' : '' }}"
                                    href="{{ url('/notif') }}">
                                    <i class="material-icons">campaign</i>
                                    <span>What's</span>
                                    <span class="new-badge">New</span>
                                </a>
                            </li>
                        @endif

                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('licensedapp/') ? 'active' : '' }}"
                                href="{{ url('/licensedapp/') }}">
                                <i class="material-icons">verified_user</i>
                                <span>Lisensi Aplikasi</span>
                            </a>
                        </li>

                        {{-- Menu Repository Tim Kerja disembunyikan sementara (2026-12-30), hapus komentar ini untuk menampilkan lagi.
                        <li class="nav-item">
                            <a class="nav-link" href="#">
                                <i class="material-icons">verified_user</i>
                                <span>Repository Tim Kerja</span>
                                <span class="new-badge">cooming soon</span>
                            </a>
                        </li>
                        --}}
                        <style type="text/css">
                            .new-badge {
                                background-color: red;
                                color: white;
                                font-size: 10px;
                                font-weight: bold;
                                padding: 2px 6px;
                                border-radius: 12px;
                                margin-left: 8px;
                                text-transform: uppercase;
                            }
                        </style>

                        @if (Auth::user()->id == 1)
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('api-tokens') ? 'active' : '' }}"
                                    href="{{ url('/api-tokens') }}">
                                    <i class="material-icons">vpn_key</i>
                                    <span>Token API</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ Request::is('pengaturan-admin') ? 'active' : '' }}"
                                    href="{{ url('/pengaturan-admin') }}">
                                    <i class="material-icons">admin_panel_settings</i>
                                    <span>Pengaturan Admin</span>
                                </a>
                            </li>
                        @endif

                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('//user/profile') ? 'active' : '' }}"
                                href="{{ url('/user/profile') }}">
                                <i class="material-icons">person</i>
                                <span>User Profile</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('//user/profile') ? 'active' : '' }}"
                                href="https://api.whatsapp.com/send/?phone=6285265513571&text=%22Mohon%20bantuannya%20terkait%20...%22&app_absent=0">
                                <i class="material-icons">hail</i>
                                <span>Bantuan</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link " href="{{ url('/logout') }}">
                                <i class="material-icons">error</i>
                                <span>Logout</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </aside>
            <!-- End Main Sidebar -->
            <main class="main-content col-lg-10 col-md-9 col-sm-12 p-0 offset-lg-2 offset-md-3">
                <div class="main-navbar sticky-top bg-white">
                    <!-- Main Navbar -->
                    <nav class="navbar align-items-stretch navbar-light flex-md-nowrap p-0">
                        <form action="#" class="main-navbar__search w-100 d-none d-md-flex d-lg-flex">
                            <div class="input-group input-group-seamless ml-3 d-flex align-items-center">
                                <div>
                                    <img src="{{ asset('template/images/avatars/bps3.png') }}" alt="User Avatar"
                                        style="width:150px;height:30px;">
                                </div>
                            </div>
                        </form>



                        <ul class="navbar-nav border-left flex-row align-items-center">
                            <li class="nav-item border-right dropdown notifications">
                                <a class="nav-link nav-link-icon text-center d-flex align-items-center" href="#"
                                    onclick="openRecapModal()" data-toggle="tooltip" data-placement="bottom"
                                    title="✨ Kilas balik perjalanan karirmu di tahun 2025!">

                                    <div class="nav-link-icon__wrapper hover-effect mr-2">
                                        <i class="material-icons text-warning" style="font-size: 22px;">stars</i>
                                        <span class="badge badge-pill badge-danger"
                                            style="position: absolute; top: 0; right: 0; animation: pulse-red 1.5s infinite;">!</span>
                                    </div>

                                    <span class="d-none d-md-inline-block font-weight-bold text-dark"
                                        style="font-size: 13px; letter-spacing: 0.5px;">
                                        Rekap <span class="text-warning">2025</span>
                                    </span>
                                </a>
                            </li>

                            <style>
                                /* Animasi Berkedip Merah untuk Badge */
                                @keyframes pulse-red {
                                    0% {
                                        transform: scale(0.95);
                                        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
                                    }

                                    70% {
                                        transform: scale(1);
                                        box-shadow: 0 0 0 5px rgba(220, 53, 69, 0);
                                    }

                                    100% {
                                        transform: scale(0.95);
                                        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
                                    }
                                }

                                /* Efek Hover: Teks jadi biru saat disentuh */
                                .nav-link:hover .text-dark {
                                    color: #007bff !important;
                                    /* Warna biru Bootstrap */
                                    transition: color 0.3s ease;
                                }
                            </style>
                            <li class="nav-item border-right dropdown notifications">
                                <a class="nav-link nav-link-icon text-center" href="#" role="button"
                                    id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true"
                                    aria-expanded="false">
                                    <div class="nav-link-icon__wrapper">
                                        <i class="material-icons">&#xE7F4;</i>
                                        <span class="badge badge-pill badge-danger">3</span>
                                    </div>
                                </a>
                                <div class="dropdown-menu dropdown-menu-small khi-notif-menu"
                                    aria-labelledby="dropdownMenuLink">
                                    <style>
                                        .khi-notif-menu {
                                            width: min(340px, 92vw);
                                            padding: 0;
                                            overflow: hidden;
                                        }

                                        .khi-notif-list {
                                            max-height: 320px;
                                            overflow-y: auto;
                                        }

                                        .khi-notif-item {
                                            display: flex;
                                            white-space: normal;
                                            padding: .65rem .85rem;
                                        }

                                        .khi-notif-desc {
                                            display: -webkit-box;
                                            -webkit-line-clamp: 2;
                                            -webkit-box-orient: vertical;
                                            overflow: hidden;
                                            margin: 0;
                                            font-size: 13px;
                                            line-height: 1.35;
                                        }

                                        .khi-notif-more {
                                            display: block;
                                            padding: .7rem;
                                            text-align: center;
                                            font-weight: 600;
                                            color: #007bff;
                                            background: #f8f9fa;
                                            border-top: 1px solid #e9ecef;
                                        }

                                        .khi-notif-more:hover {
                                            background: #eef4fb;
                                            text-decoration: none;
                                        }
                                    </style>
                                    @php
                                        $notifications = DB::table('notifications')
                                            ->orderBy('created_at', 'desc')
                                            ->limit(3)
                                            ->get();
                                    @endphp
                                    <div class="khi-notif-list">
                                        @forelse ($notifications as $notification)
                                            <a class="dropdown-item khi-notif-item" href="{{ url('/notif') }}">
                                                <div class="notification__icon-wrapper">
                                                    <div class="notification__icon">
                                                        <i class="material-icons">&#xE6E1;</i>
                                                    </div>
                                                </div>
                                                <div class="notification__content">
                                                    <span
                                                        class="notification__category">{{ $notification->type }}</span>
                                                    <p class="khi-notif-desc">{{ $notification->description }}</p>
                                                    <small
                                                        class="text-muted">{{ \Carbon\Carbon::parse($notification->created_at)->translatedFormat('d F Y H:i') }}</small>
                                                </div>
                                            </a>
                                        @empty
                                            <div class="text-center text-muted py-3">Belum ada notifikasi</div>
                                        @endforelse
                                    </div>
                                    <a class="khi-notif-more" href="{{ url('/notif') }}">Lihat semua notifikasi</a>
                                </div>
                            </li>

                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle text-nowrap px-3" data-toggle="dropdown"
                                    href="#" role="button" aria-haspopup="true" aria-expanded="false">
                                    <img class="user-avatar rounded-circle mr-2"
                                        src="{{ asset('template/images/avatars/bps.png') }}" alt="User Avatar">
                                    <span class="d-none d-md-inline-block">{{ Auth::user()->fullname }}</span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-small">
                                    <a class="dropdown-item" href="{{ url('/user/profile') }}">
                                        <i class="material-icons">&#xE7FD;</i> Profile
                                    </a>

                                    <div class="dropdown-divider"></div>

                                    {{-- Switch Notifikasi --}}
                                    <div class="dropdown-item d-flex align-items-center justify-content-between"
                                        style="cursor: default;" onclick="event.stopPropagation();">

                                        <span class="d-flex align-items-center text-muted">
                                            <i class="material-icons mr-2" style="font-size: 20px;">notifications</i>
                                            Notifikasi
                                        </span>

                                        {{-- Toggle Switch ala Shards Dashboard --}}
                                        <div class="custom-control custom-toggle custom-toggle-sm mb-0 ml-3">
                                            <input type="checkbox" id="notificationSwitch"
                                                class="custom-control-input"
                                                data-url="{{ route('user.notification.update') }}"
                                                {{ Auth::user()->notification == '1' ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="notificationSwitch"></label>
                                        </div>
                                    </div>

                                    <div class="dropdown-divider"></div>

                                    <a class="dropdown-item text-danger" href="{{ url('/logout') }}">
                                        <i class="material-icons text-danger">&#xE879;</i> Logout
                                    </a>
                                </div>
                            </li>
                        </ul>
                        <nav class="nav">
                            <a href="#"
                                class="nav-link nav-link-icon toggle-sidebar d-md-inline d-lg-none text-center border-left"
                                data-toggle="collapse" data-target=".header-navbar" aria-expanded="false"
                                aria-controls="header-navbar">
                                <i class="material-icons">&#xE5D2;</i>
                            </a>
                        </nav>
                    </nav>
                </div>
                <!-- / .main-navbar -->
                <div class="main-content-container container-fluid px-4">
                    <!-- Page Header -->
                    <!-- <div class="page-header row no-gutters py-4">
              <div class="col-12 col-sm-4 text-center text-sm-left mb-0">
                <span class="text-uppercase page-subtitle">Dashboard</span>
                <h3 class="page-title">Blog Overview</h3>
              </div>
            </div> -->
                    <!-- End Page Header -->
                    <!-- Content -->
                    @yield('content')
                    <!-- End of Content -->

                </div>
                <footer class="main-footer d-flex p-2 px-3 bg-white border-top">
                    <ul class="nav">
                        <li class="nav-item">
                            <a class="nav-link" href="#">Versi {{ config('app.version') }}</a>
                        </li>
                    </ul>
                    <span class="copyright ml-auto my-auto mr-2">Copyright ©2021-<?php echo date('Y'); ?>
                        <a href="https://padangpanjangkota.bps.go.id" rel="nofollow">BPS Kota Padang Panjang</a>
                    </span>
                </footer>
            </main>
        </div>
    </div>
    <div class="modal fade" id="recapModal" tabindex="-1" role="dialog" aria-hidden="true"
        style="z-index: 1050;">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 450px;">
            <div class="modal-content" style="background: transparent; border: none;">
                <div class="modal-body p-0"
                    style="height: 850px; border-radius: 20px; overflow: hidden; position: relative;">

                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"
                        style="position: absolute; right: 15px; top: 15px; z-index: 9999; opacity: 0.8; text-shadow: 0 0 5px black;">
                        <span aria-hidden="true" style="font-size: 2rem;">&times;</span>
                    </button>

                    {{-- Dimuat saat modal dibuka saja, supaya halaman lain tidak ikut memuat recap --}}
                    <iframe id="recapStoryFrame" data-src="{{ url('/recap/story') }}"
                        style="width: 100%; height: 100%; border: none; background: black;" allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </div>

    {{-- Upload Progress Overlay (auto-aktif di form yang punya data-upload-progress) --}}
    <x-upload-progress />

    <script>
        function openRecapModal() {
            const frame = document.getElementById('recapStoryFrame');
            if (frame && !frame.getAttribute('src')) {
                frame.setAttribute('src', frame.dataset.src);
            }
            $('#recapModal').modal('show');
        }

        // Pastikan JS ini tetap ada di layout Anda
        document.addEventListener('DOMContentLoaded', function() {
            const sw = document.getElementById('notificationSwitch');
            if (!sw) return;

            sw.addEventListener('change', function() {
                const value = this.checked ? '1' : '0';
                const url = this.dataset.url;
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const el = this;

                el.disabled = true;

                fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            notification: value
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success) throw new Error('Gagal');

                        // Opsional: Tampilkan notifikasi sukses (jika SweetAlert tersedia)
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: `Notifikasi ${value === '1' ? 'diaktifkan' : 'dinonaktifkan'}`,
                                showConfirmButton: false,
                                timer: 1500
                            });
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        el.checked = !el.checked; // Kembalikan posisi jika gagal
                    })
                    .finally(() => {
                        el.disabled = false;
                    });
            });
        });
    </script>

    <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
        integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49" crossorigin="anonymous">
    </script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"
        integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy" crossorigin="anonymous">
    </script>
    {{-- Chart.js tetap dimuat: shards-dashboards.min.js mewajibkannya ada. Yang dilepas
         hanya app-blog-overview demo template (canvas blog-overview-* hanya ada di
         public/template/index.html, bukan halaman aplikasi). --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.1/Chart.min.js"></script>
    <script src="https://unpkg.com/shards-ui@latest/dist/js/shards.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sharrre/2.0.1/jquery.sharrre.min.js"></script>
    <script src="{{ asset('template/scripts/extras.1.1.0.min.js') }}"></script>
    <script src="{{ asset('template/scripts/shards-dashboards.1.1.0.min.js') }}"></script>


    @stack('scripts')


</body>

</html>
