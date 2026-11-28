@extends('layouts.main')

@section('title', 'Upload Book - MyFlipbook')

@section('content')
    <style>
        #uploadProgressContainer {
            background: #f8f9fc;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e9ecef;
        }

        #uploadProgressBar {
            transition: width .2s ease;
        }

        #uploadButton:disabled {
            cursor: not-allowed;
            opacity: .7;
        }

        .upload-success {
            color: #198754;
        }

        .upload-error {
            color: #dc3545;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const uploadForm = document.getElementById('uploadForm');
            const pdfInput = document.getElementById('pdfInput');

            const uploadButton = document.getElementById('uploadButton');
            const uploadButtonText = document.getElementById('uploadButtonText');
            const cancelButton = document.getElementById('cancelButton');

            const progressContainer = document.getElementById('uploadProgressContainer');
            const progressBar = document.getElementById('uploadProgressBar');
            const percentage = document.getElementById('uploadPercentage');
            const status = document.getElementById('uploadStatus');
            const info = document.getElementById('uploadInfo');

            // Menampilkan nama file
            pdfInput.addEventListener('change', function() {
                const file = this.files[0];

                document.getElementById('fileName').textContent =
                    file ? 'Selected: ' + file.name : '';
            });

            uploadForm.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!uploadForm.reportValidity()) {
                    return;
                }

                const file = pdfInput.files[0];

                if (!file) {
                    return;
                }

                if (file.type !== 'application/pdf') {
                    alert('Please select a valid PDF file.');
                    return;
                }

                // Mulai loading
                uploadButton.disabled = true;
                cancelButton.classList.add('disabled');

                uploadButtonText.textContent = 'Uploading...';

                uploadButton.querySelector('i').className =
                    'spinner-border spinner-border-sm me-2';

                progressContainer.style.display = 'block';

                status.textContent = 'Uploading PDF...';
                info.textContent = 'Please do not close this page.';

                const formData = new FormData(uploadForm);

                const xhr = new XMLHttpRequest();

                xhr.open('POST', uploadForm.action, true);

                // CSRF Laravel
                xhr.setRequestHeader(
                    'X-CSRF-TOKEN',
                    uploadForm.querySelector('input[name="_token"]').value
                );

                // Progress upload
                xhr.upload.addEventListener('progress', function(event) {

                    if (event.lengthComputable) {

                        const percent = Math.round(
                            (event.loaded / event.total) * 100
                        );

                        progressBar.style.width = percent + '%';
                        percentage.textContent = percent + '%';

                        const uploadedMB = (
                            event.loaded / (1024 * 1024)
                        ).toFixed(2);

                        const totalMB = (
                            event.total / (1024 * 1024)
                        ).toFixed(2);

                        info.textContent =
                            uploadedMB + ' MB / ' + totalMB + ' MB uploaded';

                        if (percent >= 100) {
                            status.textContent = 'Processing server response...';
                            info.textContent = 'Upload finished. Waiting for server...';
                        }
                    }
                });

                // Jika berhasil
                xhr.addEventListener('load', function() {

                    if (xhr.status >= 200 && xhr.status < 400) {

                        if (xhr.responseURL) {
                            window.location.href = xhr.responseURL;
                            return;
                        }

                        status.textContent = 'Upload completed!';
                        percentage.textContent = '100%';
                        progressBar.style.width = '100%';

                    } else {

                        showError(
                            'Upload failed. Please check your file and try again.'
                        );
                    }
                });

                // Jika koneksi gagal
                xhr.addEventListener('error', function() {
                    showError('Network error. Please check your connection.');
                });

                xhr.addEventListener('timeout', function() {
                    showError('Upload timed out. Please try again.');
                });

                xhr.timeout = 0;

                xhr.send(formData);

                function showError(message) {

                    status.textContent = 'Upload failed';
                    status.classList.add('upload-error');

                    info.textContent = message;

                    progressBar.classList.remove('progress-bar-animated');
                    progressBar.classList.add('bg-danger');

                    uploadButton.disabled = false;
                    cancelButton.classList.remove('disabled');

                    uploadButton.querySelector('i').className =
                        'bi bi-cloud-arrow-up me-1';

                    uploadButtonText.textContent = 'Try Again';
                }

            });

        });
    </script>

    <div class="container-fluid py-4">

        <div class="mb-4">
            <a href="{{ route('books.index') }}" class="text-decoration-none text-muted">
                <i class="bi bi-arrow-left"></i> Back to My Library
            </a>

            <h3 class="fw-bold mt-3 mb-1">Upload New Book</h3>
            <p class="text-muted">
                Upload your PDF and turn it into a digital flipbook.
            </p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('books.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">


                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Book Title
                        </label>

                        <input type="text" name="title" class="form-control" value="{{ old('title') }}"
                            placeholder="Example: English Grammar" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Select Folder
                        </label>

                        <select name="folder_id" class="form-select">
                            <option value="">No Folder</option>

                            @foreach ($folders as $folder)
                                <option value="{{ $folder->id }}" {{ old('folder_id') == $folder->id ? 'selected' : '' }}>
                                    {{ $folder->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Description
                        </label>

                        <textarea name="description" class="form-control" rows="3" placeholder="Book description...">{{ old('description') }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            PDF File
                        </label>

                        <div class="upload-area text-center p-5 rounded-3">
                            <i class="bi bi-file-earmark-pdf display-4 text-danger"></i>

                            <h6 class="fw-bold mt-3">
                                Choose your PDF file
                            </h6>

                            <p class="text-muted small">
                                PDF format only. Maximum size 1GB.
                            </p>

                            <input type="file" name="pdf" id="pdfInput" class="form-control"
                                accept="application/pdf,.pdf" required>

                            <div id="fileName" class="small text-success mt-2"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('books.index') }}" class="btn btn-light" id="cancelButton">
                            Cancel
                        </a>

                        <button type="submit" class="btn btn-primary" id="uploadButton">
                            <i class="bi bi-cloud-arrow-up me-1"></i>
                            <span id="uploadButtonText">Upload Book</span>
                        </button>
                    </div>

                </form>
                {{-- UPLOAD PROGRESS --}}
                <div id="uploadProgressContainer" class="mt-4" style="display: none;">

                    <div class="d-flex justify-content-between mb-2">
                        <span class="fw-semibold" id="uploadStatus">
                            Preparing upload...
                        </span>

                        <span class="fw-bold text-primary" id="uploadPercentage">
                            0%
                        </span>
                    </div>

                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="uploadProgressBar"
                            role="progressbar" style="width: 0%">
                        </div>
                    </div>

                    <p class="text-muted small mt-2 mb-0" id="uploadInfo">
                        Please wait while your book is uploading.
                    </p>

                </div>
            </div>
        </div>

    </div>

@endsection

@push('styles')
    <style>
        .upload-area {
            background: #fafbfc;
            border: 2px dashed #d5d9e0;
        }

        .upload-area:hover {
            border-color: #6c63ff;
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.getElementById('pdfInput').addEventListener('change', function() {
            const file = this.files[0];

            document.getElementById('fileName').textContent =
                file ? 'Selected: ' + file.name : '';
        });
    </script>
@endpush
