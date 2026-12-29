<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleBulkFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_clear_month_and_skip_locked_entries(): void
    {
        [$room, $admin, $employee] = $this->createRoomAdminAndEmployee();
        ScheduleEntry::create([
            'room_id' => $room->id,
            'employee_id' => $employee->id,
            'work_date' => '2027-01-01',
            'shift_code' => 'P',
            'is_locked' => false,
            'source' => 'manual',
        ]);
        ScheduleEntry::create([
            'room_id' => $room->id,
            'employee_id' => $employee->id,
            'work_date' => '2027-01-02',
            'shift_code' => 'S',
            'is_locked' => true,
            'source' => 'request',
        ]);

        $response = $this->actingAs($admin)->postJson('/jadwal/clear', [
            'room_id' => $room->id,
            'year' => 2027,
            'month' => 1,
            'skip_locked' => true,
        ]);

        $response->assertOk()->assertJson(['ok' => true, 'deleted' => 1]);
        $this->assertDatabaseMissing('schedule_entries', ['employee_id' => $employee->id, 'work_date' => '2027-01-01']);
        $this->assertDatabaseHas('schedule_entries', ['employee_id' => $employee->id, 'work_date' => '2027-01-02', 'is_locked' => 1]);
    }

    public function test_admin_can_bulk_fill_person_and_upsert_existing_entry(): void
    {
        [$room, $admin, $employee] = $this->createRoomAdminAndEmployee();
        ScheduleEntry::create([
            'room_id' => $room->id,
            'employee_id' => $employee->id,
            'work_date' => '2027-01-01',
            'shift_code' => 'P',
            'is_locked' => false,
            'source' => 'manual',
        ]);

        $response = $this->actingAs($admin)->postJson('/jadwal/bulk', [
            'room_id' => $room->id,
            'mode' => 'person',
            'year' => 2027,
            'month' => 1,
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-02',
            'employee_id' => $employee->id,
            'fill_mode' => 'uniform',
            'shift_code' => 'S',
            'skip_locked' => true,
            'overwrite_existing' => true,
        ]);

        $response->assertOk()->assertJson(['ok' => true, 'upserted' => 2]);
        $this->assertDatabaseHas('schedule_entries', [
            'employee_id' => $employee->id,
            'work_date' => '2027-01-01',
            'shift_code' => 'S',
        ]);
        $this->assertDatabaseHas('schedule_entries', [
            'employee_id' => $employee->id,
            'work_date' => '2027-01-02',
            'shift_code' => 'S',
        ]);
    }

    public function test_viewer_cannot_call_bulk_endpoints(): void
    {
        [$room, , $employee] = $this->createRoomAdminAndEmployee();
        $viewer = User::create([
            'room_id' => $room->id,
            'name' => 'Viewer',
            'email' => 'viewer@test.local',
            'password' => 'password123',
            'role' => 'viewer',
        ]);

        $this->actingAs($viewer)->postJson('/jadwal/clear', [
            'room_id' => $room->id,
            'year' => 2027,
            'month' => 1,
        ])->assertForbidden()->assertJson(['message' => 'Forbidden']);

        $this->actingAs($viewer)->postJson('/jadwal/bulk', [
            'room_id' => $room->id,
            'mode' => 'person',
            'year' => 2027,
            'month' => 1,
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-01',
            'employee_id' => $employee->id,
            'fill_mode' => 'uniform',
            'shift_code' => 'P',
        ])->assertForbidden()->assertJson(['message' => 'Forbidden']);
    }

    private function createRoomAdminAndEmployee(): array
    {
        $room = Room::create(['name' => 'Ruangan Test']);
        $admin = User::create([
            'room_id' => $room->id,
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $employee = Employee::create([
            'room_id' => $room->id,
            'name' => 'Pegawai Test',
            'sort_order' => 1,
            'is_pj' => false,
            'is_active' => true,
        ]);

        return [$room, $admin, $employee];
    }
}
