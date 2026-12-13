<?php

namespace App\Http\Controllers;

use App\Enums\Status;
use App\Http\Middleware\EnsureCentralProfile;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CompanyProfileController extends Controller
{
    /**
     * Display a listing of company profiles (Supports DataTables Server-Side AJAX).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            $draw = (int) $request->input('draw', 1);
            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $searchValue = trim((string) $request->input('search.value', ''));
            $orderColumnIndex = (int) $request->input('order.0.column', 1);
            $orderDir = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

            $query = Profile::query();
            $recordsTotal = Profile::count();

            if ($searchValue !== '') {
                $query->where(function ($q) use ($searchValue) {
                    $q->where('profile_id', 'like', "%{$searchValue}%")
                        ->orWhere('profile_tax', 'like', "%{$searchValue}%")
                        ->orWhere('remark', 'like', "%{$searchValue}%");

                    $lowerSearch = mb_strtolower($searchValue);
                    if ($lowerSearch === 'active' || $lowerSearch === 'เปิดใช้งาน') {
                        $q->orWhere('status', Status::Active->value);
                    } elseif ($lowerSearch === 'inactive' || $lowerSearch === 'ปิดใช้งาน') {
                        $q->orWhere('status', Status::InActive->value);
                    }
                });
            }

            $recordsFiltered = $query->count();

            // Column ordering map matching DataTables columns in index.blade.php
            $columnsMap = [
                0 => 'id',
                1 => 'profile_id',
                2 => 'profile_tax',
                3 => 'remark',
                4 => 'status',
                5 => 'created_at',
                6 => 'updated_at',
                7 => 'id',
            ];

            $orderColumn = $columnsMap[$orderColumnIndex] ?? 'profile_id';
            $query->orderBy($orderColumn, $orderDir);

            $profiles = $query->skip($start)->take($length)->get();
            $csrfToken = csrf_token();
            $canEdit = $request->user()?->can('EditCompanyProfile') ?? false;
            $canDelete = $request->user()?->can('DeleteCompanyProfile') ?? false;

            $data = [];
            foreach ($profiles as $index => $profile) {
                $isCentral = strtoupper(trim((string) $profile->profile_id)) === EnsureCentralProfile::CENTRAL_PROFILE_ID;
                $centralBadge = $isCentral
                    ? '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-1" style="font-size: 10.5px;"><i class="bi bi-shield-lock me-1"></i>ส่วนกลาง</span>'
                    : '';

                $profileIdHtml = '<span class="badge bg-light text-dark border px-2 py-1 fw-semibold" style="font-size: 12px;">'
                    . e($profile->profile_id)
                    . '</span>' . $centralBadge;

                $profileTaxHtml = !empty($profile->profile_tax)
                    ? '<span class="font-monospace text-dark" style="font-size: 13px;"><i class="bi bi-card-text me-1 text-muted"></i>' . e($profile->profile_tax) . '</span>'
                    : '<span class="text-muted small">-</span>';

                $remarkHtml = !empty($profile->remark)
                    ? '<span class="text-secondary" style="font-size: 13px;">' . e($profile->remark) . '</span>'
                    : '<span class="text-muted small">-</span>';

                if ((int) ($profile->status ?? Status::InActive->value) === Status::Active->value) {
                    $statusHtml = '<span class="badge badge-modern badge-success-modern"><i class="bi bi-check-circle-fill me-1"></i>Active</span>';
                } else {
                    $statusHtml = '<span class="badge badge-modern badge-danger-modern"><i class="bi bi-dash-circle-fill me-1"></i>Inactive</span>';
                }

                $createdAtHtml = $profile->created_at
                    ? '<span class="text-muted" style="font-size: 13px;">' . $profile->created_at->format('d/m/Y H:i') . '</span>'
                    : '<span class="text-muted">-</span>';

                $updatedAtHtml = $profile->updated_at
                    ? '<span class="text-muted" style="font-size: 13px;">' . $profile->updated_at->format('d/m/Y H:i') . '</span>'
                    : '<span class="text-muted">-</span>';

                $actionButtons = [];

                if ($canEdit) {
                    $editUrl = route('company-profiles.edit', $profile->id);
                    $actionButtons[] = '
                        <a href="' . $editUrl . '" class="btn-action btn-action-edit" title="แก้ไขข้อมูล Company Profile">
                            <i class="bi bi-pencil-square"></i>
                        </a>';
                }

                if ($canDelete) {
                    if ($isCentral) {
                        $actionButtons[] = '
                            <span class="d-inline-block" title="ไม่สามารถลบโปรไฟล์ส่วนกลาง (ZZ00) ได้">
                                <button type="button" class="btn-action btn-action-delete disabled opacity-50" disabled style="cursor: not-allowed;">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </span>';
                    } else {
                        $deleteUrl = route('company-profiles.destroy', $profile->id);
                        $actionButtons[] = '
                            <form action="' . $deleteUrl . '" method="POST" class="d-inline form-delete-profile" data-profile-id="' . e($profile->profile_id) . '">
                                <input type="hidden" name="_token" value="' . $csrfToken . '">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn-action btn-action-delete" title="ลบข้อมูล Company Profile">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>';
                    }
                }

                $actionHtml = !empty($actionButtons)
                    ? '<div class="d-flex justify-content-center align-items-center gap-1.5">' . implode('', $actionButtons) . '</div>'
                    : '<span class="text-muted small">-</span>';

                $data[] = [
                    'no' => $start + $index + 1,
                    'profile_id' => $profileIdHtml,
                    'profile_tax' => $profileTaxHtml,
                    'remark' => $remarkHtml,
                    'status' => $statusHtml,
                    'created_at' => $createdAtHtml,
                    'updated_at' => $updatedAtHtml,
                    'action' => $actionHtml,
                ];
            }

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data,
            ]);
        }

        return view('admin.company_profiles.index');
    }

    /**
     * Show the form for creating a new company profile.
     */
    public function create(): View
    {
        return view('admin.company_profiles.create');
    }

    /**
     * Store a newly created company profile in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'profile_id' => strtoupper(trim((string) $request->input('profile_id', ''))),
            'profile_tax' => trim((string) $request->input('profile_tax', '')),
            'remark' => trim((string) $request->input('remark', '')),
        ]);

        $validated = $request->validate([
            'profile_id' => [
                'required',
                'string',
                'max:5',
                Rule::unique('profiles', 'profile_id')->whereNull('deleted_at'),
            ],
            'profile_tax' => ['required', 'string', 'max:13'],
            'status' => ['required', 'integer', 'in:0,1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'profile_id.required' => 'กรุณากรอก Profile ID',
            'profile_id.max' => 'Profile ID ต้องมีความยาวไม่เกิน 5 ตัวอักษร',
            'profile_id.unique' => 'Profile ID นี้มีอยู่ในระบบแล้ว กรุณาระบุรหัสอื่น',
            'profile_tax.required' => 'กรุณากรอกเลขประจำตัวผู้เสียภาษี (Profile Tax)',
            'profile_tax.max' => 'เลขประจำตัวผู้เสียภาษี (Profile Tax) ต้องมีความยาวไม่เกิน 13 ตัวอักษร',
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
            'status.in' => 'สถานะการใช้งานไม่ถูกต้อง',
            'remark.max' => 'หมายเหตุต้องมีความยาวไม่เกิน 255 ตัวอักษร',
        ]);

        DB::beginTransaction();
        try {
            Profile::create([
                'profile_id' => $validated['profile_id'],
                'profile_tax' => $validated['profile_tax'],
                'status' => (int) $validated['status'],
                'remark' => $validated['remark'] !== '' ? $validated['remark'] : null,
            ]);

            DB::commit();

            return redirect()
                ->route('company-profiles.index')
                ->with('success', 'สร้างข้อมูล Company Profile สำเร็จ');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create company profile: ' . $e->getMessage(), ['exception' => $e]);

            return back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการสร้างข้อมูล Company Profile กรุณาลองใหม่อีกครั้ง');
        }
    }

    /**
     * Show the form for editing the specified company profile.
     */
    public function edit(int|string $companyProfile): View
    {
        $profile = Profile::findOrFail($companyProfile);

        return view('admin.company_profiles.edit', compact('profile'));
    }

    /**
     * Update the specified company profile in storage.
     */
    public function update(Request $request, int|string $companyProfile): RedirectResponse
    {
        $profile = Profile::findOrFail($companyProfile);
        $isCentral = strtoupper(trim((string) $profile->profile_id)) === EnsureCentralProfile::CENTRAL_PROFILE_ID;

        $normalizedProfileId = $isCentral
            ? EnsureCentralProfile::CENTRAL_PROFILE_ID
            : strtoupper(trim((string) $request->input('profile_id', '')));

        $request->merge([
            'profile_id' => $normalizedProfileId,
            'profile_tax' => trim((string) $request->input('profile_tax', '')),
            'remark' => trim((string) $request->input('remark', '')),
        ]);

        $validated = $request->validate([
            'profile_id' => [
                'required',
                'string',
                'max:5',
                Rule::unique('profiles', 'profile_id')
                    ->ignore($profile->id)
                    ->whereNull('deleted_at'),
            ],
            'profile_tax' => ['required', 'string', 'max:13'],
            'status' => ['required', 'integer', 'in:0,1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'profile_id.required' => 'กรุณากรอก Profile ID',
            'profile_id.max' => 'Profile ID ต้องมีความยาวไม่เกิน 5 ตัวอักษร',
            'profile_id.unique' => 'Profile ID นี้มีอยู่ในระบบแล้ว กรุณาระบุรหัสอื่น',
            'profile_tax.required' => 'กรุณากรอกเลขประจำตัวผู้เสียภาษี (Profile Tax)',
            'profile_tax.max' => 'เลขประจำตัวผู้เสียภาษี (Profile Tax) ต้องมีความยาวไม่เกิน 13 ตัวอักษร',
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
            'status.in' => 'สถานะการใช้งานไม่ถูกต้อง',
            'remark.max' => 'หมายเหตุต้องมีความยาวไม่เกิน 255 ตัวอักษร',
        ]);

        DB::beginTransaction();
        try {
            $profile->update([
                'profile_id' => $validated['profile_id'],
                'profile_tax' => $validated['profile_tax'],
                'status' => (int) $validated['status'],
                'remark' => $validated['remark'] !== '' ? $validated['remark'] : null,
            ]);

            DB::commit();

            return redirect()
                ->route('company-profiles.index')
                ->with('success', 'อัปเดตข้อมูล Company Profile สำเร็จ');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update company profile: ' . $e->getMessage(), [
                'profile_id' => $companyProfile,
                'exception' => $e,
            ]);

            return back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล Company Profile กรุณาลองใหม่อีกครั้ง');
        }
    }

    /**
     * Remove the specified company profile from storage (Soft Delete).
     */
    public function destroy(int|string $companyProfile): RedirectResponse
    {
        $profile = Profile::findOrFail($companyProfile);

        if (strtoupper(trim((string) $profile->profile_id)) === EnsureCentralProfile::CENTRAL_PROFILE_ID) {
            return redirect()
                ->route('company-profiles.index')
                ->with('error', 'ไม่สามารถลบข้อมูล Company Profile ส่วนกลาง (ZZ00) ได้');
        }

        DB::beginTransaction();
        try {
            $profile->delete();
            DB::commit();

            return redirect()
                ->route('company-profiles.index')
                ->with('success', 'ลบข้อมูล Company Profile สำเร็จ');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete company profile: ' . $e->getMessage(), [
                'profile_id' => $companyProfile,
                'exception' => $e,
            ]);

            return redirect()
                ->route('company-profiles.index')
                ->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล Company Profile กรุณาลองใหม่อีกครั้ง');
        }
    }
}
