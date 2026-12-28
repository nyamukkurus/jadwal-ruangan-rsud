<?php
namespace App\Http\Controllers;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Services\ScheduleConflictDetector;
use App\Services\ScheduleGeneratorService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ScheduleController extends Controller
{
    public function index(Request $request){
        $room=Room::firstOrFail();
        $month=(int)$request->query('month',1); $year=(int)$request->query('year',2027);
        $days=Carbon::create($year,$month,1)->daysInMonth;
        $employees=$room->employees()->where('is_active',true)->orderBy('sort_order')->get();
        $entries=ScheduleEntry::where('room_id',$room->id)->whereYear('work_date',$year)->whereMonth('work_date',$month)->get()->keyBy(fn($e)=>$e->employee_id.'-'.$e->work_date->format('Y-m-d'));
        $conflicts=(new ScheduleConflictDetector())->audit($room,$year,$month);
        return view('schedule.index',compact('room','employees','entries','month','year','days','conflicts'));
    }
    public function updateCell(Request $request){
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['employee_id'=>'required|exists:employees,id','work_date'=>'required|date','shift_code'=>'nullable|in:P,S,M,X,L,C,S/M','is_locked'=>'sometimes|boolean','note'=>'nullable']);
        $entry=ScheduleEntry::updateOrCreate(['employee_id'=>$data['employee_id'],'work_date'=>$data['work_date']],['room_id'=>auth()->user()->room_id,'shift_code'=>$data['shift_code']??null,'is_locked'=>$data['is_locked']??false,'source'=>'manual','note'=>$data['note']??null]);
        return response()->json(['ok'=>true,'entry'=>$entry]);
    }
    public function generate(Request $request,ScheduleGeneratorService $service){
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['year'=>'required|integer','month'=>'required|integer|between:1,12','mode'=>'required|in:fill,regenerate','continue'=>'sometimes|boolean']);
        $room=Room::firstOrFail();
        $result=$service->generate($room,$data['year'],$data['month'],$data['mode']==='regenerate',$data['continue']??false);
        $conflicts=(new ScheduleConflictDetector())->audit($room,$data['year'],$data['month']);
        return response()->json(['ok'=>true,'conflicts'=>$conflicts,'entries'=>count($result['entries'])]);
    }
    public function audit(Request $request){
        $room=Room::firstOrFail();
        $data=$request->validate(['year'=>'required|integer','month'=>'required|integer|between:1,12']);
        return response()->json(['conflicts'=>(new ScheduleConflictDetector())->audit($room,$data['year'],$data['month'])]);
    }
    public function export(Request $request){
        $room=Room::firstOrFail();
        $year=(int)$request->query('year',2027);
        $month=(int)$request->query('month',1);
        $spreadsheet=null;

        try {
            $days=Carbon::create($year,$month,1)->daysInMonth;
            $employees=$room->employees()->where('is_active',true)->orderBy('sort_order')->get();
            $entries=ScheduleEntry::where('room_id',$room->id)->whereYear('work_date',$year)->whereMonth('work_date',$month)->get()->keyBy(fn($e)=>$e->employee_id.'-'.$e->work_date->format('j'));
            $spreadsheet=new Spreadsheet();
            $sheet=$spreadsheet->getActiveSheet();
            $sheet->setTitle("Jadwal $month-$year");
            $sheet->mergeCells([1,1,$days+9,1])->setCellValue([1,1],"Sistem Penjadwalan Dinas - {$room->name}");
            $sheet->setCellValue([1,2],'Nama');
            for($d=1;$d<=$days;$d++){
                $sheet->setCellValue([$d+1,2],$d);
                $day=Carbon::create($year,$month,$d)->dayOfWeek;
                if($day===0||$day===6) $sheet->getStyle([$d+1,2])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
            }
            $rekap=['P','S','M','X','L','C','Hari Kerja','Jam'];
            foreach($rekap as $i=>$label) $sheet->setCellValue([$days+$i+2,2],$label);
            $colors=['P'=>'BFDBFE','S'=>'FDE68A','M'=>'C4B5FD','X'=>'D1D5DB','L'=>'BBF7D0','C'=>'FECDD3','S/M'=>'FED7AA'];
            $row=3;
            foreach($employees as $employee){
                $sheet->setCellValue([1,$row],$employee->name);
                if($employee->is_pj){
                    $style=$sheet->getStyle([1,$row]);
                    $style->getFont()->setBold(true)->getColor()->setRGB('EA580C');
                }
                for($d=1;$d<=$days;$d++){
                    $code=$entries[$employee->id.'-'.$d]->shift_code??null;
                    $sheet->setCellValue([$d+1,$row],$code);
                    if($code&&isset($colors[$code])) $sheet->getStyle([$d+1,$row])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($colors[$code]);
                }
                $range="B{$row}:".\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($days+1)."{$row}";
                $col=$days+2;
                foreach(['P','S','M','X','L','C'] as $code){
                    $sheet->setCellValue([$col,$row],'=COUNTIF('.$range.',"'.$code.'")');
                    $col++;
                }
                $sheet->setCellValue([$col,$row],'=SUM('.\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($days+2)."{$row}:".\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($days+7)."{$row})");
                $col++;
                $sheet->setCellValue([$col,$row],'=COUNTIF('.$range.',"P")*'.$room->hours_p.'+COUNTIF('.$range.',"S")*'.$room->hours_s.'+COUNTIF('.$range.',"M")*'.$room->hours_m.'+COUNTIF('.$range.',"C")*'.$room->hours_c);
                $row++;
            }
            $sheet->freezePane('B3');
            $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1);
            $sheet->getStyle("A1:".\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($days+9)."{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("A2:".\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($days+9)."2")->getFont()->setBold(true);

            $stream=fopen('php://temp','w+b');
            if($stream===false) throw new \RuntimeException('Tidak dapat membuat stream file Excel.');
            (new Xlsx($spreadsheet))->save($stream);
            rewind($stream);

            $asciiName=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$room->name);
            if(!is_string($asciiName)||$asciiName==='') $asciiName=$room->name;
            $slug=strtolower(trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', $asciiName), '-'));
            if($slug==='') $slug='ruangan';
            $filename=sprintf('jadwal-dinas-%s-%04d-%02d.xlsx',$slug,$year,$month);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return response()->streamDownload(function() use ($stream) {
                try {
                    if(ob_get_length()>0) ob_end_clean();
                    fpassthru($stream);
                } finally {
                    if(is_resource($stream)) fclose($stream);
                }
            }, $filename, [
                'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control'=>'max-age=0, no-cache, must-revalidate, proxy-revalidate',
                'Pragma'=>'public',
                'X-Content-Type-Options'=>'nosniff',
            ]);
        } catch(\Throwable $exception) {
            if($spreadsheet!==null) $spreadsheet->disconnectWorksheets();
            Log::error('Gagal mengekspor jadwal Excel', [
                'room_id'=>$room->id,
                'year'=>$year,
                'month'=>$month,
                'exception'=>$exception,
            ]);
            return redirect()->route('schedule.index',['year'=>$year,'month'=>$month])
                ->with('error','Export Excel gagal. Silakan coba kembali atau hubungi admin.');
        }
    }
}
