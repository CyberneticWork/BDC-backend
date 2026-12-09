<?php

namespace Tests\Feature;

use App\Models\HikvisionDevice;
use App\Models\HikvisionEventLog;
use App\Services\Hikvision\HikvisionAttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HikvisionUnrosteredTest extends TestCase
{
    use RefreshDatabase;

    public function test_unrostered_punches_stay_listed_for_review(): void
    {
        $device = new HikvisionDevice();
        $device->name = 'Gate';
        $device->ip_address = '192.0.2.10';
        $device->username = 'admin';
        $device->webhook_token = 'review-token';
        $device->password = 'secret';
        $device->save();

        HikvisionEventLog::create([
            'device_id' => $device->id,
            'serial_no' => 9,
            'employee_no' => '1001',
            'event_time' => '2026-03-02 08:15:00',
            'source' => 'sync',
            'status' => HikvisionEventLog::STATUS_UNROSTERED,
            'message' => 'No roster assigned for this employee on this date',
        ]);

        $listed = app(HikvisionAttendanceService::class)->listUnrostered();

        $this->assertSame(1, $listed['total_punches']);
        $this->assertSame(1, $listed['total_days']);
        $this->assertSame('1001', $listed['data'][0]['employee_no']);
        $this->assertSame('unrostered', $listed['data'][0]['punches'][0]['status']);
    }
}
