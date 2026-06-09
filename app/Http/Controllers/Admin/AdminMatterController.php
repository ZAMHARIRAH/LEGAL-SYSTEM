<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\DisputeLog;
use App\Models\LegalRequest;
use App\Models\Obligation;
use App\Models\User;
use App\Services\MatterService;
use App\Services\NotifyService;
use Illuminate\Http\Request;

class AdminMatterController extends Controller
{
    public function index(Request $request)
    {
        $q = LegalRequest::with('client')->latest();
        if ($request->filled('type')) $q->where('type', $request->type);
        if ($request->filled('status')) $q->where('status', $request->status);
        $matters = $q->paginate(15)->withQueryString();
        return view('admin.matters.index', compact('matters'));
    }

    public function show(LegalRequest $legalRequest, MatterService $matterService)
    {
        $legalRequest->load(['client','attachments','clauseLogs.user','infoRequests','finalDrafts','faircopies','dulyStamps','obligation','disputeLogs.user']);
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
            'client_id'=>'required|exists:users,id',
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

        $matter = LegalRequest::create([
            'matter_id'=>$matterService->generateMatterId('advisory'),
            'client_id'=>$data['client_id'],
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
        ]);

        if ($request->hasFile('attachment')) {
            $f=$request->file('attachment');
            $matter->attachments()->create(['uploaded_by'=>'admin','label'=>'Manual advisory request attachment','original_name'=>$f->getClientOriginalName(),'path'=>$f->store('legal2u/request-attachments','public'),'mime'=>$f->getMimeType(),'size'=>$f->getSize()]);
        }
        if ($request->hasFile('consultation_attachment')) {
            $f=$request->file('consultation_attachment');
            $matter->update(['consultation_attachment_path'=>$f->store('legal2u/advisory-consultation','public'),'consultation_attachment_original_name'=>$f->getClientOriginalName()]);
        }
        if ($request->hasFile('advisory_final')) {
            $f=$request->file('advisory_final');
            $matter->update(['advisory_final_attachment_path'=>$f->store('legal2u/advisory-final','public'),'advisory_final_attachment_original_name'=>$f->getClientOriginalName()]);
            $notify->notifyUser($matter->client, $matter, 'Legal advisory final document submitted: '.$matter->matter_id, '<p>The legal department has submitted the final advisory document. This advisory request is now completed.</p>', ['button_label'=>'View Advisory','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$matter)]),'event_label'=>'Advisory Completed','attachments'=>[$matter->advisory_final_attachment_path]]);
        } else {
            $notify->notifyUser($matter->client, $matter, 'Legal advisory request created: '.$matter->matter_id, '<p>The legal department has created a Legal Advisory matter for your reference. Further updates will appear in Legal2U.</p>', ['button_label'=>'View Advisory','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$matter)]),'event_label'=>'Manual Advisory Created']);
        }

        return redirect()->route('admin.matters.show',$matter)->with('success','Manual advisory matter created.');
    }


    public function createDispute()
    {
        return view('admin.matters.create-dispute');
    }

    public function storeDispute(Request $request, MatterService $matterService)
    {
        $data = $request->validate([
            'dispute_parties'=>'required|string',
            'dispute_date_received'=>'required|date',
            'dispute_summary'=>'required|string',
            'dispute_remark'=>'nullable|string',
            'attachment'=>'nullable|file|max:10240',
            'dispute_case_kind'=>'required|in:court,no_court',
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
            'matter_id' => $matterService->generateMatterId('dispute'),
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
            'dispute_court_case_number' => $isCourt ? ($data['dispute_court_case_number'] ?? null) : null,
            'dispute_judge_name' => $isCourt ? ($data['dispute_judge_name'] ?? null) : null,
            'dispute_court_status' => $isCourt ? ($data['dispute_court_status'] ?? null) : null,
            'dispute_court_type' => $isCourt ? ($data['dispute_court_type'] ?? null) : null,
            'dispute_court_type_custom' => $isCourt ? ($data['dispute_court_type_custom'] ?? null) : null,
            'dispute_limitation_mode' => !$isCourt ? ($data['dispute_limitation_mode'] ?? 'no_date') : null,
            'dispute_limitation_start_date' => !$isCourt ? $startDate->toDateString() : null,
            'dispute_limitation_due_date' => !$isCourt ? $dueDate->toDateString() : null,
        ]);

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

        return redirect()->route('admin.matters.show',$matter)->with('success','Dispute case created.');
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
        $notify->notifyUser($legalRequest->client, $legalRequest, 'Legal advisory consultation updated: '.$legalRequest->matter_id, '<p>The legal department has updated the consultation remark, attachment and risk level for your advisory matter.</p>', ['button_label'=>'View Advisory Update','button_url'=>route('client.login',['redirect'=>route('client.requests.show',$legalRequest)]),'event_label'=>'Consultation Updated','attachments'=>$attachments]);
        return back()->with('success','Consultation remark updated and synced to client.');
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
            'contract_parties'=>'required|string',
            'date_of_agreement'=>'required|date',
            'expiry_date'=>'required|date|after_or_equal:date_of_agreement',
            'agreement_name'=>'required|string|max:255',
            'contract_value'=>'nullable|numeric|min:0',
            'other_terms'=>'nullable|string',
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
            'company_name'=>$data['agreement_name'],
            'contract_parties'=>$data['contract_parties'],
            'date_of_agreement'=>$data['date_of_agreement'],
            'expiry_date'=>$data['expiry_date'],
            'agreement_name'=>$data['agreement_name'],
            'agreement_duration'=>$agreementDuration,
            'contract_value'=>$data['contract_value'] ?? null,
            'other_terms'=>$data['other_terms'] ?? null,
            'relevant_attachment_path'=>$path,
            'relevant_attachment_original_name'=>$name,
            'status'=>'completed',
            'closed_at'=>now('Asia/Kuala_Lumpur'),
        ]);

        Obligation::updateOrCreate(
            ['legal_request_id'=>$legalRequest->id],
            [
                'contract_ref'=>'CON-'.$legalRequest->created_at->format('Y').'-'.str_pad($legalRequest->id,5,'0',STR_PAD_LEFT),
                'company_name'=>$data['agreement_name'],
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

    public function print(LegalRequest $legalRequest, MatterService $matterService)
    {
        $legalRequest->load(['client','attachments','clauseLogs.user','infoRequests','finalDrafts','faircopies','dulyStamps','obligation','disputeLogs.user']);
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
