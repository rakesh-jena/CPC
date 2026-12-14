<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ImportHistoryController extends Controller {
    public function index(Request $r){
        $status=$r->input('status',''); $dataset=$r->input('dataset',''); $term=trim($r->input('q',''));
        $q=DB::table('import_history')->leftJoin('users','users.id','=','import_history.user_id')->select('import_history.*','users.name as user_name');
        if($status!=='') $q->where('import_history.status',$status);
        if($dataset!=='') $q->where('import_history.dataset',$dataset);
        if($term!=='') $q->where(function($w)use($term){$w->where('import_history.filename','like','%'.$term.'%')->orWhere('users.name','like','%'.$term.'%')->orWhere('import_history.error_summary','like','%'.$term.'%');});
        $sort=$r->input('sort','newest');
        $sorts=['newest'=>['import_history.created_at','desc'],'oldest'=>['import_history.created_at','asc'],'dataset'=>['import_history.dataset','asc'],'filename'=>['import_history.filename','asc'],'status'=>['import_history.status','asc'],'rows'=>['import_history.row_count','desc']];
        $order=$sorts[$sort]??$sorts['newest'];
        $imports=$q->orderBy($order[0],$order[1])->orderByDesc('import_history.id')->paginate(30)->withQueryString();
        $statuses=DB::table('import_history')->distinct()->orderBy('status')->pluck('status');
        $datasets=DB::table('import_history')->distinct()->orderBy('dataset')->pluck('dataset');
        return view('admin.imports.history',compact('imports','status','dataset','term','statuses','datasets','sort'));
    }
    public function show($id){ $import=DB::table('import_history')->leftJoin('users as u','u.id','=','import_history.user_id')->leftJoin('users as a','a.id','=','import_history.approved_by')->select('import_history.*','u.name as user_name','a.name as approver_name')->where('import_history.id',$id)->firstOrFail(); return view('admin.imports.history-show',compact('import')); }
}
