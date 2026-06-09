<?php
namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\InfoRequest;
use App\Models\LegalRequest;
use App\Services\MatterService;
use App\Services\NotifyService;
use Illuminate\Http\Request;

class ClientRequestController extends Controller
{
    public function index()
    {
        $requests = LegalRequest::where('client_id', auth()->id())
            ->with('obligation')
            ->latest()
            ->paginate(15);

        return view('client.requests.index', compact('requests'));
    }

    public function create(){ return view('client.requests.create'); }

    public function store(Request $request, MatterService $matterService, NotifyService $notify)
    {
        $data = $request->validate([
            'type'=>'required|in:contract_agreement,advisory',
            'description'=>'required|string',
            'clause_remark'=>'nullable|string',
            'deadline_urgency'=>'required|string|max:80',
            'attachment'=>'nullable|file|max:10240'
        ]);

        $status = $data['type'] === 'contract_agreement' ? 'contract_pending_management_approval' : 'under_review';

        $matter = LegalRequest::create([
            'matter_id'=>$matterService->generateMatterId($data['type']),
            'client_id'=>auth()->id(),
            'type'=>$data['type'],
            'description'=>$data['description'],
            'clause_remark'=>$data['type'] === 'contract_agreement' ? ($data['clause_remark'] ?? null) : null,
            'deadline_urgency'=>$data['deadline_urgency'],
            'status'=>$status,
            'coo_status'=>'pending',
            'sla_target_business_days'=>14,
            'sla_cycle'=>1,
        ]);

        if ($matter->isContract()) {
            $matterService->startSla($matter);
        }

        if ($request->hasFile('attachment')) {
            $this->saveAttachment($matter, $request->file('attachment'), 'client', 'Initial attachment');
        }

        $notify->notifyNewRequestToAdmins($matter->fresh(['client']));
        return redirect()->route('client.requests.show', $matter)->with('success', 'Request submitted. Matter ID: '.$matter->matter_id);
    }

    public function show(LegalRequest $legalRequest)
    {
        abort_if($legalRequest->client_id !== auth()->id(), 403);
        $legalRequest->load(['attachments','clauseLogs','infoRequests','finalDrafts','faircopies','dulyStamps','obligation']);
        return view('client.requests.show', ['matter'=>$legalRequest]);
    }

    public function replyInfoRequest(Request $request, LegalRequest $legalRequest, InfoRequest $infoRequest, NotifyService $notify)
    {
        abort_if($legalRequest->client_id !== auth()->id() || $infoRequest->legal_request_id !== $legalRequest->id, 403);
        $data = $request->validate(['client_reply'=>'required|string','attachment'=>'nullable|file|max:10240']);

        $path = null;
        $name = null;
        if ($request->hasFile('attachment')) {
            $f = $request->file('attachment');
            $path = $f->store('legal2u/info-replies','public');
            $name = $f->getClientOriginalName();
        }

        $infoRequest->update([
            'client_reply'=>$data['client_reply'],
            'client_attachment_path'=>$path,
            'client_attachment_original_name'=>$name,
            'status'=>'replied',
            'replied_at'=>now(),
        ]);

        $legalRequest->clauseLogs()->create([
            'user_id'=>auth()->id(),
            'role'=>'client',
            'type'=>'client_reply',
            'content'=>$data['client_reply'],
            'attachment_path'=>$path,
            'attachment_original_name'=>$name,
        ]);

        $legalRequest->update(['status'=>'client_submitted_additional_info']);
        $notify->notifyClientReturnedInfo($legalRequest->fresh(['client']));
        return back()->with('success', 'Reply submitted to admin.');
    }

    public function approveFinalDraft(LegalRequest $legalRequest, NotifyService $notify)
    {
        abort_if($legalRequest->client_id !== auth()->id(), 403);
        $draft = $legalRequest->finalDrafts()->latest()->firstOrFail();
        $draft->update(['client_status'=>'approved', 'client_responded_at'=>now()]);
        $legalRequest->update(['client_final_status'=>'approved', 'status'=>'client_approved_final_draft']);
        $notify->notifyFinalDraftApprovedByClient($legalRequest->fresh(['client']));
        return back()->with('success', 'Final draft approved. Waiting for admin faircopy.');
    }

    public function rejectFinalDraft(Request $request, LegalRequest $legalRequest, MatterService $matterService, NotifyService $notify)
    {
        abort_if($legalRequest->client_id !== auth()->id(), 403);
        $data = $request->validate(['remark'=>'required|string']);
        $draft = $legalRequest->finalDrafts()->latest()->firstOrFail();

        $draft->update([
            'client_status'=>'rejected',
            'client_reject_remark'=>$data['remark'],
            'client_responded_at'=>now(),
        ]);

        $legalRequest->update([
            'client_final_status'=>'rejected',
            'client_final_reject_remark'=>$data['remark'],
            'status'=>'client_rejected_final_draft',
            'clause_locked'=>false,
            'internal_status'=>'pending',
            'sla_cycle'=>(int)$legalRequest->sla_cycle + 1,
        ]);

        $matterService->startSla($legalRequest->fresh());
        $notify->notifyFinalDraftRejectedByClient($legalRequest->fresh(['client']), $data['remark']);
        return back()->with('success', 'Final draft rejected. Admin has been notified.');
    }

    public function uploadDulyStamped(Request $request, LegalRequest $legalRequest, NotifyService $notify)
    {
        abort_if($legalRequest->client_id !== auth()->id(), 403);
        $data = $request->validate(['duly_stamped'=>'required|file|max:10240']);
        $f = $request->file('duly_stamped');
        $dulyStamp = $legalRequest->dulyStamps()->create([
            'uploaded_by'=>auth()->id(),
            'original_name'=>$f->getClientOriginalName(),
            'path'=>$f->store('legal2u/duly-stamped','public'),
        ]);
        $legalRequest->update(['status'=>'duly_stamped_uploaded']);
        $notify->notifyDulyStampedUploaded($legalRequest->fresh(['client']), $dulyStamp);
        return back()->with('success', 'Duly stamped document uploaded.');
    }

    private function saveAttachment($matter, $file, $by, $label)
    {
        $matter->attachments()->create([
            'uploaded_by'=>$by,
            'label'=>$label,
            'original_name'=>$file->getClientOriginalName(),
            'path'=>$file->store('legal2u/request-attachments','public'),
            'mime'=>$file->getMimeType(),
            'size'=>$file->getSize(),
        ]);
    }
}
