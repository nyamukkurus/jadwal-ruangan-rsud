<?php
namespace Database\Seeders;
use App\Models\Room;
use App\Models\Employee;
use App\Models\ScheduleEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $room = Room::create(['name'=>'Ruangan Utama']);
        $names=['Dwi Puspitasari','Rizky Septiani','Rizki Wulandari','Lusi','Syahfitria','Desy Puja Jayanti','Diah Suci','Silvia Untari','Anisah Robiyatun','Ropina Yunisca','Intan','Laras','Ivan','Lia','Zidah','Risna','Miranti'];
        $employees=[];
        foreach($names as $i=>$name){
            $active=$name!== 'Miranti';
            $employees[$name]=Employee::create(['room_id'=>$room->id,'name'=>$name,'sort_order'=>$i+1,'is_pj'=>$active&&$i<4,'is_active'=>$active]);
        }
        User::create(['room_id'=>$room->id,'name'=>'Admin Ruangan','email'=>'admin@ruangan.local','password'=>Hash::make('password123'),'role'=>'admin']);
        User::create(['room_id'=>$room->id,'name'=>'Staff Viewer','email'=>'staff@ruangan.local','password'=>Hash::make('password123'),'role'=>'viewer']);
        $requests=[
            'Dwi Puspitasari'=>[1=>'L',9=>'X',10=>'L'],'Rizky Septiani'=>[10=>'X',11=>'L',15=>'L',16=>'C',17=>'C',18=>'C',19=>'C',20=>'C',21=>'C'],
            'Rizki Wulandari'=>[3=>'L',10=>'X',11=>'L',25=>'X',26=>'L',27=>'C',28=>'C',29=>'C'],'Lusi'=>[3=>'X',4=>'L',5=>'C',6=>'C',7=>'S/M',16=>'X',17=>'L'],
            'Syahfitria'=>[1=>'M',9=>'X',10=>'L',15=>'C',23=>'X',24=>'L'],'Desy Puja Jayanti'=>[1=>'P',2=>'M',3=>'M',4=>'X',5=>'L'],
            'Diah Suci'=>[1=>'L',10=>'L'],'Silvia Untari'=>[1=>'M',2=>'M',30=>'X',31=>'L'],'Anisah Robiyatun'=>[1=>'X',2=>'L',9=>'X',10=>'L',20=>'X',21=>'L',22=>'C',23=>'C'],
            'Ropina Yunisca'=>[1=>'C',2=>'C',3=>'C',4=>'M',22=>'X',23=>'L',24=>'C',30=>'L'],'Intan'=>[1=>'M',2=>'X',3=>'L',9=>'L',10=>'C',24=>'L',31=>'L'],
            'Laras'=>[1=>'X',2=>'L',6=>'M',7=>'X',8=>'L',9=>'C',16=>'X',17=>'L'],'Ivan'=>[9=>'X',10=>'L'],
            'Lia'=>[12=>'M',13=>'M',14=>'X',15=>'L',27=>'M',28=>'M',29=>'X',30=>'L'],'Zidah'=>[1=>'L',5=>'L',28=>'X',29=>'L',30=>'C',31=>'C'],'Risna'=>[7=>'L',21=>'L'],
        ];
        foreach($requests as $name=>$days){
            foreach($days as $day=>$shift){
                ScheduleEntry::create(['room_id'=>$room->id,'employee_id'=>$employees[$name]->id,'work_date'=>sprintf('2027-01-%02d',$day),'shift_code'=>$shift,'is_locked'=>true,'source'=>'request']);
            }
        }
    }
}
