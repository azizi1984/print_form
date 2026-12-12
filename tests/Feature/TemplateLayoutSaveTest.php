<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\DetailTemplate;
use App\Models\HeaderTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TemplateLayoutSaveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);
    }

    private function createUser(string $profileId): User
    {
        $user = User::create([
            'username' => 'layout_' . strtolower($profileId) . '_' . uniqid(),
            'password' => Hash::make('secret123'),
            'profile_id' => $profileId,
            'firstname' => 'Layout',
            'lastname' => $profileId,
            'email' => 'layout_' . strtolower($profileId) . '_' . uniqid() . '@example.com',
            'status' => Status::Active->value,
        ]);
        $user->assignRole('User');

        return $user;
    }

    public function test_owner_can_save_layout_with_standard_and_special_custom_fields_in_sequence(): void
    {
        $user = $this->createUser('CUST1');

        $header = HeaderTemplate::create([
            'profile_id' => 'CUST1',
            'header_template_name' => 'Custom Header',
            'status' => 1,
        ]);

        $layoutPayload = [
            'HL-1' => [
                ['fieldId' => 'custom_text', 'customText' => 'INVOICE NO:'],
                ['fieldId' => 'job_no', 'customText' => null],
                ['fieldId' => 'custom_str_concat', 'customText' => json_encode(['sep' => ' ', 'fields' => ['job_no', 'decl_no']])],
            ],
            'HR-2' => [
                ['fieldId' => 'custom_sum', 'customText' => json_encode(['fields' => ['fob_b', 'duty']])],
            ],
        ];

        $this->actingAs($user)
            ->postJson("/ex-declaration/header-template/{$header->header_template_id}/save-layout", [
                'layout' => $layoutPayload,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $items = $header->fresh()->items;
        $this->assertCount(4, $items);

        $hl1Items = $items->where('cell_id', 'HL-1')->values();
        $this->assertSame('custom_text', $hl1Items[0]->field_name);
        $this->assertSame(1, (int) $hl1Items[0]->seq);
        $this->assertSame('job_no', $hl1Items[1]->field_name);
        $this->assertSame(2, (int) $hl1Items[1]->seq);
        $this->assertSame('custom_str_concat', $hl1Items[2]->field_name);
        $this->assertSame(3, (int) $hl1Items[2]->seq);
    }

    public function test_regular_user_cannot_save_layout_on_central_zz00_template(): void
    {
        $user = $this->createUser('CUST1');

        $centralDetail = DetailTemplate::create([
            'profile_id' => 'ZZ00',
            'detail_template_name' => 'Central Detail',
            'status' => 1,
        ]);

        $this->actingAs($user)
            ->postJson("/ex-declaration/detail-template/{$centralDetail->detail_template_id}/save-layout", [
                'layout' => [
                    'HL-1' => [['fieldId' => 'custom_text', 'customText' => 'Unauthorized']],
                ],
            ])
            ->assertStatus(403);

        $this->assertCount(0, $centralDetail->fresh()->items);
    }

    public function test_user_cannot_save_layout_on_another_profile_template(): void
    {
        $user1 = $this->createUser('CUST1');

        $otherTemplate = HeaderTemplate::create([
            'profile_id' => 'CUST2',
            'header_template_name' => 'Other Company Header',
            'status' => 1,
        ]);

        $this->actingAs($user1)
            ->postJson("/ex-declaration/header-template/{$otherTemplate->header_template_id}/save-layout", [
                'layout' => [
                    'HL-1' => [['fieldId' => 'job_no', 'customText' => null]],
                ],
            ])
            ->assertStatus(404);
    }
}
