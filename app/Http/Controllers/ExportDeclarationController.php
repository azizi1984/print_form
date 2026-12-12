<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\FormTemplate;
use App\Models\ProfileTemplate;
use App\Models\HeaderTemplate;
use App\Models\DetailTemplate;
use App\Models\FooterTemplate;
use App\Policies\TemplatePolicy;

class ExportDeclarationController extends Controller
{
    /**
     * ดึง profile_id ของผู้ใช้ปัจจุบัน
     */
    private function getUserProfileId(): string
    {
        return Auth::user()->profile_id ?? TemplatePolicy::CENTRAL_PROFILE_ID;
    }

    /**
     * ค้นหา Profile Template ที่ผู้ใช้มีสิทธิ์เข้าถึง (ของโปรไฟล์ตนเอง หรือ ส่วนกลาง ZZ00)
     */
    private function findAccessibleProfileTemplate($id): ?ProfileTemplate
    {
        $userProfileId = $this->getUserProfileId();

        return ProfileTemplate::where('profile_template_id', $id)
            ->whereIn('profile_id', array_unique(array_filter([$userProfileId, TemplatePolicy::CENTRAL_PROFILE_ID])))
            ->first();
    }

    /**
     * ตรวจสอบสิทธิ์ว่าสามารถแก้ไขหรือลบ Profile Template นี้ได้หรือไม่ผ่าน TemplatePolicy
     */
    private function canModifyProfileTemplate(ProfileTemplate $template): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return app(TemplatePolicy::class)->update($user, $template);
    }

    public function index()
    {
        $userProfileId = $this->getUserProfileId();
        $allowedProfiles = array_unique(array_filter([$userProfileId, 'ZZ00']));

        $profileTemplates = ProfileTemplate::with(['headerTemplate', 'detailTemplate', 'footerTemplate'])
            ->whereIn('profile_id', $allowedProfiles)
            ->orderByRaw("CASE WHEN profile_id = 'ZZ00' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        // ดึง Header, Detail, Footer Template ของโปรไฟล์ผู้ใช้เอง และเทมเพลตมาตรฐานส่วนกลาง (ZZ00) ที่มีสถานะ Active (status = 1)
        $headerTemplates = HeaderTemplate::whereIn('profile_id', $allowedProfiles)
            ->where('status', 1)
            ->orderByRaw("CASE WHEN profile_id = 'ZZ00' THEN 0 ELSE 1 END")
            ->orderBy('header_template_name')
            ->get();

        $detailTemplates = DetailTemplate::whereIn('profile_id', $allowedProfiles)
            ->where('status', 1)
            ->orderByRaw("CASE WHEN profile_id = 'ZZ00' THEN 0 ELSE 1 END")
            ->orderBy('detail_template_name')
            ->get();

        $footerTemplates = FooterTemplate::whereIn('profile_id', $allowedProfiles)
            ->where('status', 1)
            ->orderByRaw("CASE WHEN profile_id = 'ZZ00' THEN 0 ELSE 1 END")
            ->orderBy('footer_template_name')
            ->get();

        return view('ex_declaration.profile_templates.index', compact(
            'profileTemplates',
            'headerTemplates',
            'detailTemplates',
            'footerTemplates'
        ));
    }

    public function store(Request $request)
    {
        $userProfileId = $this->getUserProfileId();
        $allowedProfiles = array_unique(array_filter([$userProfileId, 'ZZ00']));

        $request->validate([
            'profile_template_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('profile_templates', 'profile_template_name')
                    ->where(fn ($query) => $query->where('profile_id', $userProfileId)->whereNull('deleted_at'))
            ],
            'status' => 'required|in:0,1',
            'header_template_id' => [
                'nullable',
                'integer',
                Rule::exists('header_templates', 'header_template_id')
                    ->where(fn ($query) => $query->whereIn('profile_id', $allowedProfiles)->whereNull('deleted_at')),
            ],
            'detail_template_id' => [
                'nullable',
                'integer',
                Rule::exists('detail_templates', 'detail_template_id')
                    ->where(fn ($query) => $query->whereIn('profile_id', $allowedProfiles)->whereNull('deleted_at')),
            ],
            'footer_template_id' => [
                'nullable',
                'integer',
                Rule::exists('footer_templates', 'footer_template_id')
                    ->where(fn ($query) => $query->whereIn('profile_id', $allowedProfiles)->whereNull('deleted_at')),
            ],
            'description' => 'nullable|string|max:255',
        ], [
            'profile_template_name.required' => 'กรุณาระบุชื่อ Profile Template',
            'profile_template_name.unique' => 'ชื่อ Profile Template นี้มีอยู่แล้วใน Profile ของคุณ กรุณาตั้งชื่ออื่น',
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
            'header_template_id.exists' => 'ไม่พบ Header Template ที่เลือก หรือไม่มีสิทธิ์ใช้งาน',
            'detail_template_id.exists' => 'ไม่พบ Detail Template ที่เลือก หรือไม่มีสิทธิ์ใช้งาน',
            'footer_template_id.exists' => 'ไม่พบ Footer Template ที่เลือก หรือไม่มีสิทธิ์ใช้งาน',
        ]);

        $data = $request->only([
            'profile_template_name',
            'description',
            'header_template_id',
            'detail_template_id',
            'footer_template_id',
            'status'
        ]);
        $data['profile_id'] = $userProfileId;
        $data['created_by'] = Auth::id();

        $profileTemplate = ProfileTemplate::create($data);

        return response()->json([
            'success' => true,
            'message' => 'สร้าง Profile Template สำเร็จ',
            'data' => $profileTemplate
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $profileTemplate = $this->findAccessibleProfileTemplate($id);

        if (!$profileTemplate) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล Profile Template'], 404);
        }

        if (!$this->canModifyProfileTemplate($profileTemplate)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่อนุญาตให้แก้ไข Profile Template มาตรฐานส่วนกลาง'
            ], 403);
        }

        $userProfileId = $this->getUserProfileId();
        $allowedProfiles = array_unique(array_filter([$userProfileId, 'ZZ00']));

        $request->validate([
            'profile_template_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('profile_templates', 'profile_template_name')
                    ->where(fn ($query) => $query->where('profile_id', $userProfileId)->whereNull('deleted_at'))
                    ->ignore($id, 'profile_template_id')
            ],
            'status' => 'required|in:0,1',
            'header_template_id' => [
                'nullable',
                'integer',
                Rule::exists('header_templates', 'header_template_id')
                    ->where(fn ($query) => $query->whereIn('profile_id', $allowedProfiles)->whereNull('deleted_at')),
            ],
            'detail_template_id' => [
                'nullable',
                'integer',
                Rule::exists('detail_templates', 'detail_template_id')
                    ->where(fn ($query) => $query->whereIn('profile_id', $allowedProfiles)->whereNull('deleted_at')),
            ],
            'footer_template_id' => [
                'nullable',
                'integer',
                Rule::exists('footer_templates', 'footer_template_id')
                    ->where(fn ($query) => $query->whereIn('profile_id', $allowedProfiles)->whereNull('deleted_at')),
            ],
            'description' => 'nullable|string|max:255',
        ], [
            'profile_template_name.required' => 'กรุณาระบุชื่อ Profile Template',
            'profile_template_name.unique' => 'ชื่อ Profile Template นี้มีอยู่แล้วใน Profile ของคุณ กรุณาตั้งชื่ออื่น',
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
            'header_template_id.exists' => 'ไม่พบ Header Template ที่เลือก หรือไม่มีสิทธิ์ใช้งาน',
            'detail_template_id.exists' => 'ไม่พบ Detail Template ที่เลือก หรือไม่มีสิทธิ์ใช้งาน',
            'footer_template_id.exists' => 'ไม่พบ Footer Template ที่เลือก หรือไม่มีสิทธิ์ใช้งาน',
        ]);

        $data = $request->only([
            'profile_template_name',
            'description',
            'header_template_id',
            'detail_template_id',
            'footer_template_id',
            'status'
        ]);
        $data['updated_by'] = Auth::id();

        $profileTemplate->update($data);

        return response()->json([
            'success' => true,
            'message' => 'อัปเดต Profile Template สำเร็จ',
            'data' => $profileTemplate
        ]);
    }

    public function destroy($id)
    {
        $profileTemplate = $this->findAccessibleProfileTemplate($id);

        if (!$profileTemplate) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล Profile Template'], 404);
        }

        if (!$this->canModifyProfileTemplate($profileTemplate)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่อนุญาตให้ลบ Profile Template มาตรฐานส่วนกลาง'
            ], 403);
        }

        $profileTemplate->deleted_by = Auth::id();
        $profileTemplate->save();
        $profileTemplate->delete();

        return response()->json(['success' => true, 'message' => 'ลบ Profile Template สำเร็จ']);
    }
}
