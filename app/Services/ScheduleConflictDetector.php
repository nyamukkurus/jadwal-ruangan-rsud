<?php
namespace App\Services;
use App\Models\Room;
use Carbon\Carbon;

class ScheduleConflictDetector
{
    public function audit(Room $room,int $year,int $month): array
    {
        $conflicts=[];
        $days=Carbon::create($year,$month,1)->daysInMonth;
        $employees=$room->employees()->where('is_active',true)->with(['entries'=>fn($q)=>$q->whereYear('work_date',$year)->whereMonth('work_date',$month)] )->get();
        for($d=1;$d<=$days;$d++){
            $date=sprintf('%04d-%02d-%02d',$year,$month,$d);
            $counts=['P'=>0,'S'=>0,'M'=>0,'X'=>0];
            $pjs=['P'=>0,'S'=>0,'M'=>0];
            foreach($employees as $employee){
                $entry=$employee->entries->first(fn($e)=>$e->work_date->day==$d);
                $code=$entry?->shift_code;
                if(isset($counts[$code])) $counts[$code]++;
                if(in_array($code,['P','S','M'])&&$employee->is_pj) $pjs[$code]++;
            }
            foreach(['P'=>'quota_p','S'=>'quota_s','M'=>'quota_m'] as $shift=>$quota) {
                if($counts[$shift]!==$room->$quota) $conflicts[]=['date'=>$date,'type'=>"Kuota $shift tidak terpenuhi",'detail'=>"$counts[$shift] dari {$room->$quota}",'employee_id'=>null];
                if($room->require_pj_per_shift&&$pjs[$shift]<1) $conflicts[]=['date'=>$date,'type'=>"PJ shift $shift tidak tersedia",'detail'=>'Tidak ada pegawai PJ pada shift ini','employee_id'=>null];
            }
            if($counts['X']>$room->max_x_per_day) $conflicts[]=['date'=>$date,'type'=>'Jumlah X melebihi batas','detail'=>"{$counts['X']} dari maksimal {$room->max_x_per_day}",'employee_id'=>null];
        }
        return $conflicts;
    }
}
