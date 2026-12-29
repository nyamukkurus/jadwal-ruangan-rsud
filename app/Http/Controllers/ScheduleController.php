<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Services\ScheduleBulkService;
use App\Services\ScheduleConflictDetector;
use App\Services\ScheduleGeneratorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $room = Room::firstOrFail();
        $month = (int) $request->query('month', 1);
        $year = (int) $request->query('year', 2027);
        $days = Carbon::create($year, $month, 1)->daysInMonth;
        $employees = $room->employees()->where('is_active', true)->orderBy('sort_order')->get();
        $entries = ScheduleEntry::where('room_id', $room->id)->whereYear('work_date', $year)->whereMonth('work_date', $month)->get()->keyBy(fn ($e) => $e->employee_id.'-'.$e->work_date->format('Y-m-d'));
        $conflicts = (new ScheduleConflictDetector)->audit($room, $year, $month);

        return view('schedule.index', compact('room', 'employees', 'entries', 'month', 'year', 'days', 'conflicts'));
    }

    public function updateCell(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['employee_id' => 'required|exists:employees,id', 'work_date' => 'required|date', 'shift_code' => 'nullable|in:P,S,M,X,L,C,S/M', 'is_locked' => 'sometimes|boolean', 'note' => 'nullable']);
        $entry = ScheduleEntry::updateOrCreate(['employee_id' => $data['employee_id'], 'work_date' => $data['work_date']], ['room_id' => auth()->user()->room_id, 'shift_code' => $data['shift_code'] ?? null, 'is_locked' => $data['is_locked'] ?? false, 'source' => 'manual', 'note' => $data['note'] ?? null]);

        return response()->json(['ok' => true, 'entry' => $entry]);
    }

    public function generate(Request $request, ScheduleGeneratorService $service)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['year' => 'required|integer', 'month' => 'required|integer|between:1,12', 'mode' => 'required|in:fill,regenerate', 'continue' => 'sometimes|boolean']);
        $room = Room::firstOrFail();
        $result = $service->generate($room, $data['year'], $data['month'], $data['mode'] === 'regenerate', $data['continue'] ?? false);
        $conflicts = (new ScheduleConflictDetector)->audit($room, $data['year'], $data['month']);

        return response()->json(['ok' => true, 'conflicts' => $conflicts, 'entries' => count($result['entries'])]);
    }

    public function audit(Request $request)
    {
        $room = Room::firstOrFail();
        $data = $request->validate(['year' => 'required|integer', 'month' => 'required|integer|between:1,12']);

        return response()->json(['conflicts' => (new ScheduleConflictDetector)->audit($room, $data['year'], $data['month'])]);
    }

    public function clearBulk(Request $request, ScheduleBulkService $service)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $validator = Validator::make($request->all(), [
            'room_id' => 'required|integer|exists:rooms,id',
            'year' => 'required|integer',
            'month' => 'required|integer|between:1,12',
            'skip_locked' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal.', 'errors' => $validator->errors()], 422);
        }
        $data = $validator->validated();
        $room = Room::findOrFail($data['room_id']);
        if (auth()->user()->room_id && auth()->user()->room_id !== $room->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        try {
            $deleted = $service->clear($room, $data['year'], $data['month'], $data['skip_locked'] ?? true);
            $entries = ScheduleEntry::where('room_id', $room->id)
                ->whereBetween('work_date', [sprintf('%04d-%02d-01', $data['year'], $data['month']), Carbon::create($data['year'], $data['month'], 1)->endOfMonth()->toDateString()])
                ->get()
                ->map(fn ($entry) => [
                    'employee_id' => $entry->employee_id,
                    'work_date' => $entry->work_date->format('Y-m-d'),
                    'shift_code' => $entry->shift_code,
                    'is_locked' => $entry->is_locked,
                ]);

            return response()->json(['ok' => true, 'deleted' => $deleted, 'room_id' => $room->id, 'year' => $data['year'], 'month' => $data['month'], 'entries' => $entries, 'message' => "{$deleted} baris jadwal dihapus."]);
        } catch (Throwable $error) {
            Log::error('Bulk clear failed', ['error' => $error->getMessage()]);

            return response()->json(['message' => 'Gagal mengosongkan jadwal.', 'error' => $error->getMessage()], 500);
        }
    }

    public function fillBulk(Request $request, ScheduleBulkService $service)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $validator = Validator::make($request->all(), [
            'room_id' => 'required|integer|exists:rooms,id',
            'mode' => 'required|in:person,week',
            'year' => 'required|integer',
            'month' => 'required|integer|between:1,12',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'employee_id' => 'required_if:mode,person|integer|exists:employees,id',
            'employee_ids' => 'required_if:mode,week|array|min:1',
            'employee_ids.*' => 'integer|exists:employees,id',
            'fill_mode' => 'required|in:uniform,pattern,per_day,per_date',
            'shift_code' => 'nullable|in:P,S,M,X,L,C,S/M',
            'pattern' => 'sometimes|array|min:1',
            'pattern.*' => 'nullable|in:P,S,M,X,L,C,S/M',
            'day_shifts' => 'sometimes|array',
            'day_shifts.*' => 'nullable|in:P,S,M,X,L,C,S/M',
            'entries' => 'sometimes|array',
            'entries.*' => 'nullable|in:P,S,M,X,L,C,S/M',
            'skip_locked' => 'sometimes|boolean',
            'overwrite_existing' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal.', 'errors' => $validator->errors()], 422);
        }
        $data = $validator->validated();
        $room = Room::findOrFail($data['room_id']);
        if (auth()->user()->room_id && auth()->user()->room_id !== $room->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        if ($start->year !== $data['year'] || $start->month !== $data['month'] || $end->year !== $data['year'] || $end->month !== $data['month']) {
            return response()->json(['message' => 'Rentang tanggal harus berada dalam bulan aktif.'], 422);
        }
        $employeeIds = $data['mode'] === 'person' ? [$data['employee_id']] : ($data['employee_ids'] ?? []);
        if (! $employeeIds) {
            return response()->json(['message' => 'Pegawai target wajib dipilih.'], 422);
        }
        $validEmployeeIds = $room->employees()->where('is_active', true)->whereIn('id', $employeeIds)->pluck('id')->all();
        if (count($validEmployeeIds) !== count(array_unique($employeeIds))) {
            return response()->json(['message' => 'Pegawai target tidak valid untuk ruangan aktif.'], 422);
        }
        $pattern = $data['pattern'] ?? [];
        if ($data['fill_mode'] === 'pattern' && ! $pattern) {
            return response()->json(['message' => 'Pola shift wajib diisi.'], 422);
        }
        $entries = [];
        foreach ($data['entries'] ?? [] as $date => $code) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return response()->json(['message' => 'Tanggal per tanggal tidak valid.'], 422);
            }
            $entryDate = Carbon::parse($date);
            if ($entryDate->lt($start) || $entryDate->gt($end)) {
                return response()->json(['message' => 'Tanggal per tanggal berada di luar rentang.'], 422);
            }
            $entries[$date] = $code;
        }
        $fillData = [
            'employee_ids' => $validEmployeeIds,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'fill_mode' => $data['fill_mode'],
            'shift_code' => $data['shift_code'] ?? null,
            'pattern' => $pattern,
            'day_shifts' => $data['day_shifts'] ?? [],
            'entries' => $entries,
            'skip_locked' => $data['skip_locked'] ?? true,
            'overwrite_existing' => $data['overwrite_existing'] ?? true,
        ];
        try {
            $result = $service->fill($room, $fillData);
            $entries = ScheduleEntry::where('room_id', $room->id)
                ->whereIn('employee_id', $validEmployeeIds)
                ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
                ->get()
                ->map(fn ($entry) => [
                    'employee_id' => $entry->employee_id,
                    'work_date' => $entry->work_date->format('Y-m-d'),
                    'shift_code' => $entry->shift_code,
                    'is_locked' => $entry->is_locked,
                ]);

            return response()->json(['ok' => true, 'message' => 'Jadwal berhasil ditambahkan/diisi.', 'room_id' => $room->id, 'year' => $data['year'], 'month' => $data['month'], 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'affected' => $result['affected'], 'upserted' => $result['upserted'], 'deleted' => $result['deleted'], 'entries' => $entries]);
        } catch (Throwable $error) {
            Log::error('Bulk fill failed', ['error' => $error->getMessage()]);

            return response()->json(['message' => 'Gagal menambahkan/isi jadwal.', 'error' => $error->getMessage()], 500);
        }
    }

    public function export(Request $request)
    {
        $room = Room::firstOrFail();
        $year = (int) $request->query('year', 2027);
        $month = (int) $request->query('month', 1);
        $spreadsheet = null;

        try {
            $days = Carbon::create($year, $month, 1)->daysInMonth;
            $employees = $room->employees()->where('is_active', true)->orderBy('sort_order')->get();
            $entries = ScheduleEntry::where('room_id', $room->id)->whereYear('work_date', $year)->whereMonth('work_date', $month)->get()->keyBy(fn ($e) => $e->employee_id.'-'.$e->work_date->format('j'));
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle("Jadwal $month-$year");
            $sheet->mergeCells([1, 1, $days + 9, 1])->setCellValue([1, 1], "Sistem Penjadwalan Dinas - {$room->name}");
            $sheet->setCellValue([1, 2], 'Nama');
            for ($d = 1; $d <= $days; $d++) {
                $sheet->setCellValue([$d + 1, 2], $d);
                $day = Carbon::create($year, $month, $d)->dayOfWeek;
                if ($day === 0 || $day === 6) {
                    $sheet->getStyle([$d + 1, 2])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
                }
            }
            $rekap = ['P', 'S', 'M', 'X', 'L', 'C', 'Hari Kerja', 'Jam'];
            foreach ($rekap as $i => $label) {
                $sheet->setCellValue([$days + $i + 2, 2], $label);
            }
            $colors = ['P' => 'BFDBFE', 'S' => 'FDE68A', 'M' => 'C4B5FD', 'X' => 'D1D5DB', 'L' => 'BBF7D0', 'C' => 'FECDD3', 'S/M' => 'FED7AA'];
            $row = 3;
            foreach ($employees as $employee) {
                $sheet->setCellValue([1, $row], $employee->name);
                if ($employee->is_pj) {
                    $style = $sheet->getStyle([1, $row]);
                    $style->getFont()->setBold(true)->getColor()->setRGB('EA580C');
                }
                for ($d = 1; $d <= $days; $d++) {
                    $code = $entries[$employee->id.'-'.$d]->shift_code ?? null;
                    $sheet->setCellValue([$d + 1, $row], $code);
                    if ($code && isset($colors[$code])) {
                        $sheet->getStyle([$d + 1, $row])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($colors[$code]);
                    }
                }
                $range = "B{$row}:".Coordinate::stringFromColumnIndex($days + 1)."{$row}";
                $col = $days + 2;
                foreach (['P', 'S', 'M', 'X', 'L', 'C'] as $code) {
                    $sheet->setCellValue([$col, $row], '=COUNTIF('.$range.',"'.$code.'")');
                    $col++;
                }
                $sheet->setCellValue([$col, $row], '=SUM('.Coordinate::stringFromColumnIndex($days + 2)."{$row}:".Coordinate::stringFromColumnIndex($days + 7)."{$row})");
                $col++;
                $sheet->setCellValue([$col, $row], '=COUNTIF('.$range.',"P")*'.$room->hours_p.'+COUNTIF('.$range.',"S")*'.$room->hours_s.'+COUNTIF('.$range.',"M")*'.$room->hours_m.'+COUNTIF('.$range.',"C")*'.$room->hours_c);
                $row++;
            }
            $sheet->freezePane('B3');
            $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1);
            $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex($days + 9)."{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle('A2:'.Coordinate::stringFromColumnIndex($days + 9).'2')->getFont()->setBold(true);

            $stream = fopen('php://temp', 'w+b');
            if ($stream === false) {
                throw new \RuntimeException('Tidak dapat membuat stream file Excel.');
            }
            (new Xlsx($spreadsheet))->save($stream);
            rewind($stream);

            $asciiName = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $room->name);
            if (! is_string($asciiName) || $asciiName === '') {
                $asciiName = $room->name;
            }
            $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $asciiName), '-'));
            if ($slug === '') {
                $slug = 'ruangan';
            }
            $filename = sprintf('jadwal-dinas-%s-%04d-%02d.xlsx', $slug, $year, $month);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return response()->streamDownload(function () use ($stream) {
                try {
                    if (ob_get_length() > 0) {
                        ob_end_clean();
                    }
                    fpassthru($stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
                'Pragma' => 'public',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (Throwable $exception) {
            if ($spreadsheet !== null) {
                $spreadsheet->disconnectWorksheets();
            }
            Log::error('Gagal mengekspor jadwal Excel', [
                'room_id' => $room->id,
                'year' => $year,
                'month' => $month,
                'exception' => $exception,
            ]);

            return redirect()->route('schedule.index', ['year' => $year, 'month' => $month])
                ->with('error', 'Export Excel gagal. Silakan coba kembali atau hubungi admin.');
        }
    }
}
