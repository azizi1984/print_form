<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\DetailTemplate;
use App\Models\FooterTemplate;
use App\Models\HeaderTemplate;
use App\Models\HeaderTemplateItem;
use App\Models\ProfileTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TemplateCentralAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    }

    private function createUser(string $profileId, string $role = 'User'): User
    {
        $user = User::create([
            'username' => 'user_' . strtolower($profileId) . '_' . uniqid(),
            'password' => Hash::make('secret123'),
            'profile_id' => $profileId,
            'firstname' => 'Test',
            'lastname' => $profileId,
            'email' => strtolower($profileId) . '_' . uniqid() . '@example.com',
            'status' => Status::Active->value,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_regular_user_cannot_update_or_delete_central_zz00_templates(): void
    {
        $regularUser = $this->createUser('CUST1');

        $header = HeaderTemplate::create([
            'profile_id' => 'ZZ00',
            'header_template_name' => 'Central Header',
            'status' => 1,
        ]);

        $detail = DetailTemplate::create([
            'profile_id' => 'ZZ00',
            'detail_template_name' => 'Central Detail',
            'status' => 1,
        ]);

        $footer = FooterTemplate::create([
            'profile_id' => 'ZZ00',
            'footer_template_name' => 'Central Footer',
            'status' => 1,
        ]);

        $this->actingAs($regularUser)
            ->putJson("/ex-declaration/header-template/{$header->header_template_id}", [
                'header_template_name' => 'Hacked Header',
                'status' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->deleteJson("/ex-declaration/header-template/{$header->header_template_id}")
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->putJson("/ex-declaration/detail-template/{$detail->detail_template_id}", [
                'detail_template_name' => 'Hacked Detail',
                'status' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->deleteJson("/ex-declaration/detail-template/{$detail->detail_template_id}")
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->putJson("/ex-declaration/footer-template/{$footer->footer_template_id}", [
                'footer_template_name' => 'Hacked Footer',
                'status' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->deleteJson("/ex-declaration/footer-template/{$footer->footer_template_id}")
            ->assertStatus(403);
    }

    public function test_regular_user_can_copy_central_zz00_template_into_own_profile(): void
    {
        $regularUser = $this->createUser('CUST1');

        $centralHeader = HeaderTemplate::create([
            'profile_id' => 'ZZ00',
            'header_template_name' => 'Central Header',
            'status' => 1,
        ]);

        HeaderTemplateItem::create([
            'header_template_id' => $centralHeader->header_template_id,
            'cell_id' => 'HL-1',
            'field_name' => 'job_no',
            'custom_text' => null,
            'seq' => 1,
        ]);

        $response = $this->actingAs($regularUser)
            ->postJson("/ex-declaration/header-template/{$centralHeader->header_template_id}/copy");

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $copied = HeaderTemplate::where('profile_id', 'CUST1')
            ->where('header_template_name', 'Copy of Central Header')
            ->first();

        $this->assertNotNull($copied);
        $this->assertCount(1, $copied->items);
        $this->assertSame('job_no', $copied->items->first()->field_name);
    }

    public function test_user_cannot_spoof_profile_id_when_creating_template(): void
    {
        $regularUser = $this->createUser('CUST1');

        $response = $this->actingAs($regularUser)
            ->postJson('/ex-declaration/detail-template', [
                'detail_template_name' => 'My Detail',
                'profile_id' => 'ZZ00',
                'status' => 1,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('detail_templates', [
            'detail_template_name' => 'My Detail',
            'profile_id' => 'CUST1',
        ]);
    }

    public function test_cannot_delete_template_referenced_by_active_profile_template(): void
    {
        $user = $this->createUser('CUST1');

        $header = HeaderTemplate::create([
            'profile_id' => 'CUST1',
            'header_template_name' => 'In-Use Header',
            'status' => 1,
        ]);

        ProfileTemplate::create([
            'profile_template_id' => 'PT-' . uniqid(),
            'profile_id' => 'CUST1',
            'profile_template_name' => 'Export Profile A',
            'header_template_id' => $header->header_template_id,
            'status' => 1,
        ]);

        $this->actingAs($user)
            ->deleteJson("/ex-declaration/header-template/{$header->header_template_id}")
            ->assertStatus(409)
            ->assertJson(['success' => false]);

        $this->assertNull($header->fresh()->deleted_at);
    }
}
