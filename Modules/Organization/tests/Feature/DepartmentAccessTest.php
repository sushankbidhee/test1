<?php

namespace Modules\Organization\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_and_an_unprivileged_user_are_refused(): void
    {
        $this->getJson('/api/departments')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/departments')->assertForbidden();
    }

    public function test_an_administrator_can_list_records(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();

        $this->actingAs($admin)->getJson('/api/departments')->assertOk()->assertJsonPath('success', true);
    }
}
