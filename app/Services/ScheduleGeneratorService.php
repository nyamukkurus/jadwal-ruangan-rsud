<?php
namespace App\Services;
use App\Models\Room;
use App\Models\ScheduleEntry;
use Carbon\Carbon;

class ScheduleGeneratorService
{
    public function generate(Room $room, int $year, int $month, bool $regenerate=false, bool $continuePattern=false): array
    {
        $days=Carbon::create($year,$month,1)->daysInMonth;
        $active=$room->employees()->where('is_active',true)->orderBy('sort_order')->get();
        $entries=[];
        for($d=1;$d<=$days;$d++){
            $date=sprintf('%04d-%02d-%02d',$year,$month,$d);
            foreach($active as $employee){
                $entry=ScheduleEntry::firstOrNew(['room_id'=>$room->id,'employee_id'=>$employee->id,'work_date'=>$date]);
                if($entry->exists && $entry->is_locked) { $entries[$employee->id][$d]=$entry->shift_code; continue; }
                if($entry->exists && $regenerate) { $entry->delete(); $entry=new ScheduleEntry(['room_id'=>$room->id,'employee_id'=>$employee->id,'work_date'=>$date]); }
                $entries[$employee->id][$d]=$entry->shift_code ?? null;
            }
        }
        $hours=['P'=>$room->hours_p,'S'=>$room->hours_s,'M'=>$room->hours_m,'C'=>$room->hours_c];
        $totals=array_fill_keys($active->pluck('id')->all(),0);
        foreach($entries as $eid=>$daysMap){
            foreach($daysMap as $code) if(in_array($code,['P','S','M','C'])) $totals[$eid]+= $hours[$code]??0;
        }
        for($d=1;$d<=$days;$d++){
            $date=sprintf('%04d-%02d-%02d',$year,$month,$d);
            $counts=['P'=>0,'S'=>0,'M'=>0,'X'=>0];
            foreach($active as $employee){
                $code=$entries[$employee->id][$d]??null;
                if($code==='S/M') $code=null;
                if(in_array($code,['P','S','M','X'])) $counts[$code]++;
            }
            // Month pattern continuation at the beginning
            if($continuePattern && $d<=2){
                $prev=$this->previousCodes($room,$year,$month);
                if($d===1 && in_array(end($prev)??null,['M','X'])) {
                    $required=end($prev)==='M'?'X':'L';
                    foreach($active as $employee) if(!($entries[$employee->id][$d]??null)) { /* no employee-specific previous pattern */ }
                }
            }
            foreach($active as $employee){
                $eid=$employee->id;
                $code=$entries[$eid][$d]??null;
                if($code!==null) continue;
                $needed=['P'=>$room->quota_p-$counts['P'],'S'=>$room->quota_s-$counts['S'],'M'=>$room->quota_m-$counts['M']];
                $consecutive=$this->consecutiveCount($entries,$eid,$d,$room->max_consecutive_days);
                $prev=$entries[$eid][$d-1]??null;
                $prev2=$entries[$eid][$d-2]??null;
                $forceX=false;$forceL=false;
                if($room->enforce_m_x_l && $prev==='M') $forceX=true;
                if($room->enforce_m_x_l && $prev==='X' && $prev2==='M') $forceL=true;
                if($forceX || $consecutive>=($room->max_consecutive_days-1)){ $code='X'; }
                elseif($forceL){ $code='L'; }
                else{
                    $choices=[];
                    foreach(['P','S','M'] as $shift) if(($needed[$shift]??0)>0) $choices[]=$shift;
                    if(!$choices || $totals[$eid]>=$room->target_hours_max) $code=($counts['X']<$room->max_x_per_day?'X':'L');
                    else{
                        usort($choices,function($a,$b)use($totals,$eid,$employee,$room,$hours,$choices){
                            $distA=abs($totals[$eid]+$hours[$a]-($room->target_hours_min+$room->target_hours_max)/2);
                            $distB=abs($totals[$eid]+$hours[$b]-($room->target_hours_min+$room->target_hours_max)/2);
                            $pjA=$employee->is_pj&&$a!=='X'?0:1; $pjB=$employee->is_pj&&$b!=='X'?0:1;
                            return $distA<=>$distB;
                        });
                        $code=$choices[0];
                    }
                }
                $entries[$eid][$d]=$code;
                if(in_array($code,['P','S','M','X'])) $counts[$code]++;
                if(in_array($code,['P','S','M','C'])) $totals[$eid]+=$hours[$code]??0;
                ScheduleEntry::updateOrCreate(['room_id'=>$room->id,'employee_id'=>$eid,'work_date'=>$date],['shift_code'=>$code,'is_locked'=>false,'source'=>'auto']);
            }
        }
        return ['entries'=>ScheduleEntry::where('room_id',$room->id)->whereBetween('work_date',[sprintf('%04d-%02d-01',$year,$month),Carbon::create($year,$month,1)->endOfMonth()->toDateString()])->get()];
    }
    private function consecutiveCount(array $entries,int $eid,int $day,int $limit): int {
        $count=0;
        for($d=$day-1;$d>=1;$d--){
            if(in_array($entries[$eid][$d]??null,['P','S','M'])) $count++; else break;
        }
        return $count;
    }
    private function previousCodes(Room $room,int $year,int $month): array {
        $prev=Carbon::create($year,$month,1)->subMonth(); $codes=[];
        $entries=ScheduleEntry::where('room_id',$room->id)->whereYear('work_date',$prev->year)->whereMonth('work_date',$prev->month)->get();
        for($d=max(1,$prev->daysInMonth-5);$d<=$prev->daysInMonth;$d++){
            $codes[$d]=[];
        }
        return [];
    }
}
