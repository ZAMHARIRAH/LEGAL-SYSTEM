<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\DisputeLog;
use App\Models\AdvisoryLog;
use App\Models\LegalRequest;
use App\Models\Obligation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\MatterService;
use App\Services\NotifyService;
use Illuminate\Http\Request;

class AdminMatterController extends Controller
{
    public function index(Request $request)
    {
        $q = LegalRequest::with(['client','parentDispute']);
        if ($request->filled('type')) $q->where('type', $request->type);
        if ($request->filled('status')) $q->where('status', $request->status);
        if ($request->filled('agreement_name')) $q->where('agreement_name', 'like', '%'.$request->agreement_name.'%');
        if ($request->filled('matter_id')) $q->where('matter_id', 'like', '%'.$request->matter_id.'%');
        if ($request->filled('reference_id')) $q->where('reference_id', 'like', '%'.$request->reference_id.'%');
        if ($request->filled('department_company')) $q->where('department_company', 'like', '%'.$request->department_company.'%');
        if ($request->filled('client')) {
            $clientTerm = $request->client;
            $q->where(function ($query) use ($clientTerm) {
                $query->whereHas('client', fn($client) => $client->where('name', 'like', '%'.$clientTerm.'%'))
                      ->orWhere('pending_client_name', 'like', '%'.$clientTerm.'%')
                      ->orWhere('pending_client_email', 'like', '%'.$clientTerm.'%');
            });
        }
        if ($request->filled('urgency')) $q->where('deadline_urgency', $request->urgency);
        if ($request->input('type') === 'dispute') {
            $q->orderByRaw('COALESCE(dispute_parent_id, id) desc')
              ->orderByRaw('CASE WHEN dispute_parent_id IS NULL THEN 0 ELSE 1 END asc')
              ->orderBy('dispute_related_sequence')
              ->orderBy('id');
        } else {
            $q->latest();
        }
        $matters = $q->paginate(15)->withQueryString();
        return view('admin.matters.index', compact('matters'));
    }

    public function show(LegalRequest $legalRequest, MatterService $matterService)
    {
        $legalRequest->load(['client','attachments','clauseLogs.user','infoRequests','finalDrafts','faircopies','dulyStamps','obligation','disputeLogs.user','relatedDisputes','parentDispute','advisoryLogs.user']);
        $currentSlaDays = $matterService->currentSlaBusinessDays($legalRequest);
        return view('admin.matters.show', ['matter'=>$legalRequest, 'currentSlaDays'=>$currentSlaDays]);
    }

    public function cooApprove(LegalRequest $legalRequest, NotifyService $notify)
    {
        $newStatus = $legalRequest->isContract() ? 'contract_approved_for_review' : ($legalRequest->isAdvisory() ? 'advisory_approved' : 'approved_pending_flow');
        $legalRequest->update([
            'coo_status'=>'approved',
            'status'=>$newStatus,
        ]);
        $label = $legalRequest->isAdvisory() ? 'Legal Advisory request approved' : 'Request approved';
        $notify->notifyUser(
            $legalRequest->client,
            $legalRequest,
            $label.': '.$legalRequest->matter_id,
            '<p>Your '.$legalRequest->typeLabel().' request has been approved by the legal administrator. The legal team will proceed with review and advisory preparation.</p>',
            [
                'button_label'=>'Open Request',
                'button_url'=>route('client.login', ['redirect'=>route('client.requests.show',$legalRequest)]),
                'event_label'=>'Request Approved',
            ]
        );
        return back()->with('success', $legalRequest->isAdvisory() ? 'Admin approval recorded.' : 'Management approval recorded.');
    }

    public function cooReject(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        $data = $request->validate(['remark'=>'required|string']);
        $status = $legalRequest->isAdvisory() ? 'advisory_rejected' : 'terminated_rejected_by_management';
        $legalRequest->update([
            'coo_status'=>'rejected',
            'coo_reject_remark'=>$data['remark'],
            'status'=>$status,
            'closed_at'=>now('Asia/Kuala_Lumpur'),
            'sla_running_started_at'=>null,
        ]);
        $notify->notifyUser($legalRequest->client, $legalRequest, 'Request rejected: '.$legalRequest->matter_id, '<p>Your request has been rejected.</p><p><strong>Remark:</strong><br>'.nl2br(e($data['remark'])).'</p>');
        return back()->with('success','Request rejected and closed.');
    }


    public function createAdvisory()
    {
        $clients = User::where('role','client')->orderBy('name')->get();
        return view('admin.matters.create-advisory', compact('clients'));
    }

