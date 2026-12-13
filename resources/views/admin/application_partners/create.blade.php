@extends('layouts.app')

@section('page-title', 'Create Application Partner - Print Form')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <a href="{{ route('application-partners.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 me-3">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-plus-circle-fill me-2 text-primary"></i>Create Application Partner (เพิ่มพันธมิตรแอปพลิเคชัน)
                        </h5>
                        <small class="text-muted">กรอกข้อมูล Application Partner และสร้าง Token สำหรับเชื่อมต่อระบบ</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                @if ($message = Session::get('error'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                        <strong><i class="bi bi-exclamation-triangle me-1"></i> กรุณาตรวจสอบข้อมูล:</strong>
                        <ul class="mb-0 mt-2 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form id="applicationPartnerForm" action="{{ route('application-partners.store') }}" method="POST" data-is-edit="false">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="application_id" class="form-label fw-bold">
                                Application ID <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control text-uppercase @error('application_id') is-invalid @enderror"
                                id="application_id"
                                name="application_id"
                                value="{{ old('application_id') }}"
                                maxlength="4"
                                placeholder="Ex. AP01"
                                autocorrect="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                aria-describedby="application_id_help"
                                @error('application_id') aria-invalid="true" @enderror
                                required
                            >
                            <small id="application_id_help" class="text-muted">สูงสุด 4 ตัวอักษร และต้องไม่ซ้ำในระบบ</small>
                        </div>
                        <div class="col-md-8">
                            <label for="application_code" class="form-label fw-bold">
                                Application Code <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('application_code') is-invalid @enderror"
                                id="application_code"
                                name="application_code"
                                value="{{ old('application_code') }}"
                                maxlength="255"
                                placeholder="Ex. CUSTOMS_EXP"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-describedby="application_code_help"
                                @error('application_code') aria-invalid="true" @enderror
                                required
                            >
                            <small id="application_code_help" class="text-muted">รหัสอ้างอิงแอปพลิเคชัน ต้องไม่ซ้ำกับที่มีในระบบ</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="application_name" class="form-label fw-bold">
                                Application Name (ชื่อแอปพลิเคชัน) <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('application_name') is-invalid @enderror"
                                id="application_name"
                                name="application_name"
                                value="{{ old('application_name') }}"
                                maxlength="255"
                                placeholder="Ex. Export Customs System"
                                @error('application_name') aria-invalid="true" @enderror
                                required
                            >
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label fw-bold">
                                Status (สถานะการใช้งาน) <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <select
                                class="form-select @error('status') is-invalid @enderror"
                                id="status"
                                name="status"
                                @error('status') aria-invalid="true" @enderror
                                required
                            >
                                <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>Active (เปิดใช้งาน)</option>
                                <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>Inactive (ปิดใช้งาน)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Token Section -->
                    <div class="p-3 bg-light border rounded-3 mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <label for="token" class="form-label fw-bold mb-0">
                                    <i class="bi bi-key-fill me-1 text-primary"></i>Token (รหัสลับสำหรับเชื่อมต่อ API) <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <small id="token_help" class="text-muted d-block">กดปุ่ม Generate Token เพื่อสร้างรหัสลับแบบสุ่มที่ปลอดภัย</small>
                            </div>
                            <button type="button" id="btnGenerateToken" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                <i class="bi bi-arrow-repeat me-1"></i> Generate Token
                            </button>
                        </div>

                        <div class="input-group">
                            <input
                                type="text"
                                class="form-control font-monospace @error('token') is-invalid @enderror"
                                id="token"
                                name="token"
                                value="{{ old('token') }}"
                                maxlength="500"
                                placeholder="คลิกปุ่ม Generate Token หรือระบุ Token"
                                autocomplete="off"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-describedby="token_help"
                                @error('token') aria-invalid="true" @enderror
                                required
                            >
                            <button
                                type="button"
                                id="btnToggleToken"
                                class="btn btn-outline-secondary"
                                aria-pressed="true"
                                aria-label="ซ่อนหรือแสดง Token"
                                title="ซ่อน/แสดง Token"
                            >
                                <i class="bi bi-eye-slash"></i>
                            </button>
                            <button
                                type="button"
                                id="btnCopyToken"
                                class="btn btn-outline-secondary"
                                aria-label="คัดลอก Token"
                                title="คัดลอก Token"
                            >
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('application-partners.index') }}" class="btn btn-light px-4 rounded-pill">Cancel</a>
                        <button type="submit" id="btnSubmitPartner" class="btn btn-primary px-4 shadow-sm rounded-pill">
                            <i class="bi bi-save me-1"></i> Create Partner
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('admin.application_partners.partials.token_script')
@endpush
