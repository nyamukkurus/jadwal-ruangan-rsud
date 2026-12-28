<?php
namespace App\Http\Controllers;
use App\Models\Employee;
use App\Models\Room;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(){ $room=Room::firstOrFail(); $active=$room->employees()->where('is_active',true)->orderBy('sort_order')->get(); $inactive=$room->employees()->where('is_active',false)->orderBy('sort_order')->get(); return view('employees.index',compact('room','active','inactive')); }
    public function store(Request $request){
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['name'=>'required','sort_order'=>'required|integer','is_pj'=>'sometimes|boolean','is_active'=>'sometimes|boolean']);
        Employee::create(['room_id'=>Room::firstOrFail()->id,'name'=>$data['name'],'sort_order'=>$data['sort_order'],'is_pj'=>$request->boolean('is_pj'),'is_active'=>$request->boolean('is_active',true)]);
        return back()->with('ok','Pegawai ditambahkan.');
    }
    public function update(Request $request,Employee $employee){
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['name'=>'required','sort_order'=>'required|integer','is_pj'=>'sometimes|boolean','is_active'=>'sometimes|boolean']);
        $employee->update(['name'=>$data['name'],'sort_order'=>$data['sort_order'],'is_pj'=>$request->boolean('is_pj'),'is_active'=>$request->boolean('is_active')]);
        return back()->with('ok','Pegawai diperbarui.');
    }
    public function toggle(Employee $employee){
        abort_unless(auth()->user()->role==='admin',403);
        $employee->update(['is_active'=>!$employee->is_active]);
        return back();
    }
}