    public function storeAdvisory(Request $request, MatterService $matterService, NotifyService $notify)
    {
        $data = $request->validate([
            'client_id'=>'nullable|exists:users,id',
            'pending_client_name'=>'nullable|string|max:255|required_without:client_id',
            'pending_client_email'=>'nullable|email|max:255|required_without:client_id',
            'pending_client_department'=>'nullable|string|max:255',
            'description'=>'required|string',
            'deadline_urgency'=>'required|string|max:80',
            'attachment'=>'nullable|file|max:10240',
            'advisory_category'=>'nullable|in:contract_agreement,compliance_regulatory,ip,disputes,others',
            'advisory_other_category'=>'nullable|string',
            'consultation_remark'=>'nullable|string',
            'consultation_attachment'=>'nullable|file|max:10240',
            'risk_level'=>'nullable|in:low,medium,serious,high',
            'advisory_final'=>'nullable|file|max:10240',
        ]);

        $linkedClient = null;
        if (!empty($data['client_id'])) {
            $linkedClient = User::where('role', 'client')->find($data['client_id']);
        } elseif (!empty($data['pending_client_email'])) {
            $linkedClient = User::where('role', 'client')->whereRaw('LOWER(email) = ?', [strtolower($data['pending_client_email'])])->first();
        }

        $matter = LegalRequest::create([
            'matter_id'=>$matterService->generateMatterId('advisory'),
            'client_id'=>$linkedClient?->id,
            'pending_client_name'=>$linkedClient?->name ?: ($data['pending_client_name'] ?? null),
            'pending_client_email'=>$linkedClient?->email ?: ($data['pending_client_email'] ?? null),
            'pending_client_department'=>$linkedClient?->department ?: ($data['pending_client_department'] ?? null),
            'department_company'=>$linkedClient?->department ?: ($data['pending_client_department'] ?? null),
            'type'=>'advisory',
            'description'=>$data['description'],
            'deadline_urgency'=>$data['deadline_urgency'],
            'status'=>$request->hasFile('advisory_final') ? 'advisory_completed' : 'advisory_approved',
            'coo_status'=>'approved',
            'advisory_category'=>$data['advisory_category'] ?? null,
            'advisory_other_category'=>$data['advisory_other_category'] ?? null,
            'advisory_category_locked'=>filled($data['advisory_category'] ?? null),
            'consultation_remark'=>$data['consultation_remark'] ?? null,
            'risk_level'=>$data['risk_level'] ?? null,
            'closed_at'=>$request->hasFile('advisory_final') ? now('Asia/Kuala_Lumpur') : null,
            'advisory_report_year'=>(int) now('Asia/Kuala_Lumpur')->format('Y'),
            'advisory_report_month'=>(int) now('Asia/Kuala_Lumpur')->format('n'),
        ]);

        if ($request->hasFile('attachment')) {
            $f=$request->file('attachment');
            $matter->attachments()->create(['uploaded_by'=>'admin','label'=>'Manual advisory request attachment','original_name'=>$f->getClientOriginalName(),'path'=>$f->store('legal2u/request-attachments','public'),'mime'=>$f->getMimeType(),'size'=>$f->getSize()]);
        }
        if ($request->hasFile('consultation_attachment')) {
            $f=$request->file('consultation_attachment');
            $matter->update(['consultation_attachment_path'=>$f->store('legal2u/advisory-consultation','public'),'consultation_attachment_original_name'=>$f->getClientOriginalName()]);
        }
        if (filled($matter->consultation_remark) || filled($matter->risk_level) || filled($matter->consultation_attachment_path)) {
            $matter->advisoryLogs()->create([
                'user_id'=>auth()->id(),
                'log_type'=>'manual_consultation_entry',
                'remark'=>$matter->consultation_remark,
                'risk_level'=>$matter->risk_level,
                'attachment_path'=>$matter->consultation_attachment_path,
                'attachment_original_name'=>$matter->consultation_attachment_original_name,
            ]);
        }
        if ($request->hasFile('advisory_final')) {
            $f=$request->file('advisory_final');
            $matter->update(['advisory_final_attachment_path'=>$f->store('legal2u/advisory-final','public'),'advisory_final_attachment_original_name'=>$f->getClientOriginalName()]);
            $matter->advisoryLogs()->create([
                'user_id'=>auth()->id(),
                'log_type'=>'final_advisory_upload',
                'remark'=>'Final advisory document uploaded.',
                'risk_level'=>$matter->risk_level,
                'attachment_path'=>$matter->advisory_final_attachment_path,
                'attachment_original_name'=>$matter->advisory_final_attachment_original_name,
            ]);
            if ($matter->client) {
                $notify->notifyUser($matter->client, $matter, 'Legal advisory final document submitted: '.$matter->matter_id, '<p>The legal department has submitted the final advisory document. This advisory request is now completed.</p>', ['button_label'=>'View Advisory','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$matter)]),'event_label'=>'Advisory Completed','attachments'=>[$matter->advisory_final_attachment_path]]);
            }
        } else {
            if ($matter->client) {
                $notify->notifyUser($matter->client, $matter, 'Legal advisory request created: '.$matter->matter_id, '<p>The legal department has created a Legal Advisory matter for your reference. Further updates will appear in Legal2U.</p>', ['button_label'=>'View Advisory','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$matter)]),'event_label'=>'Manual Advisory Created']);
            }
        }

        $message = $matter->client_id
            ? 'Manual advisory matter created and linked to the selected client account.'
            : 'Manual advisory matter created. It will appear automatically once the client registers using the saved email address.';

        return redirect()->route('admin.matters.show',$matter)->with('success',$message);
    }


    public function createDispute()
    {
        return view('admin.matters.create-dispute', ['parent' => null]);
    }

    public function createRelatedDispute(LegalRequest $legalRequest)
    {
        abort_if(!$legalRequest->isDispute(), 404);
        $parent = $legalRequest->dispute_parent_id ? $legalRequest->parentDispute : $legalRequest;
        return view('admin.matters.create-dispute', ['parent' => $parent]);
    }

    public function storeRelatedDispute(Request $request, LegalRequest $legalRequest, MatterService $matterService)
    {
        abort_if(!$legalRequest->isDispute(), 404);
        $parent = $legalRequest->dispute_parent_id ? $legalRequest->parentDispute : $legalRequest;
        return $this->saveDispute($request, $matterService, $parent);
    }

    public function storeDispute(Request $request, MatterService $matterService)
    {
        return $this->saveDispute($request, $matterService, null);
    }

    private function saveDispute(Request $request, MatterService $matterService, ?LegalRequest $parentDispute = null)
    {
        $data = $request->validate([
            'dispute_parties'=>'required|string',
            'dispute_date_received'=>'required|date',
            'dispute_summary'=>'required|string',
            'dispute_remark'=>'nullable|string',
            'attachment'=>'nullable|file|max:10240',
            'dispute_case_kind'=>'required|in:court,no_court',
            'dispute_case_type'=>'nullable|required_if:dispute_case_kind,court|in:civil,criminal',
            'dispute_relation_note'=>'nullable|string',
            'dispute_court_case_number'=>'nullable|required_if:dispute_case_kind,court|string|max:255',
            'dispute_judge_name'=>'nullable|string|max:255',
            'dispute_court_status'=>'nullable|required_if:dispute_case_kind,court|in:completed,pending',
            'dispute_court_type'=>'nullable|required_if:dispute_case_kind,court|in:magistrate,sessions,high_court,custom',
            'dispute_court_type_custom'=>'nullable|required_if:dispute_court_type,custom|string|max:255',
            'court_log_date'=>'nullable|date',
            'court_log_judge_name'=>'nullable|string|max:255',
            'court_log_remark'=>'nullable|string',
            'court_log_attachment'=>'nullable|file|max:10240',
            'dispute_limitation_mode'=>'nullable|required_if:dispute_case_kind,no_court|in:date,no_date',
            'dispute_limitation_start_date'=>'nullable|required_if:dispute_limitation_mode,date|date',
        ]);

        $internalClient = User::firstOrCreate(
            ['email' => 'internal.legal@legal2u.local'],
            ['name' => 'Internal Legal Department', 'password' => bcrypt('password'), 'role' => 'client', 'department' => 'Legal Department']
        );

        $path = null; $name = null;
        if ($request->hasFile('attachment')) {
            $f = $request->file('attachment');
            $path = $f->store('legal2u/disputes','public');
            $name = $f->getClientOriginalName();
        }

        $isCourt = $data['dispute_case_kind'] === 'court';
        $startDate = null; $dueDate = null;
        if (!$isCourt) {
            $startDate = ($data['dispute_limitation_mode'] ?? null) === 'date'
                ? \Carbon\Carbon::parse($data['dispute_limitation_start_date'], 'Asia/Kuala_Lumpur')
                : now('Asia/Kuala_Lumpur');
            $dueDate = $matterService->addBusinessDays($startDate, 7);
        }

        $matter = LegalRequest::create([
            'matter_id' => $parentDispute ? $parentDispute->matter_id : $matterService->generateMatterId('dispute'),
            'client_id' => $internalClient->id,
            'type' => 'dispute',
            'description' => $data['dispute_summary'],
            'clause_remark' => null,
            'deadline_urgency' => $isCourt ? 'Court Case' : 'No Court Case',
            'status' => $isCourt ? 'dispute_pending_court_update' : 'dispute_pending_response',
            'coo_status' => 'approved',
            'dispute_parties' => $data['dispute_parties'],
            'dispute_date_received' => $data['dispute_date_received'],
            'dispute_summary' => $data['dispute_summary'],
            'dispute_remark' => $data['dispute_remark'] ?? null,
            'dispute_attachment_path' => $path,
            'dispute_attachment_original_name' => $name,
            'dispute_is_court_case' => $isCourt,
            'dispute_case_type' => $isCourt ? ($data['dispute_case_type'] ?? null) : null,
            'dispute_parent_id' => $parentDispute?->id,
            'dispute_related_sequence' => $parentDispute ? ((int) $parentDispute->relatedDisputes()->count() + 1) : null,
            'dispute_relation_note' => $parentDispute ? ($data['dispute_relation_note'] ?? null) : null,
            'dispute_report_year' => (int) \Carbon\Carbon::parse($data['dispute_date_received'], 'Asia/Kuala_Lumpur')->format('Y'),
            'dispute_report_month' => (int) \Carbon\Carbon::parse($data['dispute_date_received'], 'Asia/Kuala_Lumpur')->format('n'),
            'dispute_court_case_number' => $isCourt ? ($data['dispute_court_case_number'] ?? null) : null,
            'dispute_judge_name' => $isCourt ? ($data['dispute_judge_name'] ?? null) : null,
            'dispute_court_status' => $isCourt ? ($data['dispute_court_status'] ?? null) : null,
            'dispute_court_type' => $isCourt ? ($data['dispute_court_type'] ?? null) : null,
            'dispute_court_type_custom' => $isCourt ? ($data['dispute_court_type_custom'] ?? null) : null,
            'dispute_limitation_mode' => !$isCourt ? ($data['dispute_limitation_mode'] ?? 'no_date') : null,
            'dispute_limitation_start_date' => !$isCourt ? $startDate->toDateString() : null,
            'dispute_limitation_due_date' => !$isCourt ? $dueDate->toDateString() : null,
        ]);

        if (filled($data['dispute_remark'] ?? null) || $parentDispute) {
            $matter->disputeLogs()->create([
                'user_id'=>auth()->id(),
                'log_type'=>$parentDispute ? 'related_case_created' : 'initial_remark',
                'log_date'=>now('Asia/Kuala_Lumpur')->toDateString(),
                'remark'=>($parentDispute ? ('Related matter created under '.$parentDispute->matter_id.'. '.($data['dispute_relation_note'] ?? '')) : ($data['dispute_remark'] ?? null)),
            ]);
        }

        if ($isCourt && (($data['court_log_remark'] ?? null) || $request->hasFile('court_log_attachment') || ($data['court_log_date'] ?? null))) {
            $logPath = null; $logName = null;
            if ($request->hasFile('court_log_attachment')) {
                $f = $request->file('court_log_attachment');
                $logPath = $f->store('legal2u/dispute-logs','public');
                $logName = $f->getClientOriginalName();
            }
            $matter->disputeLogs()->create([
                'user_id'=>auth()->id(),
                'log_type'=>'court_update',
                'court_status'=>$data['dispute_court_status'] ?? null,
                'judge_name'=>$data['court_log_judge_name'] ?? ($data['dispute_judge_name'] ?? null),
                'log_date'=>$data['court_log_date'] ?? now('Asia/Kuala_Lumpur')->toDateString(),
                'remark'=>$data['court_log_remark'] ?? null,
                'attachment_path'=>$logPath,
                'attachment_original_name'=>$logName,
            ]);
        }

        return redirect()->route('admin.matters.show',$matter)->with('success',$parentDispute ? 'Related dispute case added under parent matter.' : 'Dispute case created.');
    }

    public function updateDisputeCourt(Request $request, LegalRequest $legalRequest)
    {
        abort_if(!$legalRequest->isDispute() || !$legalRequest->dispute_is_court_case, 404);
        $data = $request->validate([
            'dispute_court_status'=>'required|in:completed,pending',
            'dispute_judge_name'=>'nullable|string|max:255',
            'log_date'=>'required|date',
            'remark'=>'required|string',
            'attachment'=>'nullable|file|max:10240',
        ]);
        $path = null; $name = null;
        if ($request->hasFile('attachment')) {
            $f=$request->file('attachment');
            $path=$f->store('legal2u/dispute-logs','public');
            $name=$f->getClientOriginalName();
        }
        $legalRequest->update([
            'dispute_court_status'=>$data['dispute_court_status'],
            'dispute_judge_name'=>$data['dispute_judge_name'] ?? null,
        ]);
        $legalRequest->disputeLogs()->create([
            'user_id'=>auth()->id(),
            'log_type'=>'court_update',
            'court_status'=>$data['dispute_court_status'],
            'judge_name'=>$data['dispute_judge_name'] ?? null,
            'log_date'=>$data['log_date'],
            'remark'=>$data['remark'],
            'attachment_path'=>$path,
            'attachment_original_name'=>$name,
        ]);
        return back()->with('success','Court case update saved with date/time log.');
    }

    public function updateDisputeLog(Request $request, DisputeLog $disputeLog)
    {
        $matter = $disputeLog->legalRequest;
        abort_if(!$matter || !$matter->isDispute(), 404);
        $data = $request->validate([
            'court_status'=>'nullable|in:completed,pending',
            'judge_name'=>'nullable|string|max:255',
            'log_date'=>'required|date',
            'remark'=>'required|string',
            'attachment'=>'nullable|file|max:10240',
        ]);
        $path = $disputeLog->attachment_path;
        $name = $disputeLog->attachment_original_name;
        if ($request->hasFile('attachment')) {
            $f = $request->file('attachment');
            $path = $f->store('legal2u/dispute-logs','public');
            $name = $f->getClientOriginalName();
        }
        $disputeLog->update([
            'court_status'=>$data['court_status'] ?? $disputeLog->court_status,
            'judge_name'=>$data['judge_name'] ?? null,
            'log_date'=>$data['log_date'],
            'remark'=>$data['remark'],
            'attachment_path'=>$path,
            'attachment_original_name'=>$name,
        ]);

        $latestCourtLog = $matter->disputeLogs()->where('log_type','court_update')->latest('id')->first();
        if ($latestCourtLog && $latestCourtLog->id === $disputeLog->id) {
            $matter->update([
                'dispute_court_status'=>$disputeLog->court_status ?: $matter->dispute_court_status,
                'dispute_judge_name'=>$disputeLog->judge_name ?: $matter->dispute_judge_name,
            ]);
        }

        return back()->with('success','Dispute log updated.');
    }

    public function closeDispute(LegalRequest $legalRequest)
    {
        abort_if(!$legalRequest->isDispute(), 404);
        $legalRequest->update(['status'=>'dispute_completed','closed_at'=>now('Asia/Kuala_Lumpur')]);
        return back()->with('success','Dispute case closed and marked completed.');
    }

    public function updateDisputeLimitation(Request $request, LegalRequest $legalRequest, MatterService $matterService)
    {
        abort_if(!$legalRequest->isDispute() || $legalRequest->dispute_is_court_case, 404);
        $data = $request->validate([
            'dispute_limitation_mode'=>'required|in:date,no_date',
            'dispute_limitation_start_date'=>'nullable|required_if:dispute_limitation_mode,date|date',
        ]);
        $start = $data['dispute_limitation_mode'] === 'date'
            ? \Carbon\Carbon::parse($data['dispute_limitation_start_date'], 'Asia/Kuala_Lumpur')
            : now('Asia/Kuala_Lumpur');
        $due = $matterService->addBusinessDays($start, 7);
        $legalRequest->update([
            'dispute_limitation_mode'=>$data['dispute_limitation_mode'],
            'dispute_limitation_start_date'=>$start->toDateString(),
            'dispute_limitation_due_date'=>$due->toDateString(),
        ]);
        $legalRequest->disputeLogs()->create([
            'user_id'=>auth()->id(),
            'log_type'=>'limitation_update',
            'log_date'=>now('Asia/Kuala_Lumpur')->toDateString(),
            'remark'=>'Limitation deadline updated. Start date: '.$start->format('d/m/Y').'. Due date: '.$due->format('d/m/Y').'.',
        ]);
        return back()->with('success','Limitation deadline updated.');
    }

    public function uploadDisputeResponse(Request $request, LegalRequest $legalRequest)
    {
        abort_if(!$legalRequest->isDispute() || $legalRequest->dispute_is_court_case, 404);
        $data = $request->validate(['response_attachment'=>'required|file|max:10240','remark'=>'nullable|string']);
        $f=$request->file('response_attachment');
        $path=$f->store('legal2u/dispute-response','public');
        $legalRequest->update([
            'dispute_response_attachment_path'=>$path,
            'dispute_response_attachment_original_name'=>$f->getClientOriginalName(),
            'status'=>'dispute_completed',
            'closed_at'=>now('Asia/Kuala_Lumpur'),
        ]);
        $legalRequest->disputeLogs()->create([
            'user_id'=>auth()->id(),
            'log_type'=>'response_attachment',
            'log_date'=>now('Asia/Kuala_Lumpur')->toDateString(),
            'remark'=>$data['remark'] ?? 'Response attachment uploaded. Case completed.',
            'attachment_path'=>$path,
            'attachment_original_name'=>$f->getClientOriginalName(),
        ]);
        return back()->with('success','Response attachment uploaded. Dispute case completed.');
    }

    public function updateAdvisoryCategory(Request $request, LegalRequest $legalRequest)
    {
        abort_if(!$legalRequest->isAdvisory(), 404);
        $data = $request->validate([
            'advisory_category'=>'required|in:contract_agreement,compliance_regulatory,ip,disputes,others',
            'advisory_other_category'=>'nullable|string',
        ]);
        $legalRequest->update([
            'advisory_category'=>$data['advisory_category'],
            'advisory_other_category'=>$data['advisory_category']==='others' ? ($data['advisory_other_category'] ?? null) : null,
            'advisory_category_locked'=>true,
            'status'=>'advisory_category_selected',
        ]);
        return response()->json(['ok'=>true,'category_label'=>$legalRequest->fresh()->advisoryCategoryLabel()]);
    }

    public function unlockAdvisoryCategory(LegalRequest $legalRequest)
    {
        abort_if(!$legalRequest->isAdvisory(), 404);
        $legalRequest->update(['advisory_category_locked'=>false]);
        return back()->with('success','Category unlocked for editing.');
    }

    public function updateAdvisoryConsultation(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        abort_if(!$legalRequest->isAdvisory(), 404);
        $data = $request->validate([
            'consultation_remark'=>'required|string',
            'consultation_attachment'=>'nullable|file|max:10240',
            'risk_level'=>'required|in:low,medium,serious,high',
        ]);
        $update = ['consultation_remark'=>$data['consultation_remark'],'risk_level'=>$data['risk_level'],'status'=>'advisory_consultation_updated'];
        $attachments=[];
        if ($request->hasFile('consultation_attachment')) {
            $f=$request->file('consultation_attachment');
            $update['consultation_attachment_path']=$f->store('legal2u/advisory-consultation','public');
            $update['consultation_attachment_original_name']=$f->getClientOriginalName();
            $attachments[]=$update['consultation_attachment_path'];
        }
        $legalRequest->update($update);
        $legalRequest->advisoryLogs()->create([
            'user_id'=>auth()->id(),
            'log_type'=>'consultation_update',
            'remark'=>$data['consultation_remark'],
            'risk_level'=>$data['risk_level'],
            'attachment_path'=>$update['consultation_attachment_path'] ?? null,
            'attachment_original_name'=>$update['consultation_attachment_original_name'] ?? null,
        ]);
        $notify->notifyUser($legalRequest->client, $legalRequest, 'Legal advisory consultation updated: '.$legalRequest->matter_id, '<p>The legal department has updated the consultation remark, attachment and risk level for your advisory matter.</p>', ['button_label'=>'View Advisory Update','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$legalRequest)]),'event_label'=>'Consultation Updated','attachments'=>$attachments]);
        return back()->with('success','Consultation remark updated, logged and synced to client.');
    }

    public function uploadAdvisoryFinal(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        abort_if(!$legalRequest->isAdvisory(), 404);
        $data = $request->validate(['advisory_final'=>'required|file|max:10240']);
        $f=$request->file('advisory_final');
        $legalRequest->update([
            'advisory_final_attachment_path'=>$f->store('legal2u/advisory-final','public'),
            'advisory_final_attachment_original_name'=>$f->getClientOriginalName(),
            'status'=>'advisory_completed',
            'closed_at'=>now('Asia/Kuala_Lumpur'),
        ]);
        $legalRequest->advisoryLogs()->create([
            'user_id'=>auth()->id(),
            'log_type'=>'final_advisory_upload',
            'remark'=>'Final advisory document uploaded.',
            'risk_level'=>$legalRequest->risk_level,
            'attachment_path'=>$legalRequest->advisory_final_attachment_path,
            'attachment_original_name'=>$legalRequest->advisory_final_attachment_original_name,
        ]);
        $notify->notifyUser($legalRequest->client, $legalRequest, 'Final advisory document submitted: '.$legalRequest->matter_id, '<p>The legal department has submitted the final advisory document. This advisory request is now completed.</p>', ['button_label'=>'Open Final Advisory','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$legalRequest)]),'event_label'=>'Final Advisory Submitted','attachments'=>[$legalRequest->advisory_final_attachment_path]]);
        return back()->with('success','Final advisory document uploaded. Job completed.');
    }

    public function autosaveClause(Request $request, LegalRequest $legalRequest)
    {
        $data = $request->validate(['content'=>'nullable|string']);
        $legalRequest->update([
            'current_admin_clause_remark'=>$data['content'] ?? null,
            'current_admin_clause_saved_at'=>now('Asia/Kuala_Lumpur'),
        ]);
        return response()->json(['ok'=>true, 'saved_at'=>now('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s')]);
    }

    private function snapshotCurrentAdminRemark(LegalRequest $legalRequest, string $type = 'admin_clause_remark'): void
    {
        $content = trim((string) $legalRequest->current_admin_clause_remark);
        if ($content === '') return;

        $latest = $legalRequest->clauseLogs()
            ->where('role','admin')
            ->where('type',$type)
            ->latest()
            ->first();

        if ($latest && trim($latest->content) === $content) return;

        $legalRequest->clauseLogs()->create([
            'user_id'=>auth()->id(),
            'role'=>'admin',
            'type'=>$type,
            'content'=>$content,
        ]);
    }

    public function storeClauseLog(Request $request, LegalRequest $legalRequest)
    {
        $data = $request->validate(['content'=>'required|string','attachment'=>'nullable|file|max:10240']);
        $path = null;
        $name = null;
        if ($request->hasFile('attachment')) {
            $f = $request->file('attachment');
            $path = $f->store('legal2u/clause-logs','public');
            $name = $f->getClientOriginalName();
        }
        $legalRequest->clauseLogs()->create([
            'user_id'=>auth()->id(),
            'role'=>'admin',
            'type'=>'admin_clause_remark',
            'content'=>$data['content'],
            'attachment_path'=>$path,
            'attachment_original_name'=>$name,
        ]);
        $legalRequest->update(['status'=>'admin_updated_clause_remark']);
        return back()->with('success','Clause remark saved with timestamp.');
    }

    public function requestClientInfo(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        $data = $request->validate(['message'=>'required|string','attachment'=>'nullable|file|max:10240']);
        $path = null;
        $name = null;
        if ($request->hasFile('attachment')) {
            $f = $request->file('attachment');
            $path = $f->store('legal2u/info-requests','public');
            $name = $f->getClientOriginalName();
        }
        $this->snapshotCurrentAdminRemark($legalRequest->fresh(), 'admin_clause_remark');
        $legalRequest->infoRequests()->create([
            'requested_by'=>auth()->id(),
            'message'=>$data['message'],
            'attachment_path'=>$path,
            'attachment_original_name'=>$name,
            'status'=>'pending',
        ]);
        $legalRequest->update(['status'=>'waiting_client_additional_info']);
        $notify->notifyClientInfoRequested($legalRequest->fresh(['client']), $data['message'], $path ? [$path] : []);
        return back()->with('success','Client info request sent.');
    }

    public function proceedClause(LegalRequest $legalRequest)
    {
        $this->snapshotCurrentAdminRemark($legalRequest, 'admin_clause_remark');
        $legalRequest->update(['clause_locked'=>true,'status'=>'clause_locked_pending_internal_decision','internal_status'=>'pending']);
        return back()->with('success','Clause table locked. Internal approve/reject enabled.');
    }

    public function internalApprove(LegalRequest $legalRequest)
    {
        $this->snapshotCurrentAdminRemark($legalRequest, 'admin_clause_remark');
        $legalRequest->update([
            'internal_status'=>'approved',
            'status'=>'internal_approved_ready_final_draft',
            'current_admin_clause_remark'=>null,
            'current_admin_clause_saved_at'=>null,
        ]);
        return back()->with('success','Internal review approved. Current remark saved as log. Upload final draft next.');
    }

    public function closeContractJob(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        abort_if(!$legalRequest->isContract(), 404);
        $data = $request->validate(['remark'=>'required|string']);
        $this->snapshotCurrentAdminRemark($legalRequest, 'admin_clause_remark');
        $legalRequest->update([
            'status'=>'closed_by_admin',
            'internal_status'=>'closed',
            'client_final_status'=>null,
            'job_closed_remark'=>$data['remark'],
            'closed_at'=>now('Asia/Kuala_Lumpur'),
            'sla_running_started_at'=>null,
        ]);
        $legalRequest->clauseLogs()->create(['user_id'=>auth()->id(),'role'=>'admin','type'=>'job_closed_remark','content'=>$data['remark']]);
        $notify->notifyUser(
            $legalRequest->client,
            $legalRequest,
            'Contract Agreement completed: '.$legalRequest->matter_id,
            '<p>Your Contract Agreement request has been completed.</p><p><strong>Remark:</strong><br>'.nl2br(e($data['remark'])).'</p>',
            ['button_label'=>'Open Request','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$legalRequest)]),'event_label'=>'Contract Agreement Completed']
        );
        return back()->with('success','Job closed. Client notification has been sent.');
    }

    public function internalReject(Request $request, LegalRequest $legalRequest)
    {
        $data = $request->validate(['remark'=>'required|string']);
        $this->snapshotCurrentAdminRemark($legalRequest, 'admin_clause_remark');
        $legalRequest->update([
            'internal_status'=>'rejected',
            'internal_reject_remark'=>$data['remark'],
            'clause_locked'=>false,
            'status'=>'internal_rejected_revise_clause',
            'current_admin_clause_remark'=>null,
            'current_admin_clause_saved_at'=>null,
        ]);
        $legalRequest->clauseLogs()->create(['user_id'=>auth()->id(),'role'=>'admin','type'=>'internal_reject_remark','content'=>$data['remark']]);
        return back()->with('success','Internal rejection saved. Clause area reopened.');
    }

    public function uploadFinalDraft(Request $request, LegalRequest $legalRequest, MatterService $matterService, NotifyService $notify)
    {
        $data = $request->validate(['final_draft'=>'required|file|max:10240','remark'=>'nullable|string']);
        $this->snapshotCurrentAdminRemark($legalRequest, 'admin_clause_remark');
        $f = $request->file('final_draft');
        $version = $legalRequest->finalDrafts()->count() + 1;
        $startedAt = $legalRequest->sla_running_started_at;
        $daysUsed = $matterService->stopSla($legalRequest->fresh());

        $draft = $legalRequest->finalDrafts()->create([
            'uploaded_by'=>auth()->id(),
            'original_name'=>$f->getClientOriginalName(),
            'path'=>$f->store('legal2u/final-drafts','public'),
            'remark'=>$data['remark'] ?? null,
            'version'=>$version,
            'sla_cycle'=>(int)$legalRequest->sla_cycle,
            'sla_started_at'=>$startedAt,
            'sla_stopped_at'=>now('Asia/Kuala_Lumpur'),
            'sla_business_days_used'=>$daysUsed,
            'client_status'=>'pending',
        ]);

        $legalRequest->update([
            'status'=>'final_draft_uploaded_waiting_client',
            'client_final_status'=>'pending',
            'current_admin_clause_remark'=>null,
            'current_admin_clause_saved_at'=>null,
        ]);

        $notify->notifyFinalDraftToClient($legalRequest->fresh(['client']), $draft);
        return back()->with('success','Final draft uploaded. SLA stopped at '.$daysUsed.' business day(s) for this cycle.');
    }

    public function uploadFaircopy(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        $data = $request->validate(['faircopy'=>'required|file|max:10240']);
        $f = $request->file('faircopy');
        $faircopy = $legalRequest->faircopies()->create([
            'uploaded_by'=>auth()->id(),
            'original_name'=>$f->getClientOriginalName(),
            'path'=>$f->store('legal2u/faircopy','public'),
        ]);
        $legalRequest->update(['status'=>'faircopy_uploaded_waiting_duly_stamped']);
        $notify->notifyFaircopyToClient($legalRequest->fresh(['client']), $faircopy);
        return back()->with('success','Faircopy uploaded to client.');
    }

    public function completeContract(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        $data = $request->validate([
            'reference_id'=>'nullable|string|max:255',
            'department_company_type'=>'nullable|in:department,company',
            'department_company'=>'nullable|string|max:255',
            'contract_parties'=>'required|string',
            'date_of_agreement'=>'required|date',
            'expiry_date'=>'required|date|after_or_equal:date_of_agreement',
            'agreement_name'=>'required|string|max:255',
            'contract_value'=>'nullable|numeric|min:0',
            'other_terms'=>'nullable|string',
            'additional_remark'=>'nullable|string',
            'custom_field_label'=>'nullable|array',
            'custom_field_label.*'=>'nullable|string|max:120',
            'custom_field_type'=>'nullable|array',
            'custom_field_type.*'=>'nullable|in:text,number,date',
            'custom_field_value'=>'nullable|array',
            'custom_field_value.*'=>'nullable|string|max:1000',
            'complete_job'=>'nullable|boolean',
            'attachment'=>'nullable|file|max:10240',
        ]);

        $startDate = \Carbon\Carbon::parse($data['date_of_agreement'], 'Asia/Kuala_Lumpur')->startOfDay();
        $endDate = \Carbon\Carbon::parse($data['expiry_date'], 'Asia/Kuala_Lumpur')->startOfDay();
        $diff = $startDate->diff($endDate);
        $parts = [];
        if ($diff->y) $parts[] = $diff->y.' year'.($diff->y > 1 ? 's' : '');
        if ($diff->m) $parts[] = $diff->m.' month'.($diff->m > 1 ? 's' : '');
        if ($diff->d) $parts[] = $diff->d.' day'.($diff->d > 1 ? 's' : '');
        $agreementDuration = $parts ? implode(' ', $parts) : '0 days';

        $path = $legalRequest->relevant_attachment_path;
        $name = $legalRequest->relevant_attachment_original_name;
        if ($request->hasFile('attachment')) {
            $f = $request->file('attachment');
            $path = $f->store('legal2u/relevant-info','public');
            $name = $f->getClientOriginalName();
        }

        $legalRequest->update([
            'reference_id'=>$data['reference_id'] ?? null,
            'company_name'=>$data['department_company'] ?? $legalRequest->company_name,
            'department_company_type'=>$data['department_company_type'] ?? $legalRequest->department_company_type,
            'department_company'=>$data['department_company'] ?? $legalRequest->department_company,
            'contract_parties'=>$data['contract_parties'],
            'date_of_agreement'=>$data['date_of_agreement'],
            'expiry_date'=>$data['expiry_date'],
            'agreement_name'=>$data['agreement_name'],
            'agreement_duration'=>$agreementDuration,
            'contract_value'=>$data['contract_value'] ?? null,
            'other_terms'=>$data['other_terms'] ?? null,
            'additional_remark'=>$data['additional_remark'] ?? null,
            'relevant_custom_fields'=>$this->normalizeCustomFields($request),
            'relevant_attachment_path'=>$path,
            'relevant_attachment_original_name'=>$name,
            'status'=>$request->boolean('complete_job') ? 'completed' : $legalRequest->status,
            'closed_at'=>$request->boolean('complete_job') ? now('Asia/Kuala_Lumpur') : $legalRequest->closed_at,
        ]);

        if ($request->boolean('complete_job')) {
            Obligation::updateOrCreate(
                ['legal_request_id'=>$legalRequest->id],
                [
                    'contract_ref'=>'CON-'.$legalRequest->created_at->format('Y').'-'.str_pad($legalRequest->id,5,'0',STR_PAD_LEFT),
                    'company_name'=>$data['department_company'] ?? $data['agreement_name'],
                    'expiry_date'=>$data['expiry_date'],
                    'status'=>'active',
                    'last_reminded_days'=>null,
                ]
            );
            $notify->notifyUser(
                $legalRequest->client,
                $legalRequest,
                'Contract completed: '.$legalRequest->matter_id,
                'Your contract agreement request has been completed.'
            );
            $notify->notifyAdmins($legalRequest, 'Contract completed: '.$legalRequest->matter_id, 'Relevant information was submitted. This matter is completed and obligation tracking is active for admin.');
            return back()->with('success','Contract completed. Obligation tracker remains active for admin.');
        }
        return back()->with('success','Relevant information saved. Job is not completed yet.');
    }

    private function normalizeCustomFields(Request $request): array
    {
        $labels = $request->input('custom_field_label', []);
        $types = $request->input('custom_field_type', []);
        $values = $request->input('custom_field_value', []);
        $rows = [];
        foreach ($labels as $i => $label) {
            $label = trim((string)$label);
            if ($label === '') continue;
            $type = in_array(($types[$i] ?? 'text'), ['text','number','date'], true) ? $types[$i] : 'text';
            $rows[] = ['label'=>$label, 'type'=>$type, 'value'=>$values[$i] ?? null];
        }
        return $rows;
    }

    public function disputeReport(Request $request)
    {
        $hasDisputeArchiveColumns = Schema::hasColumn('legal_requests', 'dispute_report_year')
            && Schema::hasColumn('legal_requests', 'dispute_report_month');

        $reportYearExpression = $hasDisputeArchiveColumns ? "COALESCE(dispute_report_year, YEAR(COALESCE(dispute_date_received, created_at)))" : "YEAR(COALESCE(dispute_date_received, created_at))";
        $reportMonthExpression = $hasDisputeArchiveColumns ? "COALESCE(dispute_report_month, MONTH(COALESCE(dispute_date_received, created_at)))" : "MONTH(COALESCE(dispute_date_received, created_at))";

        $yearRows = LegalRequest::where('type', 'dispute')
            ->where('matter_id', 'not like', 'test%')
            ->selectRaw($reportYearExpression.' as report_year, COUNT(*) as total')
            ->groupBy('report_year')
            ->orderByDesc('report_year')
            ->get();

        $availableYears = $yearRows->pluck('report_year')->filter()->values()->all();
        $selectedYear = (string) $request->input('year', $availableYears[0] ?? now('Asia/Kuala_Lumpur')->year);
        if ($selectedYear !== 'all' && !preg_match('/^\d{4}$/', $selectedYear)) {
            $selectedYear = (string) ($availableYears[0] ?? now('Asia/Kuala_Lumpur')->year);
        }

        $query = LegalRequest::with(['parentDispute'])
            ->where('type','dispute')
            ->where('matter_id', 'not like', 'test%')
            ->orderByRaw($reportYearExpression.' asc')
            ->orderByRaw($reportMonthExpression.' asc')
            ->orderByRaw('COALESCE(dispute_parent_id, id) asc')
            ->orderByRaw('CASE WHEN dispute_parent_id IS NULL THEN 0 ELSE 1 END asc')
            ->orderBy('dispute_related_sequence')
            ->orderBy('id');

        if ($selectedYear !== 'all') {
            $query->whereRaw($reportYearExpression.' = ?', [(int) $selectedYear]);
        }

        $matters = $query->get();
        $monthKeys = [];
        $monthLabels = [];
        if ($selectedYear === 'all') {
            $monthKeys = $matters->map(function ($m) use ($hasDisputeArchiveColumns) {
                if ($hasDisputeArchiveColumns && $m->dispute_report_year && $m->dispute_report_month) {
                    return sprintf('%04d-%02d', (int) $m->dispute_report_year, (int) $m->dispute_report_month);
                }
                $date = $m->dispute_date_received ?: $m->created_at->timezone('Asia/Kuala_Lumpur');
                return $date->format('Y-m');
            })->unique()->sort()->values()->all();
            $monthLabels = collect($monthKeys)->mapWithKeys(fn($key) => [$key => date('F Y', strtotime($key.'-01'))])->all();
        } else {
            for ($month = 1; $month <= 12; $month++) {
                $key = sprintf('%04d-%02d', (int) $selectedYear, $month);
                $monthKeys[] = $key;
                $monthLabels[$key] = date('F Y', strtotime($key.'-01'));
            }
        }

        $monthly = [];
        foreach ($monthKeys as $key) {
            $monthly[$key] = [
                'label'=>$monthLabels[$key],
                'total'=>0,
                'court'=>0,
                'company'=>0,
                'civil'=>0,
                'criminal'=>0,
                'parties'=>[],
            ];
        }

        foreach ($matters as $m) {
            if ($hasDisputeArchiveColumns && $m->dispute_report_year && $m->dispute_report_month) {
                $key = sprintf('%04d-%02d', (int) $m->dispute_report_year, (int) $m->dispute_report_month);
            } else {
                $date = $m->dispute_date_received ?: $m->created_at->timezone('Asia/Kuala_Lumpur');
                $key = $date->format('Y-m');
            }

            if (!isset($monthly[$key])) {
                $monthly[$key] = ['label'=>date('F Y', strtotime($key.'-01')), 'total'=>0, 'court'=>0, 'company'=>0, 'civil'=>0, 'criminal'=>0, 'parties'=>[]];
            }
            $monthly[$key]['total']++;
            if ($m->dispute_is_court_case) {
                $monthly[$key]['court']++;
                if ($m->dispute_case_type === 'civil') $monthly[$key]['civil']++;
                if ($m->dispute_case_type === 'criminal') $monthly[$key]['criminal']++;
            } else {
                $monthly[$key]['company']++;
            }
            $partyLabel = $m->dispute_parties ?: '-';
            if ($m->dispute_carried_forward_from_year) {
                $partyLabel .= ' (Carry Forward '.$m->dispute_carried_forward_from_year.')';
            }
            $monthly[$key]['parties'][] = ['parties'=>$partyLabel, 'jurisdiction'=>$m->disputeJurisdictionLabel(), 'case_type'=>$m->disputeCaseTypeLabel(), 'matter_id'=>$m->matter_id, 'child'=>$m->isRelatedDispute()];
        }

        $totalDisputes = $matters->count();
        $courtTotal = $matters->where('dispute_is_court_case', true)->count();
        $companyTotal = $totalDisputes - $courtTotal;
        $activeTotal = $matters->whereNull('closed_at')->count();
        $completedTotal = $totalDisputes - $activeTotal;

        return view('admin.matters.dispute-report', compact('availableYears','selectedYear','yearRows','monthly','totalDisputes','courtTotal','companyTotal','activeTotal','completedTotal'));
    }

    public function contractLibrary()
    {
        $matters = LegalRequest::with(['client','faircopies','dulyStamps'])
            ->where('type','contract_agreement')
            ->where(function($q){
                $q->whereNotNull('agreement_name')->orWhereHas('faircopies')->orWhereHas('dulyStamps');
            })
            ->latest()
            ->paginate(20);
        return view('admin.matters.contract-library', compact('matters'));
    }

    public function contractReport(Request $request, MatterService $matterService)
    {
        $reportYearExpression = "COALESCE(contract_report_year, YEAR(created_at))";
        $reportMonthExpression = "COALESCE(contract_report_month, MONTH(created_at))";

        $yearRows = LegalRequest::where('type', 'contract_agreement')
            ->where('matter_id', 'not like', 'test%')
            ->selectRaw($reportYearExpression.' as report_year, COUNT(*) as total')
            ->groupBy('report_year')
            ->orderByDesc('report_year')
            ->get();

        $availableYears = $yearRows->pluck('report_year')->filter()->values()->all();
        $selectedYear = (string) $request->input('year', $availableYears[0] ?? now('Asia/Kuala_Lumpur')->year);
        if ($selectedYear !== 'all' && !preg_match('/^\d{4}$/', $selectedYear)) {
            $selectedYear = (string) ($availableYears[0] ?? now('Asia/Kuala_Lumpur')->year);
        }

        $query = LegalRequest::with('client')
            ->where('type', 'contract_agreement')
            ->where('matter_id', 'not like', 'test%')
            ->orderByRaw($reportYearExpression.' asc')
            ->orderByRaw($reportMonthExpression.' asc')
            ->orderBy('created_at');

        if ($selectedYear !== 'all') {
            $query->whereRaw($reportYearExpression.' = ?', [(int) $selectedYear]);
        }

        $matters = $query->get();

        $bucketLabels = [
            'one_day' => 'One (1) Working Day',
            'seven_days_below' => 'Seven (7) Working Days Below',
            'fourteen_days_below' => 'Fourteen (14) Working Days Below',
        ];

        $monthKeys = [];
        $monthLabels = [];
        if ($selectedYear === 'all') {
            $monthKeys = $matters->map(function ($matter) {
                $year = $matter->contract_report_year ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->year;
                $month = $matter->contract_report_month ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->month;
                return sprintf('%04d-%02d', (int) $year, (int) $month);
            })->unique()->sort()->values()->all();
            $monthLabels = collect($monthKeys)->mapWithKeys(fn ($key) => [$key => date('F Y', strtotime($key.'-01'))])->all();
        } else {
            for ($month = 1; $month <= 12; $month++) {
                $key = sprintf('%04d-%02d', (int) $selectedYear, $month);
                $monthKeys[] = $key;
                $monthLabels[$key] = date('F Y', strtotime($key.'-01'));
            }
        }

        $turnaroundBuckets = [];
        $departmentBuckets = [];
        $monthTotals = [];

        foreach ($monthKeys as $key) {
            $turnaroundBuckets[$key] = array_fill_keys(array_keys($bucketLabels), 0);
            $departmentBuckets[$key] = [];
            $monthTotals[$key] = 0;
        }

        foreach ($matters as $matter) {
            $reportYear = $matter->contract_report_year ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->year;
            $reportMonth = $matter->contract_report_month ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->month;
            $monthKey = sprintf('%04d-%02d', (int) $reportYear, (int) $reportMonth);
            if (!isset($turnaroundBuckets[$monthKey])) {
                $turnaroundBuckets[$monthKey] = array_fill_keys(array_keys($bucketLabels), 0);
                $departmentBuckets[$monthKey] = [];
                $monthTotals[$monthKey] = 0;
                $monthLabels[$monthKey] = date('F Y', strtotime($monthKey.'-01'));
                $monthKeys[] = $monthKey;
            }

            $days = $matter->sla_total_business_days;
            if ($days === null) {
                $days = $matterService->currentSlaBusinessDays($matter);
            }
            $days = (int) $days;

            if ($days <= 1) {
                $bucket = 'one_day';
            } elseif ($days <= 7) {
                $bucket = 'seven_days_below';
            } else {
                $bucket = 'fourteen_days_below';
            }

            $turnaroundBuckets[$monthKey][$bucket]++;
            $dept = trim((string) ($matter->department_company ?: $matter->client?->department ?: 'Not Set'));
            $dept = $dept !== '' ? $dept : 'Not Set';
            if ($matter->contract_carried_forward_from_year) {
                $dept .= ' (Carry Forward '.$matter->contract_carried_forward_from_year.')';
            }
            $departmentBuckets[$monthKey][$dept] = ($departmentBuckets[$monthKey][$dept] ?? 0) + 1;
            $monthTotals[$monthKey]++;
        }

        sort($monthKeys);
        $departmentNames = collect($departmentBuckets)->flatMap(fn ($rows) => array_keys($rows))->unique()->sort()->values()->all();
        $grandTotal = array_sum($monthTotals);
        $archiveYears = $yearRows->map(fn ($row) => ['year' => (string) $row->report_year, 'total' => (int) $row->total])->values()->all();

        return view('admin.matters.contract-report', compact(
            'selectedYear',
            'availableYears',
            'archiveYears',
            'bucketLabels',
            'monthKeys',
            'monthLabels',
            'turnaroundBuckets',
            'departmentBuckets',
            'departmentNames',
            'monthTotals',
            'grandTotal'
        ));
    }


    public function advisoryDocuments(Request $request)
    {
        $q = LegalRequest::with('client')
            ->where('type', 'advisory')
            ->latest();

        if ($request->filled('matter_id')) {
            $q->where('matter_id', 'like', '%'.$request->matter_id.'%');
        }

        if ($request->filled('client')) {
            $q->whereHas('client', function ($client) use ($request) {
                $client->where('name', 'like', '%'.$request->client.'%')
                    ->orWhere('email', 'like', '%'.$request->client.'%');
            });
        }

        if ($request->filled('document_status')) {
            if ($request->document_status === 'available') {
                $q->whereNotNull('advisory_final_attachment_path');
            } elseif ($request->document_status === 'pending') {
                $q->whereNull('advisory_final_attachment_path');
            }
        }

        $matters = $q->paginate(15)->withQueryString();
        return view('admin.matters.advisory-documents', compact('matters'));
    }

    public function advisoryReport(Request $request)
    {
        $hasAdvisoryArchiveColumns = Schema::hasColumn('legal_requests', 'advisory_report_year')
            && Schema::hasColumn('legal_requests', 'advisory_report_month');

        $reportYearExpression = $hasAdvisoryArchiveColumns ? "COALESCE(advisory_report_year, YEAR(created_at))" : "YEAR(created_at)";
        $reportMonthExpression = $hasAdvisoryArchiveColumns ? "COALESCE(advisory_report_month, MONTH(created_at))" : "MONTH(created_at)";

        $yearRows = LegalRequest::where('type', 'advisory')
            ->where('matter_id', 'not like', 'test%')
            ->selectRaw($reportYearExpression.' as report_year, COUNT(*) as total')
            ->groupBy('report_year')
            ->orderByDesc('report_year')
            ->get();

        $availableYears = $yearRows->pluck('report_year')->filter()->values()->all();
        $selectedYear = (string) $request->input('year', $availableYears[0] ?? now('Asia/Kuala_Lumpur')->year);
        if ($selectedYear !== 'all' && !preg_match('/^\d{4}$/', $selectedYear)) {
            $selectedYear = (string) ($availableYears[0] ?? now('Asia/Kuala_Lumpur')->year);
        }

        $query = LegalRequest::with('client')
            ->where('type', 'advisory')
            ->where('matter_id', 'not like', 'test%')
            ->orderByRaw($reportYearExpression.' asc')
            ->orderByRaw($reportMonthExpression.' asc')
            ->orderBy('created_at');

        if ($selectedYear !== 'all') {
            $query->whereRaw($reportYearExpression.' = ?', [(int) $selectedYear]);
        }

        $matters = $query->get();

        $categoryLabels = [
            'contract_agreement' => 'Contract / Agreement',
            'compliance_regulatory' => 'Compliance / Regulatory',
            'disputes' => 'Disputes',
            'ip' => 'Intellectual Properties',
            'others' => 'Others',
            'not_set' => 'Not Categorized',
        ];

        $riskLabels = [
            'low' => 'Low',
            'medium' => 'Medium',
            'serious' => 'Serious',
            'high' => 'High',
            'not_set' => 'Not Set',
        ];

        $monthKeys = [];
        $monthLabels = [];
        if ($selectedYear === 'all') {
            $monthKeys = $matters->map(function ($matter) {
                    $year = $matter->advisory_report_year ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->year;
                    $month = $matter->advisory_report_month ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->month;
                    return sprintf('%04d-%02d', (int) $year, (int) $month);
                })
                ->unique()->sort()->values()->all();
            $monthLabels = collect($monthKeys)->mapWithKeys(fn ($key) => [$key => date('F Y', strtotime($key.'-01'))])->all();
        } else {
            for ($month = 1; $month <= 12; $month++) {
                $key = sprintf('%04d-%02d', (int) $selectedYear, $month);
                $monthKeys[] = $key;
                $monthLabels[$key] = date('F Y', strtotime($key.'-01'));
            }
        }

        $monthTotals = [];
        $categoryBuckets = [];
        $departmentTotals = [];
        $riskTotals = array_fill_keys(array_keys($riskLabels), 0);
        $statusTotals = [];
        $sourceTotals = ['client_request' => 0, 'admin_created' => 0];
        $adminRespondedCount = 0;
        $completedCount = 0;

        foreach ($monthKeys as $key) {
            $monthTotals[$key] = 0;
            $categoryBuckets[$key] = array_fill_keys(array_keys($categoryLabels), 0);
        }

        foreach ($matters as $matter) {
            $reportYear = $matter->advisory_report_year ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->year;
            $reportMonth = $matter->advisory_report_month ?: $matter->created_at->timezone('Asia/Kuala_Lumpur')->month;
            $monthKey = sprintf('%04d-%02d', (int) $reportYear, (int) $reportMonth);
            if (!isset($monthTotals[$monthKey])) {
                $monthTotals[$monthKey] = 0;
                $categoryBuckets[$monthKey] = array_fill_keys(array_keys($categoryLabels), 0);
                $monthLabels[$monthKey] = date('F Y', strtotime($monthKey.'-01'));
                $monthKeys[] = $monthKey;
            }

            $monthTotals[$monthKey]++;

            $category = $matter->advisory_category ?: 'not_set';
            if (!array_key_exists($category, $categoryLabels)) {
                $category = 'not_set';
            }
            $categoryBuckets[$monthKey][$category]++;

            $dept = trim((string) ($matter->client?->department ?: $matter->department_company ?: 'Not Set'));
            $dept = $dept !== '' ? $dept : 'Not Set';
            if ($matter->advisory_carried_forward_from_year) {
                $dept .= ' (Carry Forward '.$matter->advisory_carried_forward_from_year.')';
            }
            $departmentTotals[$dept] = ($departmentTotals[$dept] ?? 0) + 1;

            $risk = $matter->risk_level ?: 'not_set';
            if (!array_key_exists($risk, $riskLabels)) {
                $risk = 'not_set';
            }
            $riskTotals[$risk]++;

            $statusLabel = $matter->statusLabel();
            $statusTotals[$statusLabel] = ($statusTotals[$statusLabel] ?? 0) + 1;

            if ($matter->coo_status === 'approved' && $matter->status !== 'under_review') {
                $sourceTotals['admin_created']++;
            } else {
                $sourceTotals['client_request']++;
            }

            if ($matter->consultation_remark || $matter->consultation_attachment_path || $matter->risk_level || $matter->advisory_final_attachment_path) {
                $adminRespondedCount++;
            }

            if ($matter->isClosed()) {
                $completedCount++;
            }
        }

        sort($monthKeys);
        arsort($departmentTotals);
        arsort($statusTotals);

        $grandTotal = array_sum($monthTotals);
        $peakMonthKey = collect($monthTotals)->sortDesc()->keys()->first();
        $peakMonthLabel = $peakMonthKey ? ($monthLabels[$peakMonthKey] ?? $peakMonthKey) : '-';
        $topCategoryKey = collect($categoryBuckets)->flatMap(function ($rows) {
            return $rows;
        });
        $categoryTotals = array_fill_keys(array_keys($categoryLabels), 0);
        foreach ($categoryBuckets as $rows) {
            foreach ($rows as $key => $count) {
                $categoryTotals[$key] = ($categoryTotals[$key] ?? 0) + $count;
            }
        }
        arsort($categoryTotals);
        $dominantCategoryKey = array_key_first($categoryTotals) ?: 'not_set';
        $dominantCategoryLabel = $categoryLabels[$dominantCategoryKey] ?? 'Not Categorized';
        $dominantCategoryTotal = $categoryTotals[$dominantCategoryKey] ?? 0;
        $topDepartmentName = array_key_first($departmentTotals) ?: 'Not Set';
        $topDepartmentTotal = $departmentTotals[$topDepartmentName] ?? 0;
        $responseRate = $grandTotal > 0 ? round(($adminRespondedCount / $grandTotal) * 100) : 0;
        $completionRate = $grandTotal > 0 ? round(($completedCount / $grandTotal) * 100) : 0;

        $insights = [];
        if ($grandTotal > 0) {
            $insights[] = [
                'title' => $dominantCategoryLabel.' is the dominant advisory category',
                'body' => $dominantCategoryTotal.' of '.$grandTotal.' advisory requests are under this category.',
            ];
            $insights[] = [
                'title' => $peakMonthLabel.' shows peak advisory activity',
                'body' => ($monthTotals[$peakMonthKey] ?? 0).' request(s) recorded in this month.',
            ];
            $insights[] = [
                'title' => $topDepartmentName.' contributed the highest requests',
                'body' => $topDepartmentTotal.' request(s) came from this department/company.',
            ];
            $insights[] = [
                'title' => 'Admin response coverage is '.$responseRate.'%',
                'body' => $adminRespondedCount.' of '.$grandTotal.' request(s) have consultation/risk/final advisory action.',
            ];
            $insights[] = [
                'title' => 'Completion rate is '.$completionRate.'%',
                'body' => $completedCount.' of '.$grandTotal.' advisory request(s) are closed/completed.',
            ];
        } else {
            $insights[] = [
                'title' => 'No advisory request data yet',
                'body' => 'Report will generate analytics after advisory requests exist for the selected year.',
            ];
        }

        $archiveYears = $yearRows->map(fn ($row) => ['year' => (string) $row->report_year, 'total' => (int) $row->total])->values()->all();

        return view('admin.matters.advisory-report', compact(
            'selectedYear',
            'availableYears',
            'archiveYears',
            'categoryLabels',
            'riskLabels',
            'monthKeys',
            'monthLabels',
            'monthTotals',
            'categoryBuckets',
            'categoryTotals',
            'departmentTotals',
            'riskTotals',
            'statusTotals',
            'sourceTotals',
            'grandTotal',
            'adminRespondedCount',
            'completedCount',
            'responseRate',
            'completionRate',
            'insights'
        ));
    }

    public function print(LegalRequest $legalRequest, MatterService $matterService)
    {
        $legalRequest->load(['client','attachments','clauseLogs.user','infoRequests','finalDrafts','faircopies','dulyStamps','obligation','disputeLogs.user','relatedDisputes','parentDispute','advisoryLogs.user']);
        $currentSlaDays = $matterService->currentSlaBusinessDays($legalRequest);
        return view('admin.matters.print', ['matter'=>$legalRequest, 'currentSlaDays'=>$currentSlaDays]);
    }

    public function sla(LegalRequest $legalRequest, MatterService $matterService)
    {
        return response()->json($matterService->slaSnapshot($legalRequest));
    }

    public function obligations()
    {
        $obligations = Obligation::with('legalRequest.client')->orderBy('expiry_date')->paginate(20);
        return view('admin.obligations.index', compact('obligations'));
    }

    public function emailLogs()
    {
        $logs = EmailLog::latest()->paginate(30);
        return view('admin.email_logs.index', compact('logs'));
    }
}
