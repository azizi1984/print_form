<?php

namespace App\Http\Controllers;

use App\Policies\TemplatePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

abstract class BaseTemplateController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function templateModelClass(): string;

    /** @return class-string<Model> */
    abstract protected function templateItemModelClass(): string;

    abstract protected function primaryKeyName(): string;

    abstract protected function nameField(): string;

    abstract protected function templateLabel(): string;

    abstract protected function viewPrefix(): string;

    abstract protected function indexViewVar(): string;

    abstract protected function showViewVar(): string;

    abstract protected function getAvailableFields(bool $forceRefresh);

    /**
     * ดึง profile_id ของผู้ใช้ปัจจุบัน
     */
    protected function getUserProfileId(): string
    {
        return Auth::user()->profile_id ?? TemplatePolicy::CENTRAL_PROFILE_ID;
    }

    /**
     * ค้นหาเทมเพลตที่ผู้ใช้มีสิทธิ์เข้าถึง (เทมเพลตของโปรไฟล์ตนเอง หรือ เทมเพลตกลาง ZZ00)
     */
    protected function findAccessibleTemplate($id, array $with = []): ?Model
    {
        $modelClass = $this->templateModelClass();
        $userProfileId = $this->getUserProfileId();

        $query = $modelClass::query();
        if (!empty($with)) {
            $query->with($with);
        }

        return $query
            ->where($this->primaryKeyName(), $id)
            ->whereIn('profile_id', array_unique([$userProfileId, TemplatePolicy::CENTRAL_PROFILE_ID]))
            ->first();
    }

    /**
     * ตรวจสอบสิทธิ์ว่าสามารถแก้ไขหรือลบเทมเพลตนี้ได้หรือไม่ผ่าน TemplatePolicy
     */
    protected function canModifyTemplate(Model $template): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return app(TemplatePolicy::class)->update($user, $template);
    }

    public function index(): View
    {
        $modelClass = $this->templateModelClass();
        $userProfileId = $this->getUserProfileId();

        $templates = $modelClass::whereIn('profile_id', array_unique([$userProfileId, TemplatePolicy::CENTRAL_PROFILE_ID]))
            ->orderByRaw("CASE WHEN profile_id = 'ZZ00' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->get();

        return view($this->viewPrefix() . '.index', [
            $this->indexViewVar() => $templates,
        ]);
    }

    public function show(Request $request, $id): View
    {
        $modelClass = $this->templateModelClass();
        $template = $modelClass::with('items')
            ->where($this->primaryKeyName(), $id)
            ->whereIn('profile_id', array_unique([$this->getUserProfileId(), TemplatePolicy::CENTRAL_PROFILE_ID]))
            ->firstOrFail();

        $forceRefresh = $request->boolean('refresh') || $request->has('refresh');
        $fields = $this->getAvailableFields($forceRefresh);

        $layoutConfig = [];
        foreach ($template->items as $item) {
            $layoutConfig[$item->cell_id][] = [
                'fieldId' => $item->field_name,
                'fieldName' => $item->field_name,
                'customText' => $item->custom_text,
            ];
        }

        return view($this->viewPrefix() . '.manage', [
            $this->showViewVar() => $template,
            'fields' => $fields,
            'layoutConfig' => $layoutConfig,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $nameField = $this->nameField();
        $label = $this->templateLabel();

        $request->validate([
            $nameField => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'status' => 'required|in:0,1',
        ], [
            "{$nameField}.required" => "กรุณาระบุชื่อ {$label}",
            "{$nameField}.max" => "ชื่อ {$label} ต้องมีความยาวไม่เกิน 255 ตัวอักษร",
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
            'status.in' => 'สถานะการใช้งานไม่ถูกต้อง',
        ]);

        $data = $request->only([$nameField, 'description', 'status']);
        // กำหนด profile_id จากผู้ใช้ที่ล็อกอินอยู่เสมอ เพื่อป้องกัน profile spoofing / IDOR
        $data['profile_id'] = $this->getUserProfileId();
        $data['created_by'] = Auth::id();

        $modelClass = $this->templateModelClass();
        $template = $modelClass::create($data);

        return response()->json([
            'success' => true,
            'message' => "สร้าง {$label} สำเร็จ",
            'data' => $template,
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $nameField = $this->nameField();
        $label = $this->templateLabel();

        $request->validate([
            $nameField => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'status' => 'required|in:0,1',
        ], [
            "{$nameField}.required" => "กรุณาระบุชื่อ {$label}",
            "{$nameField}.max" => "ชื่อ {$label} ต้องมีความยาวไม่เกิน 255 ตัวอักษร",
            'status.required' => 'กรุณาเลือกสถานะการใช้งาน',
            'status.in' => 'สถานะการใช้งานไม่ถูกต้อง',
        ]);

        $template = $this->findAccessibleTemplate($id);

        if (!$template) {
            return response()->json(['success' => false, 'message' => "ไม่พบข้อมูล {$label}"], 404);
        }

        if (!$this->canModifyTemplate($template)) {
            return response()->json([
                'success' => false,
                'message' => "ไม่อนุญาตให้แก้ไข {$label} มาตรฐานส่วนกลาง (กรุณาคัดลอกเทมเพลตเพื่อสร้างเป็นของท่านเองก่อน)",
            ], 403);
        }

        $data = $request->only([$nameField, 'description', 'status']);
        $data['updated_by'] = Auth::id();

        try {
            $template->update($data);

            return response()->json([
                'success' => true,
                'message' => "อัปเดต {$label} สำเร็จ",
                'data' => $template,
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to update {$label}: " . $e->getMessage(), [
                'template_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => "เกิดข้อผิดพลาดในการอัปเดต {$label} กรุณาลองใหม่อีกครั้ง",
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $label = $this->templateLabel();
        $template = $this->findAccessibleTemplate($id);

        if (!$template) {
            return response()->json(['success' => false, 'message' => "ไม่พบข้อมูล {$label}"], 404);
        }

        if (!$this->canModifyTemplate($template)) {
            return response()->json([
                'success' => false,
                'message' => "ไม่อนุญาตให้ลบ {$label} มาตรฐานส่วนกลาง",
            ], 403);
        }

        // ตรวจสอบว่าเทมเพลตนี้ถูกผูกใช้งานอยู่ใน Profile Template ใดอยู่หรือไม่
        $usedProfiles = $template->profileTemplates()
            ->pluck('profile_template_name')
            ->filter()
            ->values();

        if ($usedProfiles->isNotEmpty()) {
            $profileNames = $usedProfiles->take(5)->implode(', ');
            if ($usedProfiles->count() > 5) {
                $profileNames .= ' และอีก ' . ($usedProfiles->count() - 5) . ' รายการ';
            }

            return response()->json([
                'success' => false,
                'message' => "ไม่สามารถลบ {$label} นี้ได้ เนื่องจากกำลังถูกใช้งานอยู่ใน Profile Template: {$profileNames} (กรุณายกเลิกการผูกหรือลบ Profile Template ดังกล่าวก่อน)",
                'in_use_by' => $usedProfiles,
            ], 409);
        }

        $template->deleted_by = Auth::id();
        $template->save();
        $template->delete();

        return response()->json(['success' => true, 'message' => "ลบ {$label} สำเร็จ"]);
    }

    public function copy($id): JsonResponse
    {
        $label = $this->templateLabel();
        $template = $this->findAccessibleTemplate($id, ['items']);

        if (!$template) {
            return response()->json(['success' => false, 'message' => "ไม่พบข้อมูล {$label}"], 404);
        }

        $nameField = $this->nameField();
        $primaryKey = $this->primaryKeyName();
        $itemModelClass = $this->templateItemModelClass();

        DB::beginTransaction();
        try {
            $newTemplate = $template->replicate();
            $newTemplate->{$nameField} = 'Copy of ' . $template->{$nameField};
            $newTemplate->profile_id = $this->getUserProfileId();
            $newTemplate->created_by = Auth::id();
            $newTemplate->created_at = now();
            $newTemplate->updated_at = now();
            $newTemplate->updated_by = null;
            $newTemplate->save();

            $newItems = [];
            foreach ($template->items as $item) {
                $newItems[] = [
                    $primaryKey => $newTemplate->{$primaryKey},
                    'cell_id' => $item->cell_id,
                    'field_name' => $item->field_name,
                    'custom_text' => $item->custom_text,
                    'seq' => $item->seq,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!empty($newItems)) {
                $itemModelClass::insert($newItems);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "คัดลอก {$label} สำเร็จ",
                'data' => $newTemplate,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to copy {$label}: " . $e->getMessage(), [
                'template_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => "เกิดข้อผิดพลาดในการคัดลอก {$label} กรุณาลองใหม่อีกครั้ง",
            ], 500);
        }
    }

    public function saveLayout(Request $request, $id): JsonResponse
    {
        $template = $this->findAccessibleTemplate($id);

        if (!$template) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลเทมเพลต'], 404);
        }

        if (!$this->canModifyTemplate($template)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่อนุญาตให้แก้ไขเลย์เอาต์ของเทมเพลตมาตรฐานส่วนกลาง (กรุณาคัดลอกเทมเพลตเพื่อสร้างเป็นของท่านเองก่อน)',
            ], 403);
        }

        $layoutData = $request->input('layout');
        if (is_string($layoutData)) {
            $layoutData = json_decode($layoutData, true);
        }

        if (!is_array($layoutData)) {
            $layoutData = [];
        }

        $primaryKey = $this->primaryKeyName();
        $itemModelClass = $this->templateItemModelClass();

        DB::beginTransaction();
        try {
            $template->items()->delete();

            $itemsToInsert = [];
            foreach ($layoutData as $cellId => $fieldsList) {
                if (is_array($fieldsList)) {
                    foreach ($fieldsList as $index => $fieldData) {
                        if (isset($fieldData['fieldId'])) {
                            $itemsToInsert[] = [
                                $primaryKey => $template->{$primaryKey},
                                'cell_id' => $cellId,
                                'field_name' => $fieldData['fieldId'],
                                'custom_text' => $fieldData['customText'] ?? null,
                                'seq' => $index + 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                }
            }

            if (!empty($itemsToInsert)) {
                $itemModelClass::insert($itemsToInsert);
            }

            $template->updated_by = Auth::id();
            $template->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'บันทึก Layout สำเร็จเรียบร้อยแล้ว',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to save {$this->templateLabel()} layout: " . $e->getMessage(), [
                'template_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการบันทึก Layout',
            ], 500);
        }
    }
}
