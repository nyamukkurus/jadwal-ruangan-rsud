<?php

namespace App\Services;

use App\Models\Room;
use App\Models\ScheduleEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleBulkService
{
    public function clear(Room $room, int $year, int $month, bool $skipLocked): int
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        return DB::transaction(function () use ($room, $start, $end, $skipLocked) {
            $query = ScheduleEntry::where('room_id', $room->id)->whereBetween('work_date', [$start, $end]);
            if ($skipLocked) {
                $query->where('is_locked', false);
            }

            return $query->delete();
        });
    }

    public function fill(Room $room, array $data): array
    {
        $start = $data['start_date'];
        $end = $data['end_date'];
        $employeeIds = $data['employee_ids'];
        $employees = $room->employees()->where('is_active', true)->whereIn('id', $employeeIds)->get()->keyBy('id');
        $existing = ScheduleEntry::where('room_id', $room->id)
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('work_date', [$start, $end])
            ->get()
            ->keyBy(fn ($entry) => $entry->employee_id.'-'.$entry->work_date->format('Y-m-d'));
        $dates = $this->datesBetween($start, $end);
        $desired = $this->buildDesired($dates, $data);
        $upserts = [];
        $deleteIds = [];
        $now = now();

        foreach ($desired as $employeeId => $dateCodes) {
            if (! $employees->has($employeeId)) {
                continue;
            }
            foreach ($dateCodes as $date => $code) {
                $key = $employeeId.'-'.$date;
                $entry = $existing->get($key);
                if ($data['skip_locked'] && $entry?->is_locked) {
                    continue;
                }
                if (! $data['overwrite_existing'] && $entry?->shift_code !== null) {
                    continue;
                }
                if ($code === null || $code === '') {
                    if ($entry) {
                        $deleteIds[] = $entry->id;
                    }

                    continue;
                }
                $upserts[] = [
                    'room_id' => $room->id,
                    'employee_id' => $employeeId,
                    'work_date' => $date,
                    'shift_code' => $code,
                    'is_locked' => false,
                    'source' => 'manual',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($deleteIds, $upserts) {
            if ($deleteIds) {
                ScheduleEntry::whereIn('id', array_values(array_unique($deleteIds)))->delete();
            }
            foreach (array_chunk($upserts, 500) as $chunk) {
                DB::table('schedule_entries')->upsert(
                    $chunk,
                    ['employee_id', 'work_date'],
                    ['room_id', 'shift_code', 'is_locked', 'source', 'updated_at']
                );
            }
        });

        return [
            'affected' => count($upserts) + count(array_unique($deleteIds)),
            'upserted' => count($upserts),
            'deleted' => count(array_unique($deleteIds)),
        ];
    }

    private function datesBetween(string $start, string $end): array
    {
        $dates = [];
        $date = Carbon::parse($start);
        $last = Carbon::parse($end);
        while ($date->lte($last)) {
            $dates[] = $date->toDateString();
            $date->addDay();
        }

        return $dates;
    }

    private function buildDesired(array $dates, array $data): array
    {
        $desired = [];
        $employeeIds = $data['employee_ids'];
        $fillMode = $data['fill_mode'];
        $pattern = $data['pattern'] ?? [];
        $dayShifts = $data['day_shifts'] ?? [];
        $entries = $data['entries'] ?? [];
        $uniform = $data['shift_code'] ?? null;

        foreach ($employeeIds as $employeeId) {
            foreach ($dates as $index => $date) {
                $code = null;
                if ($fillMode === 'uniform') {
                    $code = $uniform;
                } elseif ($fillMode === 'pattern') {
                    $code = $pattern[$index % count($pattern)] ?? null;
                } elseif ($fillMode === 'per_day') {
                    $day = Carbon::parse($date)->dayOfWeek;
                    $code = $dayShifts[(string) $day] ?? null;
                } elseif ($fillMode === 'per_date') {
                    $code = $entries[$date] ?? null;
                }
                $desired[$employeeId][$date] = $code;
            }
        }

        return $desired;
    }
}
