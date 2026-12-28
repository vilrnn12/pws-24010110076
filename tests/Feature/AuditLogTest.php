<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_province_audit_contains_all_non_timestamp_columns_and_null_user(): void
    {
        $log = $this->captureLog('audit');

        $province = Province::create(['code' => 'TST', 'name' => 'Test Province']);
        $lines = $this->logLines($log);

        $this->assertCount(1, $lines);
        $this->assertSame('province.created', $lines[0]['message']);
        $this->assertNull($lines[0]['context']['user_id']);
        $this->assertSame($province->id, $lines[0]['context']['id']);
        $this->assertSame([
            'code' => ['old' => null, 'new' => 'TST'],
            'name' => ['old' => null, 'new' => 'Test Province'],
        ], $lines[0]['context']['changes']);
    }

    public function test_admin_can_create_province_with_created_status(): void
    {
        $admin = $this->userWithRole('admin');
        $log = $this->captureLog('audit');

        $this->actingAs($admin, 'api')
            ->postJson('/api/provinces', ['code' => 'TST', 'name' => 'Test Province'])
            ->assertCreated();

        $lines = $this->logLines($log);

        $this->assertCount(1, $lines);
        $this->assertSame('province.created', $lines[0]['message']);
        $this->assertSame($admin->id, $lines[0]['context']['user_id']);
    }

    public function test_updated_province_audit_contains_only_changed_values_and_actor(): void
    {
        $province = Province::factory()->create(['code' => 'TST', 'name' => 'Old Province']);
        $admin = $this->userWithRole('admin');
        $log = $this->captureLog('audit');

        $this->actingAs($admin, 'api')
            ->patchJson("/api/provinces/{$province->id}", ['name' => 'New Province'])
            ->assertOk();

        $lines = $this->logLines($log);

        $this->assertCount(1, $lines);
        $this->assertSame('province.updated', $lines[0]['message']);
        $this->assertSame($admin->id, $lines[0]['context']['user_id']);
        $this->assertSame([
            'name' => ['old' => 'Old Province', 'new' => 'New Province'],
        ], $lines[0]['context']['changes']);
    }

    public function test_deleted_province_audit_records_old_data_and_null_new_values(): void
    {
        $province = Province::factory()->create(['code' => 'TST', 'name' => 'Deleted Province']);
        $this->captureLog('audit');

        $province->delete();
        $line = $this->logLines(storage_path('logs/test-audit.log'))[0];

        $this->assertSame('province.deleted', $line['message']);
        $this->assertSame([
            'code' => ['old' => 'TST', 'new' => null],
            'name' => ['old' => 'Deleted Province', 'new' => null],
        ], $line['context']['changes']);
    }

    public function test_created_city_audit_includes_actor_and_request_id(): void
    {
        $province = Province::factory()->create();
        $operator = $this->userWithRole('operator');
        $log = $this->captureLog('audit');

        $this->actingAs($operator, 'api')
            ->withHeader('X-Request-Id', 'audit-city-create-1')
            ->postJson('/api/cities', [
                'province_id' => $province->id,
                'code' => 'C001',
                'name' => 'Test City',
            ])
            ->assertCreated();

        $lines = $this->logLines($log);

        $this->assertCount(1, $lines);
        $this->assertSame('city.created', $lines[0]['message']);
        $this->assertSame($operator->id, $lines[0]['context']['user_id']);
        $this->assertSame('audit-city-create-1', $lines[0]['extra']['request_id']);
        $this->assertSame([
            'province_id' => ['old' => null, 'new' => $province->id],
            'code' => ['old' => null, 'new' => 'C001'],
            'name' => ['old' => null, 'new' => 'Test City'],
        ], $lines[0]['context']['changes']);
    }

    public function test_updated_city_audit_logs_only_fields_that_changed(): void
    {
        $city = City::factory()->create(['name' => 'Old City', 'code' => 'C001']);
        $operator = $this->userWithRole('operator');
        $log = $this->captureLog('audit');

        $this->actingAs($operator, 'api')
            ->patchJson("/api/cities/{$city->id}", ['name' => 'New City'])
            ->assertOk();

        $lines = $this->logLines($log);

        $this->assertCount(1, $lines);
        $this->assertSame('city.updated', $lines[0]['message']);
        $this->assertSame($operator->id, $lines[0]['context']['user_id']);
        $this->assertSame([
            'name' => ['old' => 'Old City', 'new' => 'New City'],
        ], $lines[0]['context']['changes']);
    }

    public function test_deleted_city_audit_excludes_primary_and_timestamp_columns(): void
    {
        $city = City::factory()->create(['name' => 'Deleted City', 'code' => 'C001']);
        $this->captureLog('audit');

        $city->delete();
        $line = $this->logLines(storage_path('logs/test-audit.log'))[0];

        $this->assertSame('city.deleted', $line['message']);
        $this->assertSame([
            'province_id' => ['old' => $city->province_id, 'new' => null],
            'code' => ['old' => 'C001', 'new' => null],
            'name' => ['old' => 'Deleted City', 'new' => null],
        ], $line['context']['changes']);
    }

    public function test_created_district_audit_records_foreign_key_code_and_name(): void
    {
        $city = City::factory()->create();
        $log = $this->captureLog('audit');

        $district = District::create([
            'city_id' => $city->id,
            'code' => 'D001',
            'name' => 'Test District',
        ]);
        $line = $this->logLines($log)[0];

        $this->assertSame('district.created', $line['message']);
        $this->assertSame($district->id, $line['context']['id']);
        $this->assertSame([
            'city_id' => ['old' => null, 'new' => $city->id],
            'code' => ['old' => null, 'new' => 'D001'],
            'name' => ['old' => null, 'new' => 'Test District'],
        ], $line['context']['changes']);
    }

    public function test_updated_district_audit_contains_only_changed_name(): void
    {
        $district = District::factory()->create(['code' => 'D001', 'name' => 'Old District']);
        $log = $this->captureLog('audit');

        $district->update(['name' => 'New District']);
        $line = $this->logLines($log)[0];

        $this->assertSame('district.updated', $line['message']);
        $this->assertSame([
            'name' => ['old' => 'Old District', 'new' => 'New District'],
        ], $line['context']['changes']);
    }

    public function test_deleted_district_audit_records_old_values_with_null_new_values(): void
    {
        $district = District::factory()->create(['code' => 'D001', 'name' => 'Deleted District']);
        $this->captureLog('audit');

        $district->delete();
        $line = $this->logLines(storage_path('logs/test-audit.log'))[0];

        $this->assertSame('district.deleted', $line['message']);
        $this->assertSame([
            'city_id' => ['old' => $district->city_id, 'new' => null],
            'code' => ['old' => 'D001', 'new' => null],
            'name' => ['old' => 'Deleted District', 'new' => null],
        ], $line['context']['changes']);
    }

    public function test_city_restore_writes_only_one_restored_event_in_addition_to_delete(): void
    {
        $city = City::factory()->create();
        $this->captureLog('audit');

        $city->delete();
        $city->restore();
        $lines = $this->logLines(storage_path('logs/test-audit.log'));

        $this->assertCount(2, $lines);
        $this->assertSame(['city.deleted', 'city.restored'], array_column($lines, 'message'));
        $this->assertArrayNotHasKey('id', $lines[1]['context']['changes']);
        $this->assertArrayNotHasKey('deleted_at', $lines[1]['context']['changes']);
        $this->assertSame([
            'province_id' => ['old' => null, 'new' => $city->province_id],
            'code' => ['old' => null, 'new' => $city->code],
            'name' => ['old' => null, 'new' => $city->name],
        ], $lines[1]['context']['changes']);
    }

    public function test_district_restore_writes_only_one_restored_event_in_addition_to_delete(): void
    {
        $district = District::factory()->create();
        $this->captureLog('audit');

        $district->delete();
        $district->restore();
        $lines = $this->logLines(storage_path('logs/test-audit.log'));

        $this->assertCount(2, $lines);
        $this->assertSame(['district.deleted', 'district.restored'], array_column($lines, 'message'));
    }

    public function test_rejected_region_mutations_do_not_write_audit_logs(): void
    {
        $province = Province::factory()->create();
        $city = City::factory()->for($province)->create();
        District::factory()->for($city)->create();
        $user = $this->userWithRole('user');
        $operator = $this->userWithRole('operator');
        $this->captureLog('audit');

        $this->actingAs($user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $province->id,
                'code' => 'C002',
                'name' => 'Forbidden',
            ])
            ->assertForbidden();

        $this->actingAs($operator, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertConflict();

        $this->actingAs($operator, 'api')
            ->postJson('/api/cities', ['province_id' => $province->id])
            ->assertUnprocessable();

        $this->assertSame([], $this->logLines(storage_path('logs/test-audit.log')));
    }

    public function test_region_endpoints_require_api_authentication(): void
    {
        $log = $this->captureLog('audit');

        $this->getJson('/api/cities')->assertUnauthorized();
        $this->postJson('/api/districts')->assertUnauthorized();

        $this->assertSame([], $this->logLines($log));
    }

    public function test_refresh_endpoint_requires_api_authentication(): void
    {
        $this->postJson('/api/auth/refresh')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_operator_cannot_restore_regions_and_conflicting_restore_is_409(): void
    {
        $city = City::factory()->create();
        $city->delete();
        $operator = $this->userWithRole('operator');

        $this->actingAs($operator, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertForbidden();

        $admin = $this->userWithRole('admin');
        $province = Province::factory()->create();
        $cityUnderDeletedProvince = City::factory()->for($province)->create();
        $cityUnderDeletedProvince->delete();
        $province->delete();

        $this->actingAs($admin, 'api')
            ->postJson("/api/cities/{$cityUnderDeletedProvince->id}/restore")
            ->assertConflict()
            ->assertExactJson(['message' => 'Province is deleted.']);
    }

    public function test_seeders_do_not_write_audit_logs(): void
    {
        $log = $this->captureLog('audit');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame([], $this->logLines($log));
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }
}
