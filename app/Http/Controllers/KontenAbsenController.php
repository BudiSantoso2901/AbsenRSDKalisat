<?php

namespace App\Http\Controllers;

use App\Models\absenkonten;
use App\Models\ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\DataTables;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use App\Exports\AbsenKontenExport;
use App\Models\Pegawai;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class KontenAbsenController extends Controller
{
    public function view_konten_absen(Request $request)
    {
        $pegawaiId = auth()->guard('pegawai')->id();

        if ($request->ajax()) {

            $data = absenkonten::with('verifier')
                ->where('id_pegawai', $pegawaiId)
                ->orderByDesc('tanggal')
                ->orderByDesc('updated_at');

            // FILTER TANGGAL
            if ($request->start_date && $request->end_date) {
                $data->whereBetween('tanggal', [
                    $request->start_date,
                    $request->end_date
                ]);
            }

            return DataTables::of($data)
                ->addIndexColumn()

                // 🔥 TANGGAL
                ->editColumn('tanggal', function ($row) {
                    return \Carbon\Carbon::parse($row->tanggal)
                        ->locale('id')
                        ->translatedFormat('l, d F Y');
                })

                ->addColumn('bukti', function ($row) {
                    if (!$row->bukti_foto) {
                        return '<span class="text-muted">-</span>';
                    }

                    $url = route('pegawai.konten.bukti', $row->id);
                    $extension = strtolower(pathinfo($row->bukti_foto, PATHINFO_EXTENSION));

                    if ($extension === 'pdf') {
                        return '<button type="button" class="btn btn-sm btn-outline-danger btnLihatBukti"
                    data-url="' . $url . '" data-type="pdf">
                    <i class="bx bxs-file-pdf"></i> Lihat PDF
                </button>';
                    }

                    return '<button type="button" class="btn btn-sm btn-outline-primary btnLihatBukti"
                data-url="' . $url . '" data-type="image">
                <img src="' . $url . '" alt="bukti" style="width:28px;height:28px;object-fit:cover;border-radius:4px;vertical-align:middle;margin-right:4px;">
                Lihat Foto
            </button>';
                })

                // 🔥 KETERANGAN (FIX)
                ->addColumn('keterangan', function ($row) {
                    return $row->keterangan
                        ? $row->keterangan
                        : '<span class="text-muted">-</span>';
                })

                // 🔥 IG
                ->addColumn('link_ig', function ($row) {
                    return $row->link_ig
                        ? '<a href="' . $row->link_ig . '" target="_blank" class="fw-semibold text-danger">
                        <i class="bx bxl-instagram"></i> Instagram
                    </a>'
                        : '<span class="text-muted">-</span>';
                })

                // 🔥 FB
                ->addColumn('link_fb', function ($row) {
                    return $row->link_fb
                        ? '<a href="' . $row->link_fb . '" target="_blank" class="fw-semibold text-primary">
                        <i class="bx bxl-facebook"></i> Facebook
                    </a>'
                        : '<span class="text-muted">-</span>';
                })

                // 🔥 TIKTOK
                ->addColumn('link_tiktok', function ($row) {
                    return $row->link_tiktok
                        ? '<a href="' . $row->link_tiktok . '" target="_blank" class="fw-semibold text-dark">
                        <i class="bx bxl-tiktok"></i> TikTok
                    </a>'
                        : '<span class="text-muted">-</span>';
                })

                // 🔥 VERIFIER (FIX)
                ->addColumn('verified_by', function ($row) {
                    return $row->verifier->name
                        ?? '<span class="text-muted">Belum diverifikasi</span>';
                })

                // 🔥 STATUS
                ->addColumn('status', function ($row) {
                    return match ($row->status_verifikasi) {
                        'pending' => '<span class="badge-status badge-pending">⏳ Pending</span>',
                        'valid' => '<span class="badge-status badge-valid">✅ Valid</span>',
                        'ditolak' => '<span class="badge-status badge-ditolak">❌ Ditolak</span>',
                        default => '-',
                    };
                })
                ->addColumn('aksi', function ($row) {
                    $status = trim(strtolower($row->status_verifikasi));

                    if (in_array($status, ['ditolak', 'pending'])) {
                        $ig = e($row->link_ig ?? '');
                        $fb = e($row->link_fb ?? '');
                        $tiktok = e($row->link_tiktok ?? '');
                        $ket = e($row->keterangan ?? '');
                        $tanggal = \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d');

                        return '
            <button class="btn btn-warning btn-sm btnEdit"
                data-id="' . $row->id . '"
                data-tanggal="' . e($tanggal) . '"
                data-ig="' . $ig . '"
                data-fb="' . $fb . '"
                data-tiktok="' . $tiktok . '"
                data-status="' . $status . '"
                data-keterangan="' . $ket . '"
                data-bukti-foto="' . e($row->bukti_foto) . '"
            >
                ✏️ EDIT
            </button>
        ';
                    }

                    return '<span class="text-muted">-</span>';
                })

                ->rawColumns([
                    'bukti',
                    'link_ig',
                    'link_fb',
                    'link_tiktok',
                    'status',
                    'verified_by',
                    'keterangan',
                    'aksi'
                ])
                ->make(true);
        }

        return view('Pegawai.konten');
    }
    public function viewBukti($id)
    {
        $konten = absenkonten::with('ruangan')->findOrFail($id);

        /** @var \App\Models\User $user */
        $user = auth()->user();
        $isPegawai = auth()->guard('pegawai')->check();
        $pegawaiId = auth()->guard('pegawai')->id();

        // Validasi hak akses:
        // 1. Jika yang login pegawai, pastikan itu miliknya sendiri
        if ($isPegawai && $konten->id_pegawai != $pegawaiId) {
            abort(403, 'Unauthorized action.');
        }

        // 2. Jika yang login admin (web guard), pastikan admin memiliki akses ke ruangan konten tersebut
        if (!$isPegawai && $user) {
            $userRuanganIds = $user->ruangans()->pluck('ruangans.id')->toArray();
            if (!in_array($konten->id_ruangan, $userRuanganIds)) {
                abort(403, 'Unauthorized action.');
            }
        }

        if (!$konten->bukti_foto) {
            abort(404, 'File tidak ditemukan');
        }

        $path = storage_path('app/public/' . $konten->bukti_foto);

        if (!file_exists($path)) {
            abort(404, 'File tidak ditemukan');
        }

        $mime = mime_content_type($path);

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }
    public function create_konten_absen()
    {
        $ruangans = ruangan::get();
        return view('Pegawai.Tambah_konten', compact('ruangans'));
    }
    private function simpanBuktiFile($file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = time() . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
        $directory = storage_path('app/public/absen_konten');
        $destinationPath = $directory . '/' . $filename;

        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        // JPG/PNG dari Android atau hasil konversi HEIC iPhone
        if (in_array($extension, ['png', 'jpg', 'jpeg'])) {
            $manager = new ImageManager(new Driver());
            $img = $manager->read($file->getRealPath());

            if ($img->width() > 1200) {
                $img->scale(width: 1200);
            }

            $webpFilename = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
            $webpPath = $directory . '/' . $webpFilename;

            $img->toWebp(75)->save($webpPath);
            clearstatcache(true, $webpPath);

            if (file_exists($webpPath) && filesize($webpPath) < $file->getSize()) {
                return 'absen_konten/' . $webpFilename;
            }

            if (file_exists($webpPath)) {
                unlink($webpPath);
            }

            return $file->storeAs('absen_konten', $filename, 'public');
        }

        if (in_array($extension, ['gif', 'webp'])) {
            $manager = new ImageManager(new Driver());
            $img = $manager->read($file->getRealPath());

            if ($img->width() > 1200) {
                $img->scale(width: 1200);
            }

            $img->save($destinationPath, quality: 75);

            return 'absen_konten/' . $filename;
        }

        // PDF / SVG
        return $file->storeAs('absen_konten', $filename, 'public');
    }

    public function store_konten_absen(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'bukti_foto' => 'required|file|mimes:jpeg,jpg,png,webp,gif,svg,pdf|max:10240',
            'link_fb' => 'nullable|url',
            'link_ig' => 'nullable|url',
            'link_tiktok' => 'nullable|url',
            'id_ruangan' => 'nullable|exists:ruangans,id',
        ]);

        $path = $request->hasFile('bukti_foto')
            ? $this->simpanBuktiFile($request->file('bukti_foto'))
            : null;

        absenkonten::create([
            'id_pegawai' => auth()->guard('pegawai')->id(),
            'tanggal' => $request->tanggal,
            'bukti_foto' => $path,
            'link_fb' => $request->link_fb,
            'link_ig' => $request->link_ig,
            'link_tiktok' => $request->link_tiktok,
            'status_verifikasi' => 'pending',
            'id_ruangan' => $request->id_ruangan,
        ]);

        return redirect()->route('pegawai.konten.index')
            ->with('success', 'Konten absen berhasil ditambahkan!');
    }

    public function create_konten_bulk()
    {
        $ruangans = ruangan::get();
        return view('Pegawai.Tambah_konten_bulk', compact('ruangans'));
    }

    public function store_konten_bulk(Request $request)
    {
        $request->validate([
            'tanggal' => [
                'required',
                'date',
                'after_or_equal:' . now('Asia/Jakarta')->subDays(3)->format('Y-m-d'),
                'before_or_equal:' . now('Asia/Jakarta')->format('Y-m-d'),
            ],
            'bukti_foto' => 'required|array|min:1|max:30',
            'bukti_foto.*' => 'required|file|mimes:jpeg,jpg,png,webp,gif,svg,pdf|max:10240',
            'link_fb' => 'nullable|url',
            'link_ig' => 'nullable|url',
            'link_tiktok' => 'nullable|url',
            'id_ruangan' => 'nullable|exists:ruangans,id',
        ]);

        $pegawaiId = auth()->guard('pegawai')->id();
        $savedPaths = [];

        DB::beginTransaction();

        try {
            foreach ($request->file('bukti_foto') as $file) {
                $path = $this->simpanBuktiFile($file);
                $savedPaths[] = $path;

                absenkonten::create([
                    'id_pegawai' => $pegawaiId,
                    'tanggal' => $request->tanggal,
                    'bukti_foto' => $path,
                    'link_fb' => $request->link_fb,
                    'link_ig' => $request->link_ig,
                    'link_tiktok' => $request->link_tiktok,
                    'status_verifikasi' => 'pending',
                    'id_ruangan' => $request->id_ruangan,
                ]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($savedPaths as $savedPath) {
                Storage::disk('public')->delete($savedPath);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan bukti konten.',
                ], 500);
            }

            return back()->withInput()->with('error', 'Gagal menyimpan bukti konten.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'uploaded' => count($savedPaths),
            ]);
        }

        return redirect()->route('pegawai.konten.index')
            ->with('success', count($savedPaths) . ' konten absen berhasil ditambahkan!');
    }

    public function update_konten(Request $request)
    {
        $data = absenkonten::findOrFail($request->id);

        if ($data->status_verifikasi === 'valid') {
            return response()->json([
                'message' => 'Konten yang sudah VALID tidak dapat diedit.'
            ], 403);
        }

        $request->validate([
            'tanggal' => [
                'required',
                'date',
                'after_or_equal:' . now('Asia/Jakarta')->subDays(3)->format('Y-m-d'),
                'before_or_equal:' . now('Asia/Jakarta')->format('Y-m-d'),
            ],
            'bukti_foto' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf|max:10240',
            'link_fb' => 'nullable|url',
            'link_ig' => 'nullable|url',
            'link_tiktok' => 'nullable|url',
        ]);

        if ($request->hasFile('bukti_foto')) {

            if (
                $data->bukti_foto &&
                Storage::disk('public')->exists($data->bukti_foto)
            ) {
                Storage::disk('public')->delete($data->bukti_foto);
            }

            $file = $request->file('bukti_foto');
            $extension = strtolower($file->getClientOriginalExtension());
            $filename = time() . '_' . uniqid() . '.' . $extension;
            $destinationPath = storage_path('app/public/absen_konten/' . $filename);

            if (in_array($extension, ['png', 'jpg', 'jpeg'])) {
                $manager = new ImageManager(new Driver());
                $img = $manager->read($file->getRealPath());

                if ($img->width() > 1200) {
                    $img->scale(width: 1200);
                }

                $webpFilename = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
                $webpPath = storage_path('app/public/absen_konten/' . $webpFilename);

                $img->toWebp(75)->save($webpPath);
                clearstatcache(true, $webpPath);

                if (
                    file_exists($webpPath) &&
                    filesize($webpPath) < $file->getSize()
                ) {
                    $data->bukti_foto = 'absen_konten/' . $webpFilename;

                } else {

                    if (file_exists($webpPath)) {
                        unlink($webpPath);
                    }

                    $data->bukti_foto = $file->storeAs(
                        'absen_konten',
                        $filename,
                        'public'
                    );
                }

            } elseif (in_array($extension, ['gif', 'webp'])) {
                $manager = new ImageManager(new Driver());
                $img = $manager->read($file->getRealPath());

                $img->scale(width: 1200);
                $img->save($destinationPath, quality: 75);

                $data->bukti_foto = 'absen_konten/' . $filename;

            } else {
                $data->bukti_foto = $file->storeAs(
                    'absen_konten',
                    $filename,
                    'public'
                );
            }
        }

        $data->update([
            'tanggal' => $request->tanggal,
            'link_fb' => $request->link_fb,
            'link_ig' => $request->link_ig,
            'link_tiktok' => $request->link_tiktok,
            'status_verifikasi' => 'pending',
            'keterangan' => 'sudah diperbaiki, menunggu verifikasi ulang',
            'verified_by' => null,
        ]);

        return response()->json(['success' => true]);
    }

    public function export_konten_admin(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $userRuanganIds = $user->ruangans()->pluck('ruangans.id')->toArray();

        $fileName = 'Laporan_Absen_Konten_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new AbsenKontenExport($request, $userRuanganIds), $fileName);
    }

    public function distribusi_upload_ruangan(Request $request)
    {
        $now = now('Asia/Jakarta');

        $bulan = (int) ($request->bulan ?? $now->month);
        $tahun = (int) ($request->tahun ?? $now->year);

        // Default minggu mengikuti tanggal hari ini
        $mingguDefault = match (true) {
            $now->day <= 7 => 1,
            $now->day <= 14 => 2,
            $now->day <= 21 => 3,
            default => 4,
        };

        // Kalau bukan bulan/tahun sekarang, default ke minggu 1
        if ($bulan !== $now->month || $tahun !== $now->year) {
            $mingguDefault = 1;
        }

        $minggu = (int) ($request->minggu ?? $mingguDefault);
        $minggu = max(1, min(4, $minggu));

        $awalBulan = Carbon::create($tahun, $bulan, 1);
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $jumlahHari = $awalBulan->daysInMonth;

        /*
         * 1–7
         * 8–14
         * 15–21
         * 22–akhir bulan
         */
        $weeks = collect(range(1, 4))
            ->map(function ($week) use ($awalBulan, $jumlahHari) {

                $mulai = (($week - 1) * 7) + 1;

                $selesai = $week === 4
                    ? $jumlahHari
                    : $week * 7;

                return [
                    'key' => $week,
                    'label' => 'Minggu ' . $week,
                    'range' =>
                        $mulai . '-' .
                        $selesai . ' ' .
                        $awalBulan->locale('id')->translatedFormat('M'),
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                ];
            })
            ->values();

        $mingguTerpilih = $weeks->firstWhere('key', $minggu);

        /*
         * Satu query untuk:
         * - total bulanan
         * - minggu 1
         * - minggu 2
         * - minggu 3
         * - minggu 4
         */
        $upload = absenkonten::query()
            ->selectRaw("
            id_ruangan,
            SUM(CASE WHEN DAY(tanggal) BETWEEN 1 AND 7
                THEN 1 ELSE 0 END) AS minggu_1,

            SUM(CASE WHEN DAY(tanggal) BETWEEN 8 AND 14
                THEN 1 ELSE 0 END) AS minggu_2,

            SUM(CASE WHEN DAY(tanggal) BETWEEN 15 AND 21
                THEN 1 ELSE 0 END) AS minggu_3,

            SUM(CASE WHEN DAY(tanggal) >= 22
                THEN 1 ELSE 0 END) AS minggu_4,

            COUNT(*) AS total_bulan
        ")
            ->whereBetween('tanggal', [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString()
            ])
            ->whereNotNull('id_ruangan')
            ->groupBy('id_ruangan')
            ->get()
            ->keyBy('id_ruangan');

        /*
         * Semua ruangan tetap dimunculkan.
         * Jadi ruangan dengan 0 upload juga bisa diketahui.
         */
        $ruangans = ruangan::select('id', 'nama_ruangan')
            ->orderBy('nama_ruangan')
            ->get();

        $data = $ruangans
            ->map(function ($ruangan) use ($upload, $minggu) {

                $row = $upload->get($ruangan->id);

                $weekCounts = [
                    1 => (int) ($row->minggu_1 ?? 0),
                    2 => (int) ($row->minggu_2 ?? 0),
                    3 => (int) ($row->minggu_3 ?? 0),
                    4 => (int) ($row->minggu_4 ?? 0),
                ];

                $totalBulan = (int) ($row->total_bulan ?? 0);
                $totalMinggu = $weekCounts[$minggu] ?? 0;

                return [
                    'id_ruangan' => $ruangan->id,
                    'ruangan' => $ruangan->nama_ruangan,

                    // untuk lollipop
                    'total_minggu' => $totalMinggu,

                    // context bulanan
                    'total_bulan' => $totalBulan,

                    // tetap dipertahankan agar frontend lama tidak langsung rusak
                    'total' => $totalBulan,
                    'weeks' => $weekCounts,
                ];
            })
            ->sortByDesc('total_minggu')
            ->values();

        $totalRuangan = $data->count();

        /*
         * SUMMARY MINGGUAN
         */
        $totalUploadMingguan = $data->sum('total_minggu');

        $ruanganAktifMingguan = $data
            ->where('total_minggu', '>', 0)
            ->count();

        /*
         * SUMMARY BULANAN
         */
        $totalUploadBulanan = $data->sum('total_bulan');

        $ruanganAktifBulanan = $data
            ->where('total_bulan', '>', 0)
            ->count();

        return response()->json([

            /*
             * Tetap tersedia untuk kompatibilitas frontend lama
             */
            'periode' => $awalBulan
                ->locale('id')
                ->translatedFormat('F Y'),

            'bulan' => $bulan,
            'tahun' => $tahun,
            'minggu' => $minggu,

            /*
             * Informasi filter
             */
            'minggu_terpilih' => [
                'key' => $minggu,
                'label' => $mingguTerpilih['label'],
                'range' => $mingguTerpilih['range'],
            ],

            'weeks' => $weeks,

            /*
             * SUMMARY MINGGU TERPILIH
             */
            'mingguan' => [
                'total_upload' => $totalUploadMingguan,
                'ruangan_aktif' => $ruanganAktifMingguan,
                'belum_upload' =>
                    $totalRuangan - $ruanganAktifMingguan,
            ],

            /*
             * SUMMARY BULAN TERPILIH
             */
            'bulanan' => [
                'total_upload' => $totalUploadBulanan,
                'ruangan_aktif' => $ruanganAktifBulanan,
                'belum_upload' =>
                    $totalRuangan - $ruanganAktifBulanan,
            ],

            'total_ruangan' => $totalRuangan,

            /*
             * Legacy supaya heatmap lama sementara masih aman
             */
            'total_upload' => $totalUploadBulanan,
            'ruangan_aktif' => $ruanganAktifBulanan,

            /*
             * Sudah urut berdasarkan upload minggu terpilih
             */
            'data' => $data,
        ]);
    }
    
    public function view_konten_admin(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $userRuanganIds = $user->ruangans()->pluck('ruangans.id')->toArray();

        if ($request->ajax()) {

            $data = absenkonten::with(['pegawai', 'ruangan', 'verifier'])
                ->whereIn('id_ruangan', $userRuanganIds);

            // Filter Spesifik Pegawai dari Dropdown
            if ($request->filled('id_pegawai')) {
                $data->where('id_pegawai', $request->id_pegawai);
            }

            // Filter Tanggal
            if ($request->start_date && $request->end_date) {
                $data->whereBetween('tanggal', [
                    $request->start_date,
                    $request->end_date
                ]);
            }

            // Filter Spesifik Ruangan
            if ($request->filled('id_ruangan')) {
                $data->where('id_ruangan', $request->id_ruangan);
            }

            // Filter Status Verifikasi
            if ($request->filled('status_verifikasi')) {
                $data->where('status_verifikasi', $request->status_verifikasi);
            }

            $data->latest();

            return DataTables::of($data)
                ->addIndexColumn()

                // 🔥 NAMA PEGAWAI
                ->addColumn('nama_pegawai', function ($row) {
                    return $row->pegawai->name ?? '-';
                })

                // 🔥 NAMA RUANGAN
                ->addColumn('ruangan', function ($row) {
                    return $row->ruangan->nama_ruangan ?? '-';
                })

                // 🔥 TANGGAL
                ->editColumn('tanggal', function ($row) {
                    return \Carbon\Carbon::parse($row->tanggal)->translatedFormat('d M Y');
                })

                ->addColumn('bukti', function ($row) {
                    if (!$row->bukti_foto) {
                        return '<span class="text-muted">-</span>';
                    }

                    $url = route('pegawai.konten.bukti', $row->id);
                    $extension = strtolower(pathinfo($row->bukti_foto, PATHINFO_EXTENSION));

                    if ($extension === 'pdf') {
                        return '<button type="button" class="btn btn-sm btn-outline-danger btnLihatBukti"
                    data-url="' . $url . '" data-type="pdf">
                    <i class="bx bxs-file-pdf"></i> Lihat PDF
                </button>';
                    }

                    return '<button type="button" class="btn btn-sm btn-outline-primary btnLihatBukti"
                data-url="' . $url . '" data-type="image">
                <img src="' . $url . '" alt="bukti" style="width:28px;height:28px;object-fit:cover;border-radius:4px;vertical-align:middle;margin-right:4px;">
                Lihat Foto
            </button>';
                })

                // 🔥 LINK SOSMED
                ->addColumn('link_ig', function ($row) {
                    return $row->link_ig
                        ? '<a href="' . $row->link_ig . '" target="_blank" class="fw-semibold text-danger"><i class="bx bxl-instagram"></i></a>'
                        : '<span class="text-muted">-</span>';
                })
                ->addColumn('link_fb', function ($row) {
                    return $row->link_fb
                        ? '<a href="' . $row->link_fb . '" target="_blank" class="fw-semibold text-primary"><i class="bx bxl-facebook"></i></a>'
                        : '<span class="text-muted">-</span>';
                })
                ->addColumn('link_tiktok', function ($row) {
                    return $row->link_tiktok
                        ? '<a href="' . $row->link_tiktok . '" target="_blank" class="fw-semibold text-dark"><i class="bx bxl-tiktok"></i></a>'
                        : '<span class="text-muted">-</span>';
                })

                // 🔥 VERIFIER
                ->addColumn('verified_by', function ($row) {
                    return $row->verifier->name ?? '<span class="text-muted">Belum diverifikasi</span>';
                })

                // 🔥 STATUS
                ->addColumn('status', function ($row) {
                    $status = trim(strtolower($row->status_verifikasi));
                    return match ($status) {
                        'pending' => '<span class="badge bg-warning">Pending</span>',
                        'valid' => '<span class="badge bg-success">Valid</span>',
                        'ditolak' => '<span class="badge bg-danger">Ditolak</span>',
                        default => '<span class="badge bg-secondary">-</span>'
                    };
                })

                // 🔥 AKSI
                ->addColumn('aksi', function ($row) {
                    $status = trim(strtolower($row->status_verifikasi));
                    if ($status === 'pending') {
                        return '
                        <button class="btn btn-success btn-sm btnValid" data-id="' . $row->id . '">✔ Valid</button>
                        <button class="btn btn-danger btn-sm btnTolak" data-id="' . $row->id . '">✖ Tolak</button>';
                    }
                    return '<span class="text-muted">Selesai</span>';
                })

                ->rawColumns([
                    'bukti',
                    'link_ig',
                    'link_fb',
                    'link_tiktok',
                    'status',
                    'aksi',
                    'verified_by'
                ])
                ->make(true);
        }
        $ruangans = $user->ruangans;
        $pegawaiList = Pegawai::whereHas('absenkontens', function ($q) use ($userRuanganIds) {
            $q->whereIn('id_ruangan', $userRuanganIds);
        })
            ->with([
                'absenkontens' => function ($q) use ($userRuanganIds) {
                    $q->whereIn('id_ruangan', $userRuanganIds);
                }
            ])
            ->orderBy('name', 'asc')
            ->get();
        return view('Admin.Konten', compact(
            'ruangans',
            'pegawaiList'
        ));
    }

    public function valid(Request $request)
    {
        $data = absenkonten::findOrFail($request->id);
        $data->update([
            'status_verifikasi' => 'valid',
            'verified_by' => auth()->id(),
            'keterangan' => 'Konten sudah sesuai'
        ]);

        return response()->json(['success' => true]);
    }

    public function tolak(Request $request)
    {
        $data = absenkonten::findOrFail($request->id);
        $data->update([
            'status_verifikasi' => 'ditolak',
            'verified_by' => auth()->id(),
            'keterangan' => $request->keterangan
        ]);

        return response()->json(['success' => true]);
    }
}
