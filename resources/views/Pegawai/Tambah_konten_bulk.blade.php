@extends('_layouts.layouts')

@section('content')
    <style>
        .card-form {
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .form-control,
        .form-select {
            border-radius: 10px;
        }

        .upload-box {
            border: 2px dashed #dcdcdc;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
        }

        .upload-box:hover {
            border-color: #696cff;
            background: #f9f9ff;
        }

        .preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }

        .preview-item {
            position: relative;
            border: 1px solid #e6e6e6;
            border-radius: 10px;
            padding: 8px;
            background: #fafafa;
            text-align: center;
        }

        .preview-thumb {
            width: 100%;
            height: 90px;
            object-fit: cover;
            border-radius: 8px;
            display: block;
        }

        .preview-pdf-badge {
            width: 100%;
            height: 90px;
            border-radius: 8px;
            background: #fff5f5;
            color: #dc3545;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .preview-name {
            font-size: 0.72rem;
            margin-top: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #333;
        }

        .preview-size {
            font-size: 0.68rem;
            color: #888;
        }

        .btn-remove-item {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: none;
            background: rgba(220, 53, 69, 0.9);
            color: #fff;
            font-size: 13px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .input-group-text {
            border-radius: 10px 0 0 10px;
        }

        .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }

        .input-group:focus-within {
            box-shadow: 0 0 0 2px rgba(105, 108, 255, 0.2);
            border-radius: 10px;
        }

        .btn-kirim {
            background-color: #28a745;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            padding: 12px 24px;
            box-shadow: 0 6px 16px rgba(40, 167, 69, 0.4);
            transition: all 0.25s ease;
        }

        .btn-kirim:hover {
            background-color: #218838;
            color: #fff;
        }
    </style>

    {{-- CDN FontAwesome & SweetAlert2 --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <div class="container-xxl container-p-y">

        <div class="mb-4">
            <h4 class="fw-bold">📸 Upload Banyak Absen Konten</h4>
            <small class="text-muted">Upload hingga 30 bukti sekaligus dengan tanggal, ruangan & link sosial media yang sama</small>
        </div>

        <div class="card card-form">
            <div class="card-body">

                <form id="formKontenBulk" action="{{ route('pegawai.konten.bulk.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf

                    {{-- Tanggal --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control"
                            min="{{ now('Asia/Jakarta')->subDays(3)->format('Y-m-d') }}"
                            max="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required>
                    </div>

                    {{-- Ruangan --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ruangan (Opsional)</label>
                        <select name="id_ruangan" id="id_ruangan" class="form-select">
                            <option value="">-- Pilih Ruangan --</option>
                            @foreach ($ruangans as $ruangan)
                                <option value="{{ $ruangan->id }}">{{ $ruangan->nama_ruangan }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Upload Multiple --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Upload Bukti (Banyak File) <span class="text-danger">*</span></label>

                        <div class="upload-box" id="uploadTrigger">
                            <i class="bx bx-cloud-upload fs-1 text-primary"></i>
                            <p class="mb-1 mt-2">Klik untuk pilih satu atau banyak file</p>
                            <small class="text-muted">JPG, PNG, HEIC, PDF (Maks. 30 file, maks. 10MB/file)</small>
                        </div>

                        <input type="file" id="bukti_foto"
                            accept=".jpg,.jpeg,.png,.heic,.heif,.pdf,image/jpeg,image/png,image/heic,image/heif,application/pdf"
                            class="d-none" multiple>

                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <small class="text-muted fw-semibold" id="fileCountText">0 / 30 file dipilih</small>
                            <button type="button" id="btnClearAll" class="btn btn-sm btn-outline-danger d-none">
                                Hapus Semua
                            </button>
                        </div>

                        <div id="previewGrid" class="preview-grid"></div>
                    </div>

                    {{-- Instagram --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Instagram</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fab fa-instagram text-danger"></i>
                            </span>
                            <input type="url" name="link_ig" id="link_ig" class="form-control"
                                placeholder="https://instagram.com/...">
                        </div>
                    </div>

                    {{-- Facebook --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Facebook</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fab fa-facebook text-primary"></i>
                            </span>
                            <input type="url" name="link_fb" id="link_fb" class="form-control"
                                placeholder="https://facebook.com/...">
                        </div>
                    </div>

                    {{-- TikTok --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">TikTok</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fab fa-tiktok"></i>
                            </span>
                            <input type="url" name="link_tiktok" id="link_tiktok" class="form-control"
                                placeholder="https://tiktok.com/...">
                        </div>
                    </div>

                    {{-- BUTTON --}}
                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('pegawai.konten.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                            ⬅ Kembali
                        </a>

                        <button type="submit" class="btn btn-kirim" id="btnSimpan">
                            💾 Simpan
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/heic-to@1.5.2/dist/iife/heic-to.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $('#id_ruangan').select2({
                theme: 'bootstrap-5',
                placeholder: '-- Pilih Ruangan --',
                allowClear: true,
                width: '100%'
            });

            const MAX_FILES = 30;
            const MAX_SIZE = 10 * 1024 * 1024;
            const BATCH_SIZE = 2;
            const VALID_TYPES = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
            const EXT_MIME_MAP = {
                jpg: 'image/jpeg',
                jpeg: 'image/jpeg',
                png: 'image/png',
                pdf: 'application/pdf'
            };

            const fileInput = document.getElementById('bukti_foto');
            const uploadTrigger = document.getElementById('uploadTrigger');
            const previewGrid = document.getElementById('previewGrid');
            const fileCountText = document.getElementById('fileCountText');
            const btnClearAll = document.getElementById('btnClearAll');
            const form = document.getElementById('formKontenBulk');
            const btnSimpan = document.getElementById('btnSimpan');

            let selectedFiles = [];
            let nextFileId = 1;
            let isProcessingFiles = false;
            let isUploading = false;

            function formatSize(bytes) {
                if (bytes >= 1024 * 1024) {
                    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
                }
                return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }

            function escapeHtml(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function renderPreview() {
                fileCountText.textContent = selectedFiles.length + ' / ' + MAX_FILES + ' file dipilih';
                btnClearAll.classList.toggle('d-none', selectedFiles.length === 0 || isUploading);
                previewGrid.innerHTML = '';

                selectedFiles.forEach(function(item) {
                    const card = document.createElement('div');
                    card.className = 'preview-item';

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'btn-remove-item';
                    removeBtn.textContent = '×';
                    removeBtn.title = 'Hapus file';
                    removeBtn.disabled = isUploading;
                    removeBtn.addEventListener('click', function() {
                        if (isUploading) return;
                        URL.revokeObjectURL(item.previewUrl);
                        selectedFiles = selectedFiles.filter(function(f) {
                            return f.id !== item.id;
                        });
                        renderPreview();
                    });
                    card.appendChild(removeBtn);

                    if (item.isPdf) {
                        const pdfBox = document.createElement('div');
                        pdfBox.className = 'preview-pdf-badge';

                        const icon = document.createElement('i');
                        icon.className = 'bx bxs-file-pdf fs-1';
                        pdfBox.appendChild(icon);

                        const label = document.createElement('span');
                        label.textContent = 'PDF';
                        pdfBox.appendChild(label);

                        card.appendChild(pdfBox);
                    } else {
                        const img = document.createElement('img');
                        img.className = 'preview-thumb';
                        img.src = item.previewUrl;
                        img.alt = item.file.name;
                        card.appendChild(img);
                    }

                    const nameEl = document.createElement('div');
                    nameEl.className = 'preview-name';
                    nameEl.title = item.file.name;
                    nameEl.textContent = item.file.name;
                    card.appendChild(nameEl);

                    const sizeEl = document.createElement('div');
                    sizeEl.className = 'preview-size';
                    sizeEl.textContent = formatSize(item.file.size);
                    card.appendChild(sizeEl);

                    previewGrid.appendChild(card);
                });
            }

            uploadTrigger.addEventListener('click', function() {
                if (isProcessingFiles || isUploading) return;
                if (selectedFiles.length >= MAX_FILES) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Batas Maksimal Tercapai',
                        text: 'Maksimal ' + MAX_FILES + ' file dalam sekali upload.',
                        confirmButtonColor: '#28a745'
                    });
                    return;
                }
                fileInput.click();
            });

            btnClearAll.addEventListener('click', function() {
                if (isUploading) return;
                selectedFiles.forEach(function(item) {
                    URL.revokeObjectURL(item.previewUrl);
                });
                selectedFiles = [];
                renderPreview();
            });

            fileInput.addEventListener('change', async function(e) {
                const incoming = Array.from(e.target.files || []);
                fileInput.value = '';
                if (incoming.length === 0) return;

                const remainingSlots = MAX_FILES - selectedFiles.length;
                if (remainingSlots <= 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Batas Maksimal Tercapai',
                        text: 'Maksimal ' + MAX_FILES + ' file dalam sekali upload.',
                        confirmButtonColor: '#28a745'
                    });
                    return;
                }

                const filesToProcess = incoming.slice(0, remainingSlots);
                const skippedMessages = [];
                if (incoming.length > remainingSlots) {
                    skippedMessages.push((incoming.length - remainingSlots) + ' file dilewati karena batas maksimal ' + MAX_FILES + ' file.');
                }

                isProcessingFiles = true;
                btnSimpan.disabled = true;
                btnSimpan.innerHTML = '⏳ Memproses File...';

                try {
                    for (const rawFile of filesToProcess) {
                        let file = rawFile;
                        const extension = (file.name.split('.').pop() || '').toLowerCase();
                        const isHeic =
                            extension === 'heic' ||
                            extension === 'heif' ||
                            file.type === 'image/heic' ||
                            file.type === 'image/heif';

                        try {
                            if (isHeic) {
                                const jpegBlob = await HeicTo({
                                    blob: file,
                                    type: 'image/jpeg',
                                    quality: 0.90
                                });

                                file = new File(
                                    [jpegBlob],
                                    file.name.replace(/\.[^/.]+$/, '') + '.jpg', {
                                        type: 'image/jpeg',
                                        lastModified: Date.now()
                                    }
                                );
                            }

                            const effectiveType = file.type || EXT_MIME_MAP[extension] || '';
                            if (!VALID_TYPES.includes(effectiveType)) {
                                skippedMessages.push(rawFile.name + ': format tidak didukung');
                                continue;
                            }

                            if (file.size > MAX_SIZE) {
                                skippedMessages.push(rawFile.name + ': ukuran melebihi 10MB');
                                continue;
                            }

                            const buffer = await file.arrayBuffer();
                            const stableFile = new File(
                                [buffer],
                                file.name, {
                                    type: effectiveType,
                                    lastModified: Date.now()
                                }
                            );

                            const previewUrl = URL.createObjectURL(stableFile);
                            selectedFiles.push({
                                id: nextFileId++,
                                file: stableFile,
                                previewUrl: previewUrl,
                                isPdf: effectiveType === 'application/pdf'
                            });
                        } catch (err) {
                            console.error('Gagal memproses file:', rawFile.name, err);
                            skippedMessages.push(rawFile.name + ': gagal dibaca/dikonversi');
                        }
                    }
                } finally {
                    isProcessingFiles = false;
                    btnSimpan.disabled = false;
                    btnSimpan.innerHTML = '💾 Simpan';
                    renderPreview();
                }

                if (skippedMessages.length > 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Sebagian File Dilewati',
                        html: '<ul class="text-start mb-0 ps-3">' +
                            skippedMessages.map(function(m) {
                                return '<li>' + escapeHtml(m) + '</li>';
                            }).join('') +
                            '</ul>',
                        confirmButtonColor: '#28a745'
                    });
                }
            });

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                if (isUploading || isProcessingFiles) return;

                const tanggalEl = document.getElementById('tanggal');
                if (!tanggalEl.value || selectedFiles.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Form Belum Lengkap',
                        text: 'Mohon isi Tanggal dan pilih minimal 1 file bukti terlebih dahulu.',
                        confirmButtonColor: '#28a745'
                    });
                    return;
                }

                if (!form.reportValidity()) {
                    return;
                }

                const confirmResult = await Swal.fire({
                    title: 'Simpan ' + selectedFiles.length + ' Absen Konten?',
                    text: 'Pastikan data dan seluruh bukti yang dipilih sudah benar.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Ya, Simpan!',
                    cancelButtonText: 'Batal'
                });

                if (!confirmResult.isConfirmed) return;

                isUploading = true;
                btnSimpan.disabled = true;
                renderPreview();

                const queue = selectedFiles.slice();
                const total = queue.length;
                let processed = 0;
                let uploadedCount = 0;
                const failedItems = [];
                let authError = null;
                let formValidationError = null;

                Swal.fire({
                    title: 'Mengunggah Konten...',
                    html: '<p class="mb-2" id="uploadProgressText">Mengunggah 0 / ' + total + ' file...</p>' +
                        '<div class="progress" style="height: 18px;">' +
                        '<div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" ' +
                        'role="progressbar" style="width: 0%;">0%</div>' +
                        '</div>',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false
                });

                const formFieldKeys = ['tanggal', 'id_ruangan', 'link_ig', 'link_fb', 'link_tiktok'];
                const uploadUrl = "{{ route('pegawai.konten.bulk.store', [], false) }}";
                const csrfToken = "{{ csrf_token() }}";

                for (let i = 0; i < queue.length; i += BATCH_SIZE) {
                    const batch = queue.slice(i, i + BATCH_SIZE);
                    const fd = new FormData();
                    fd.append('tanggal', tanggalEl.value);
                    fd.append('id_ruangan', document.getElementById('id_ruangan').value || '');
                    fd.append('link_ig', document.getElementById('link_ig').value || '');
                    fd.append('link_fb', document.getElementById('link_fb').value || '');
                    fd.append('link_tiktok', document.getElementById('link_tiktok').value || '');

                    batch.forEach(function(item) {
                        fd.append('bukti_foto[]', item.file);
                    });

                    try {
                        const res = await fetch(uploadUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: fd
                        });

                        const rawText = await res.text();
                        let data = {};
                        try {
                            data = rawText ? JSON.parse(rawText) : {};
                        } catch (_) {}

                        if (res.ok) {
                            uploadedCount += batch.length;
                            const uploadedIds = new Set(batch.map(function(b) { return b.id; }));
                            selectedFiles = selectedFiles.filter(function(item) {
                                if (uploadedIds.has(item.id)) {
                                    URL.revokeObjectURL(item.previewUrl);
                                    return false;
                                }
                                return true;
                            });
                        } else if (res.status === 401 || res.status === 419) {
                            authError = data.message || 'Sesi login berakhir. Silakan muat ulang halaman dan login kembali.';
                            break;
                        } else if (res.status === 422 && data.errors) {
                            const formFieldErrors = [];
                            const fileErrors = [];

                            Object.keys(data.errors).forEach(function(key) {
                                const msgs = data.errors[key];
                                if (formFieldKeys.includes(key)) {
                                    formFieldErrors.push.apply(formFieldErrors, msgs);
                                } else {
                                    fileErrors.push.apply(fileErrors, msgs);
                                }
                            });

                            if (formFieldErrors.length > 0) {
                                formValidationError = formFieldErrors.join('\n');
                                break;
                            }

                            const errMsg = fileErrors.join(', ') || data.message || 'Validasi file gagal';
                            batch.forEach(function(item) {
                                failedItems.push(item.file.name + ': ' + errMsg);
                            });
                        } else {
                            const errMsg = data.message || ('Gagal mengunggah batch (HTTP ' + res.status + ')');
                            batch.forEach(function(item) {
                                failedItems.push(item.file.name + ': ' + errMsg);
                            });
                        }
                    } catch (err) {
                        console.error('Upload batch error:', err);
                        batch.forEach(function(item) {
                            failedItems.push(item.file.name + ': koneksi ke server terputus');
                        });
                    }

                    processed += batch.length;
                    const pct = Math.round((processed / total) * 100);
                    const textEl = document.getElementById('uploadProgressText');
                    const barEl = document.getElementById('uploadProgressBar');
                    if (textEl) textEl.textContent = 'Mengunggah ' + processed + ' / ' + total + ' file...';
                    if (barEl) {
                        barEl.style.width = pct + '%';
                        barEl.textContent = pct + '%';
                    }
                }

                isUploading = false;
                btnSimpan.disabled = false;
                renderPreview();

                if (authError) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Sesi Berakhir',
                        text: authError,
                        confirmButtonColor: '#28a745'
                    });
                    return;
                }

                if (formValidationError) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        text: formValidationError,
                        confirmButtonColor: '#28a745'
                    });
                    return;
                }

                if (failedItems.length === 0) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: uploadedCount + ' konten absen berhasil diunggah!',
                        confirmButtonColor: '#28a745',
                        timer: 2500
                    }).then(function() {
                        window.location.href = "{{ route('pegawai.konten.index', [], false) }}";
                    });
                    return;
                }

                Swal.fire({
                    icon: uploadedCount > 0 ? 'warning' : 'error',
                    title: uploadedCount > 0 ? 'Sebagian Berhasil Diunggah' : 'Upload Gagal',
                    html: '<p class="mb-2">' + uploadedCount + ' file berhasil, ' + failedItems.length +
                        ' file gagal (masih tersisa di daftar untuk dicoba ulang):</p>' +
                        '<ul class="text-start mb-0 ps-3">' +
                        failedItems.map(function(m) {
                            return '<li>' + escapeHtml(m) + '</li>';
                        }).join('') +
                        '</ul>',
                    confirmButtonColor: '#28a745'
                });
            });
        });
    </script>
@endpush
