@extends('layouts.app')

@section('page-title', 'Edit Company Profile: ' . $profile->profile_id . ' - Print Form')

@section('content')
@php
    $isCentralProfile = strtoupper(trim((string) $profile->profile_id)) === 'ZZ00';
@endphp
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center">
                    <a href="{{ route('company-profiles.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 me-3">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-pencil-square me-2 text-warning"></i>Edit Company Profile (แก้ไขข้อมูลโปรไฟล์บริษัท)
                        </h5>
                        <small class="text-muted">
                            Profile ID: {{ $profile->profile_id }}
                            @if($profile->created_at)
                                | Created: {{ $profile->created_at->format('d/m/Y H:i') }}
                            @endif
                            @if($profile->updated_at)
                                | Updated: {{ $profile->updated_at->format('d/m/Y H:i') }}
                            @endif
                        </small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if($isCentralProfile)
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">
                            <i class="bi bi-shield-lock me-1"></i>ส่วนกลาง
                        </span>
                    @endif
                    @if((int) ($profile->status ?? 0) === 1)
                        <span class="badge badge-modern badge-success-modern"><i class="bi bi-check-circle-fill me-1"></i>Active</span>
                    @else
                        <span class="badge badge-modern badge-danger-modern"><i class="bi bi-dash-circle-fill me-1"></i>Inactive</span>
                    @endif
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

                <form id="companyProfileForm" action="{{ route('company-profiles.update', $profile->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="profile_id" class="form-label fw-bold">
                                Profile ID <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control text-uppercase {{ $isCentralProfile ? 'bg-light' : '' }} @error('profile_id') is-invalid @enderror"
                                id="profile_id"
                                name="profile_id"
                                value="{{ old('profile_id', $profile->profile_id) }}"
                                maxlength="5"
                                autocorrect="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                aria-describedby="profile_id_help"
                                @error('profile_id') aria-invalid="true" @enderror
                                {{ $isCentralProfile ? 'readonly' : '' }}
                                required
                            >
                            <small id="profile_id_help" class="text-muted">
                                {{ $isCentralProfile ? 'รหัสโปรไฟล์ส่วนกลาง (ZZ00) ไม่สามารถเปลี่ยนแปลงได้' : 'สูงสุด 5 ตัวอักษร และต้องไม่ซ้ำกับที่มีในระบบ' }}
                            </small>
                        </div>
                        <div class="col-md-4">
                            <label for="profile_tax" class="form-label fw-bold">
                                Profile Tax (เลขประจำตัวผู้เสียภาษี) <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control font-monospace @error('profile_tax') is-invalid @enderror"
                                id="profile_tax"
                                name="profile_tax"
                                value="{{ old('profile_tax', $profile->profile_tax) }}"
                                maxlength="13"
                                placeholder="Ex. 0105551234567"
                                autocorrect="off"
                                spellcheck="false"
                                aria-describedby="profile_tax_help"
                                @error('profile_tax') aria-invalid="true" @enderror
                                required
                            >
                            <small id="profile_tax_help" class="text-muted">สูงสุด 13 ตัวอักษร</small>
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
                                <option value="1" {{ old('status', $profile->status ?? 0) == 1 ? 'selected' : '' }}>Active (เปิดใช้งาน)</option>
                                <option value="0" {{ old('status', $profile->status ?? 0) == 0 ? 'selected' : '' }}>Inactive (ปิดใช้งาน)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="remark" class="form-label fw-bold">
                            Remark (หมายเหตุ)
                        </label>
                        <textarea
                            class="form-control @error('remark') is-invalid @enderror"
                            id="remark"
                            name="remark"
                            rows="3"
                            maxlength="255"
                            placeholder="ระบุรายละเอียดหรือหมายเหตุเพิ่มเติม (สูงสุด 255 ตัวอักษร)"
                            @error('remark') aria-invalid="true" @enderror
                        >{{ old('remark', $profile->remark) }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('company-profiles.index') }}" class="btn btn-light px-4 rounded-pill">Cancel</a>
                        <button type="submit" class="btn btn-warning px-4 shadow-sm text-white rounded-pill">
                            <i class="bi bi-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const profileIdInput = document.getElementById('profile_id');
        if (profileIdInput && !profileIdInput.readOnly) {
            profileIdInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        }
    });
</script>
@endpush
