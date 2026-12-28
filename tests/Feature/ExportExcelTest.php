<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_returns_valid_xlsx_stream(): void
    {
        $room=Room::create(['name'=>'Ruangan Utama']);
        $user=User::create([
            'room_id'=>$room->id,
            'name'=>'Admin Test',
            'email'=>'export-admin@test.local',
            'password'=>'password123',
            'role'=>'admin',
        ]);

        $response=$this->actingAs($user)->get('/jadwal/export?month=1&year=2027');

        $response->assertOk();
        $response->assertHeader('Content-Type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('filename=', $response->headers->get('Content-Disposition'));

        $binary=$response->streamedContent();
        $this->assertGreaterThan(1000, strlen($binary));
        $this->assertSame('PK', substr($binary,0,2));
    }
}
