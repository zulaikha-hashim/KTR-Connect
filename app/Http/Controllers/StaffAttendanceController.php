<?php
namespace App\Http\Controllers;
use App\Models\AcademicSession;
use App\Models\ActivityApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
class StaffAttendanceController extends Controller {
 private function activities($session) {
  $q=ActivityApplication::query()->where('status','approved')->whereNotNull('start_at')->whereIn('semester',[1,2]);
  if (!$session || !preg_match('/\b(\d{4})\s*[\/-]\s*(\d{4})\b/',$session->name,$year)) return $q->whereRaw('1=0');
  $q->where('academic_year',$year[1].'/'.$year[2]);
  if(preg_match('/\b(?:semester|sem)\s*[:\-]?\s*([12])\b/i',$session->name,$sem)) $q->where('semester',(int)$sem[1]);
  return $q;
 }
 private static function records($table,$w) { return DB::table($table)->where('academic_session_id',$w->academic_session_id)->where('activity_application_id',$w->activity_application_id); }
 public static function finalize(): void {
  DB::table('staff_attendance_windows')->whereNull('finalized_at')->where('ends_at','<=',now())->orderBy('id')->chunkById(100,function($windows){
   foreach($windows as $candidate) DB::transaction(function() use($candidate){
    $w=DB::table('staff_attendance_windows')->where('id',$candidate->id)->lockForUpdate()->first();
    if(!$w || $w->finalized_at || $w->ends_at>now()->format('Y-m-d H:i:s')) return;
    foreach(DB::table('staff_attendance_entries')->where('window_id',$w->id)->get() as $entry){
     $points=$entry->present_at ? 1 : 0;
     foreach(['student_participations','student_committee_positions'] as $table){
      $q=self::records($table,$w)->whereRaw('UPPER(TRIM(matric_number)) = ?',[$entry->matric_number]);
      $id=$q->min('id'); $q->update(['assigned_points'=>0]);
      if($id && $points){ DB::table($table)->where('id',$id)->update(['assigned_points'=>1]); $points=0; }
     }
    }
    DB::table('staff_attendance_windows')->where('id',$w->id)->update(['finalized_at'=>now()]);
   });
  });
 }
 public function index(Request $r){
  self::finalize(); $sessions=AcademicSession::orderByDesc('name')->get(['id','name']);
  $session=$sessions->firstWhere('id',(int)$r->query('session')); $activities=$this->activities($session)->orderByDesc('start_at')->get(['id','activity_name']);
  $activity=$activities->firstWhere('id',(int)$r->query('activity'));
  $w=$activity ? DB::table('staff_attendance_windows')->where('academic_session_id',$session->id)->where('activity_application_id',$activity->id)->first() : null;
  $entries=$w ? DB::table('staff_attendance_entries')->where('window_id',$w->id)->orderBy('student_name')->get(['matric_number','student_name','role','faculty','present_at']) : [];
  $status=!$w?'none':($w->finalized_at?'closed':($w->starts_at>now()->format('Y-m-d H:i:s')?'scheduled':'open'));
  if($w){foreach(['starts_at','ends_at'] as $key) $w->$key=CarbonImmutable::parse($w->$key,config('app.timezone'))->setTimezone('Asia/Kuala_Lumpur')->format('d M Y, h:i A');}
  return Inertia::render('StaffAttendance',['sessions'=>$sessions,'activities'=>$activities,'sessionId'=>$session?->id,'activityId'=>$activity?->id,'attendanceWindow'=>$w,'entries'=>$entries,'status'=>$status]);
 }
 public function store(Request $r){
  $d=$r->validate(['session'=>'required|integer|exists:academic_sessions,id','activity'=>'required|integer','starts_at'=>'required|date_format:Y-m-d\\TH:i','ends_at'=>'required|date_format:Y-m-d\\TH:i|after:starts_at']);
  $session=AcademicSession::findOrFail($d['session']); $this->activities($session)->findOrFail($d['activity']);
  $start=CarbonImmutable::parse($d['starts_at'],'Asia/Kuala_Lumpur')->setTimezone(config('app.timezone')); $end=CarbonImmutable::parse($d['ends_at'],'Asia/Kuala_Lumpur')->setTimezone(config('app.timezone'));
  if($end->lte(now())) throw ValidationException::withMessages(['ends_at'=>'End time must be in the future.']);
  DB::transaction(function() use($d,$start,$end){
   $w=(object)['academic_session_id'=>$d['session'],'activity_application_id'=>$d['activity']];
   $rows=[]; foreach(['student_participations','student_committee_positions'] as $table) foreach(self::records($table,$w)->get() as $row){
    $matric=strtoupper(trim($row->matric_number)); if(!$matric) continue;
    $role=$row->position??'Participant'; if(isset($rows[$matric])) { $rows[$matric]['role'].=' / '.$role; continue; }
    $rows[$matric]=['matric_number'=>$matric,'student_name'=>$row->student_name,'faculty'=>$row->faculty,'role'=>$role];
   }
   if(!$rows) throw ValidationException::withMessages(['activity'=>'Import the student list first.']);
   $id=DB::table('staff_attendance_windows')->insertOrIgnore(['academic_session_id'=>$d['session'],'activity_application_id'=>$d['activity'],'starts_at'=>$start,'ends_at'=>$end]);
   if(!$id) throw ValidationException::withMessages(['activity'=>'An attendance window already exists.']);
   $window=DB::table('staff_attendance_windows')->where('academic_session_id',$d['session'])->where('activity_application_id',$d['activity'])->first();
   foreach(array_chunk(array_values($rows),200) as $chunk) DB::table('staff_attendance_entries')->insert(array_map(fn($row)=>$row+['window_id'=>$window->id],$chunk));
  });
  return back();
 }
 public function confirm(Request $r,$window){
  $d=$r->validate(['matric_number'=>'required|string|max:100']);
  DB::transaction(function() use($r,$window,$d){
   $w=DB::table('staff_attendance_windows')->where('id',$window)->lockForUpdate()->first(); abort_unless($w,404);
   $now=now()->format('Y-m-d H:i:s');
   if($w->finalized_at || $now<$w->starts_at || $now>=$w->ends_at) throw ValidationException::withMessages(['matric_number'=>'Attendance window is not open.']);
   $count=DB::table('staff_attendance_entries')->where('window_id',$window)->where('matric_number',strtoupper(trim($d['matric_number'])))->whereNull('present_at')->update(['present_at'=>now(),'confirmed_by'=>$r->user()->id]);
   if(!$count) throw ValidationException::withMessages(['matric_number'=>'Student not registered or already present.']);
  }); return back();
 }
}
