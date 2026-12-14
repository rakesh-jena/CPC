<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AuditController extends Controller {
    public function index(Request $r){ $q=trim($r->input('q','')); $action=$r->input('action',''); $query=DB::table('audit_logs')->leftJoin('users','users.id','=','audit_logs.user_id')->select('audit_logs.*','users.name as user_name','users.email as user_email'); if($q!=='')$query->where(function($w)use($q){$w->where('audit_logs.entity_id','like','%'.$q.'%')->orWhere('audit_logs.description','like','%'.$q.'%')->orWhere('users.name','like','%'.$q.'%');}); if($action!=='')$query->where('audit_logs.action',$action); $sort=$r->input('sort','newest'); $sorts=['newest'=>['audit_logs.id','desc'],'oldest'=>['audit_logs.id','asc'],'action'=>['audit_logs.action','asc'],'entity'=>['audit_logs.entity_type','asc'],'user'=>['users.name','asc']]; $order=$sorts[$sort]??$sorts['newest']; $logs=$query->orderBy($order[0],$order[1])->paginate(50)->withQueryString(); $actions=DB::table('audit_logs')->distinct()->orderBy('action')->pluck('action'); return view('admin.audit.index',compact('logs','q','action','actions','sort')); }
    public function show($id){ $log=DB::table('audit_logs')->leftJoin('users','users.id','=','audit_logs.user_id')->select('audit_logs.*','users.name as user_name','users.email as user_email')->where('audit_logs.id',$id)->firstOrFail(); return view('admin.audit.show',compact('log')); }
}
