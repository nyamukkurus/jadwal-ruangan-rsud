<?php
namespace App\Http\Controllers;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function index(){ $room=Room::firstOrFail(); $users=User::orderBy('name')->get(); return view('settings.index',compact('room','users')); }
    public function updateRoom(Request $request){
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['name'=>'required','quota_p'=>'required|integer|min:0','quota_s'=>'required|integer|min:0','quota_m'=>'required|integer|min:0','max_x_per_day'=>'required|integer|min:0','max_consecutive_days'=>'required|integer|min:1','hours_p'=>'required|integer|min:0','hours_s'=>'required|integer|min:0','hours_m'=>'required|integer|min:0','hours_c'=>'required|integer|min:0','target_hours_min'=>'required|integer|min:0','target_hours_max'=>'required|integer|min:0']);
        $data['require_pj_per_shift']=$request->boolean('require_pj_per_shift');
        $data['enforce_m_x_l']=$request->boolean('enforce_m_x_l');
        Room::firstOrFail()->update($data); return back()->with('ok','Pengaturan ruangan disimpan.');
    }
    public function storeUser(Request $request){
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['name'=>'required','email'=>'required|email|unique:users,email','password'=>'required|min:6','role'=>'required|in:admin,viewer']);
        $data['room_id']=Room::firstOrFail()->id; $data['password']=Hash::make($data['password']);
        User::create($data); return back()->with('ok','User ditambahkan.');
    }
}
