<?php

namespace App\Http\Controllers;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ApplicationPartnerController extends Controller
{
    /**
     * Display a listing of application partners (Supports DataTables Server-Side AJAX).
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

            $query = ApplicationPartner::query();
            $recordsTotal = ApplicationPartner::count();

            if ($searchValue !== '') {
                $query->where(function ($q) use ($searchValue) {
                    $q->where('application_id', 'like', "%{$searchValue}%")
                        ->orWhere('application_name', 'like', "%{$searchValue}%")
                        ->orWhere('application_code', 'like', "%{$searchValue}%");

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
                0 => 'application_id',
                1 => 'application_id',
                2 => 'application_name',
                3 => 'application_code',
                4 => 'token',
                5 => 'status',
                6 => 'created_at',
                7 => 'updated_at',
                8 => 'application_id',
            ];

            $orderColumn = $columnsMap[$orderColumnIndex] ?? 'application_id';
            $query->orderBy($orderColumn, $orderDir);

            $partners = $query->skip($start)->take($length)->get();
            $canEdit = $request->user()?->can('EditApplicationPartner') ?? false;

            $data = [];
            foreach ($partners as $index => $partner) {
                $appIdHtml = '<span class="badge bg-light text-dark border px-2 py-1 fw-semibold" style="font-size: 12px;">'
                    . e($partner->application_id)
                    . '</span>';

                $displayName = $partner->application_name ?: '-';
                $initial = mb_strtoupper(mb_substr($displayName !== '-' ? $displayName : 'A', 0, 1));
                $appNameHtml = '
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle d-flex justify-content-center align-items-center me-2 fw-bold text-white shadow-sm flex-shrink-0" style="width: 36px; height: 36px; font-size: 13px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                            ' . e($initial) . '
                        </div>
                        <div class="fw-semibold text-dark" style="font-size: 13.5px;">' . e($displayName) . '</div>
                    </div>';

                $appCodeHtml = !empty($partner->application_code)
                    ? '<span class="badge badge-modern badge-primary-modern"><i class="bi bi-code-slash me-1"></i>' . e($partner->application_code) . '</span>'
                    : '<span class="text-muted small">-</span>';

                $rawToken = (string) ($partner->token ?? '');
                if ($rawToken !== '') {
                    $maskedToken = mb_strlen($rawToken) > 8
                        ? '••••••••' . mb_substr($rawToken, -6)
                        : '••••••••';
                    $tokenHtml = '<span class="font-monospace text-secondary small"><i class="bi bi-key-fill me-1 text-primary"></i>' . e($maskedToken) . '</span>';
                } else {
                    $tokenHtml = '<span class="text-muted small">ยังไม่ได้กำหนด</span>';
                }

                if ((int) ($partner->status ?? Status::InActive->value) === Status::Active->value) {
                    $statusHtml = '<span class="badge badge-modern badge-success-modern"><i class="bi bi-check-circle-fill me-1"></i>Active</span>';
                } else {
                    $statusHtml = '<span class="badge badge-modern badge-danger-modern"><i class="bi bi-dash-circle-fill me-1"></i>Inactive</span>';
                }

                $createdAtHtml = $partner->created_at
                    ? '<span class="text-muted" style="font-size: 13px;">' . $partner->created_at->format('d/m/Y H:i') . '</span>'
                    : '<span class="text-muted">-</span>';

                $updatedAtHtml = $partner->updated_at
                    ? '<span class="text-muted" style="font-size: 13px;">' . $partner->updated_at->format('d/m/Y H:i') . '</span>'
                    : '<span class="text-muted">-</span>';

                $actionHtml = '<span class="text-muted small">-</span>';
                if ($canEdit) {
                    $editUrl = route('application-partners.edit', $partner->application_id);
                    $actionHtml = '
                        <div class="d-flex justify-content-center align-items-center gap-1.5">
                            <a href="' . $editUrl . '" class="btn-action btn-action-edit" title="แก้ไขข้อมูล Application Partner">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </div>';
                }

                $data[] = [
                    'no' => $start + $index + 1,
                    'application_id' => $appIdHtml,
                    'application_name' => $appNameHtml,
                    'application_code' => $appCodeHtml,
                    'token' => $tokenHtml,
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

        return view('admin.application_partners.index');
    }

    /**
     * Show the form for creating a new application partner.
     */
    public function create(): View
    {
        return view('admin.application_partners.create');
    }

