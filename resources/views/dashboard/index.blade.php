@extends('layouts.main')
@section('content')
<div class="main-content">

        <div class="topbar d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1 fw-bold">Dashboard</h5>
                <small class="text-muted">Welcome back to MyFlipbook!</small>
            </div>

            <div class="fw-semibold">
                <i class="bi bi-person-circle me-2"></i>
                {{ Auth::user()->name }}
            </div>
        </div>

        <div class="mb-4">
            <h3 class="fw-bold">Overview</h3>
            <p class="text-muted">Manage your digital books in one place.</p>
        </div>

        <div class="row g-3">

            <div class="col-md-4">
                <div class="stat-card shadow-sm">
                    <div class="text-muted mb-2">
                        Total Books
                    </div>
                    <h2 class="fw-bold mb-0">0</h2>
                    <i class="bi bi-book text-primary fs-3"></i>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card shadow-sm">
                    <div class="text-muted mb-2">
                        Total Views
                    </div>
                    <h2 class="fw-bold mb-0">0</h2>
                    <i class="bi bi-eye text-success fs-3"></i>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card shadow-sm">
                    <div class="text-muted mb-2">
                        Categories
                    </div>
                    <h2 class="fw-bold mb-0">0</h2>
                    <i class="bi bi-folder text-warning fs-3"></i>
                </div>
            </div>

        </div>

        <div class="card border-0 shadow-sm mt-4 p-4">
            <h5 class="fw-bold">Welcome to MyFlipbook</h5>
            <p class="text-muted mb-3">
                Your digital publishing workspace is ready.
                Start by uploading your first PDF book.
            </p>

            <div>
                <button class="btn btn-dark" disabled>
                    <i class="bi bi-cloud-upload me-2"></i>
                    Upload Book (Coming Soon)
                </button>
            </div>
        </div>

    </div>
    @endsection