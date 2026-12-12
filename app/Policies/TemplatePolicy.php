<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TemplatePolicy
{
    public const CENTRAL_PROFILE_ID = 'ZZ00';

    /**
     * ดึง profile_id ของผู้ใช้ (fallback เป็น ZZ00 หากไม่ได้กำหนด)
     */
    protected function resolveUserProfileId(User $user): string
    {
        return (string) ($user->profile_id ?: self::CENTRAL_PROFILE_ID);
    }

    /**
     * สิทธิ์ในการดูหรือเข้าถึงเทมเพลต (ของโปรไฟล์ตนเอง หรือเทมเพลตมาตรฐานส่วนกลาง ZZ00)
     */
    public function view(User $user, Model $template): bool
    {
        $userProfileId = $this->resolveUserProfileId($user);
        $templateProfileId = (string) ($template->profile_id ?? '');

        return $templateProfileId === $userProfileId || $templateProfileId === self::CENTRAL_PROFILE_ID;
    }

    /**
     * สิทธิ์ในการคัดลอกเทมเพลต (คัดลอกของตนเองหรือของส่วนกลาง ZZ00 ได้)
     */
    public function copy(User $user, Model $template): bool
    {
        return $this->view($user, $template);
    }

    /**
     * สิทธิ์ในการแก้ไขข้อมูลหรือเลย์เอาต์ของเทมเพลต
     * (ผู้ใช้ที่ไม่ใช่ส่วนกลาง ZZ00 ไม่อนุญาตให้แก้ไขเทมเพลตมาตรฐานส่วนกลาง)
     */
    public function update(User $user, Model $template): bool
    {
        $userProfileId = $this->resolveUserProfileId($user);
        $templateProfileId = (string) ($template->profile_id ?? '');

        if ($userProfileId !== self::CENTRAL_PROFILE_ID && $templateProfileId === self::CENTRAL_PROFILE_ID) {
            return false;
        }

        return $templateProfileId === $userProfileId;
    }

    /**
     * สิทธิ์ในการลบเทมเพลต (ใช้เงื่อนไขเดียวกับการแก้ไข)
     */
    public function delete(User $user, Model $template): bool
    {
        return $this->update($user, $template);
    }
}