    /**
     * Store a newly created application partner in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'application_id' => strtoupper(trim((string) $request->input('application_id', ''))),
            'application_name' => trim((string) $request->input('application_name', '')),
            'application_code' => trim((string) $request->input('application_code', '')),
            'token' => trim((string) $request->input('token', '')),
        ]);

        $validated = $request->validate([
            'application_id' => [
                'required',
                'string',
                'max:4',
                Rule::unique('application_partners', 'application_id'),
            ],
            'application_name' => ['required', 'string', 'max:255'],
            'application_code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('application_partners', 'application_code'),
            ],
            'token' => ['required', 'string', 'max:500'],
            'status' => ['required', 'integer', 'in:0,1'],
        ], [
            'application_id.required' => 'กรุณากรอก Application ID',
            'application_id.max' => 'Application ID ต้องมีความยาวไม่เกิน 4 ตัวอักษร',
            'application_id.unique' => 'Application ID นี้มีอยู่ในระบบแล้ว กรุณาระบุรหัสอื่น',
            'application_name.required' => 'กรุณากรอก Application Name',
            'application_name.max' => 'Application Name ต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'application_code.required' => 'กรุณากรอก Application Code',
            'application_code.max' => 'Application Code ต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'application_code.unique' => 'Application Code นี้มีอยู่ในระบบแล้ว กรุณาระบุรหัสอื่น',
            'token.required' => 'กรุณากรอกหรือกดสร้าง Token',
            'token.max' => 'Token ต้องมีความยาวไม่เกิน 500 ตัวอักษร',
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
        ]);

        DB::beginTransaction();
        try {
            ApplicationPartner::create([
                'application_id' => $validated['application_id'],
                'application_name' => $validated['application_name'],
                'application_code' => $validated['application_code'],
                'token' => $validated['token'],
                'status' => (int) $validated['status'],
            ]);

            DB::commit();

            return redirect()
                ->route('application-partners.index')
                ->with('success', 'สร้างข้อมูล Application Partner สำเร็จ');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create application partner: ' . $e->getMessage(), ['exception' => $e]);

            return back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการสร้างข้อมูล Application Partner กรุณาลองใหม่อีกครั้ง');
        }
    }

    /**
     * Show the form for editing the specified application partner.
     */
    public function edit(string $applicationPartner): View
    {
        $partner = ApplicationPartner::findOrFail($applicationPartner);

        return view('admin.application_partners.edit', compact('partner'));
    }

    /**
     * Update the specified application partner in storage.
     */
    public function update(Request $request, string $applicationPartner): RedirectResponse
    {
        $partner = ApplicationPartner::findOrFail($applicationPartner);
        $originalId = $partner->application_id;

        $request->merge([
            'application_id' => strtoupper(trim((string) $request->input('application_id', $originalId))),
            'application_name' => trim((string) $request->input('application_name', '')),
            'application_code' => trim((string) $request->input('application_code', '')),
            'token' => trim((string) $request->input('token', '')),
        ]);

        $validated = $request->validate([
            'application_id' => [
                'required',
                'string',
                'max:4',
                Rule::unique('application_partners', 'application_id')->ignore($originalId, 'application_id'),
            ],
            'application_name' => ['required', 'string', 'max:255'],
            'application_code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('application_partners', 'application_code')->ignore($originalId, 'application_id'),
            ],
            'token' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'integer', 'in:0,1'],
        ], [
            'application_id.required' => 'กรุณากรอก Application ID',
            'application_id.max' => 'Application ID ต้องมีความยาวไม่เกิน 4 ตัวอักษร',
            'application_id.unique' => 'Application ID นี้มีอยู่ในระบบแล้ว กรุณาระบุรหัสอื่น',
            'application_name.required' => 'กรุณากรอก Application Name',
            'application_name.max' => 'Application Name ต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'application_code.required' => 'กรุณากรอก Application Code',
            'application_code.max' => 'Application Code ต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'application_code.unique' => 'Application Code นี้มีอยู่ในระบบแล้ว กรุณาระบุรหัสอื่น',
            'token.max' => 'Token ต้องมีความยาวไม่เกิน 500 ตัวอักษร',
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
        ]);

        DB::beginTransaction();
        try {
            $updateData = [
                'application_id' => $validated['application_id'],
                'application_name' => $validated['application_name'],
                'application_code' => $validated['application_code'],
                'status' => (int) $validated['status'],
            ];

            if ($validated['token'] !== '') {
                $updateData['token'] = $validated['token'];
            }

            $partner->fill($updateData);
            $partner->save();

            DB::commit();

            return redirect()
                ->route('application-partners.index')
                ->with('success', 'อัปเดตข้อมูล Application Partner สำเร็จ');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update application partner: ' . $e->getMessage(), [
                'application_id' => $applicationPartner,
                'exception' => $e,
            ]);

            return back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล Application Partner กรุณาลองใหม่อีกครั้ง');
        }
    }
}
