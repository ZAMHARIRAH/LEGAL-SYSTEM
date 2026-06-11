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

    public function create()
    {
        $departments = $this->contractDepartmentOptions();
        $companies = $this->contractCompanyOptions();
        return view('client.requests.create', compact('departments','companies'));
    }

    public function store(Request $request, MatterService $matterService, NotifyService $notify)
    {
        $data = $request->validate([
            'type'=>'required|in:contract_agreement,advisory',
            'description'=>'required|string',
            'clause_remark'=>'nullable|string',
            'deadline_urgency'=>'required|in:Normal,Urgent,Critical',
            'department_company_type'=>'nullable|required_if:type,contract_agreement|in:department,company',
            'department_company'=>'nullable|required_if:type,contract_agreement|string|max:255',
            'reference_id'=>'nullable|string|max:255',
            'contract_parties'=>'nullable|required_if:type,contract_agreement|string',
            'date_of_agreement'=>'nullable|date',
            'expiry_date'=>'nullable|date|after_or_equal:date_of_agreement',
            'agreement_name'=>'nullable|required_if:type,contract_agreement|string|max:255',
            'contract_value'=>'nullable|numeric|min:0',
            'other_terms'=>'nullable|string',
            'additional_remark'=>'nullable|string',
            'custom_field_label'=>'nullable|array',
            'custom_field_label.*'=>'nullable|string|max:120',
            'custom_field_type'=>'nullable|array',
            'custom_field_type.*'=>'nullable|in:text,number,date',
            'custom_field_value'=>'nullable|array',
            'custom_field_value.*'=>'nullable|string|max:1000',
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
            'reference_id'=>$data['type'] === 'contract_agreement' ? ($data['reference_id'] ?? null) : null,
            'department_company_type'=>$data['type'] === 'contract_agreement' ? ($data['department_company_type'] ?? null) : null,
            'department_company'=>$data['type'] === 'contract_agreement' ? ($data['department_company'] ?? null) : null,
            'company_name'=>$data['type'] === 'contract_agreement' ? ($data['department_company'] ?? null) : null,
            'contract_parties'=>$data['type'] === 'contract_agreement' ? ($data['contract_parties'] ?? null) : null,
            'date_of_agreement'=>$data['type'] === 'contract_agreement' ? ($data['date_of_agreement'] ?? null) : null,
            'expiry_date'=>$data['type'] === 'contract_agreement' ? ($data['expiry_date'] ?? null) : null,
            'agreement_name'=>$data['type'] === 'contract_agreement' ? ($data['agreement_name'] ?? null) : null,
            'agreement_duration'=>$data['type'] === 'contract_agreement' ? $this->agreementDuration($data['date_of_agreement'] ?? null, $data['expiry_date'] ?? null) : null,
            'contract_value'=>$data['type'] === 'contract_agreement' ? ($data['contract_value'] ?? null) : null,
            'other_terms'=>$data['type'] === 'contract_agreement' ? ($data['other_terms'] ?? null) : null,
            'additional_remark'=>$data['type'] === 'contract_agreement' ? ($data['additional_remark'] ?? null) : null,
            'relevant_custom_fields'=>$data['type'] === 'contract_agreement' ? $this->normalizeCustomFields($request) : null,
            'status'=>$status,
            'coo_status'=>'pending',
            'sla_target_business_days'=>14,
            'sla_cycle'=>1,
            'contract_report_year'=>$data['type'] === 'contract_agreement' ? (int) now('Asia/Kuala_Lumpur')->format('Y') : null,
            'contract_report_month'=>$data['type'] === 'contract_agreement' ? (int) now('Asia/Kuala_Lumpur')->format('n') : null,
            'advisory_report_year'=>$data['type'] === 'advisory' ? (int) now('Asia/Kuala_Lumpur')->format('Y') : null,
            'advisory_report_month'=>$data['type'] === 'advisory' ? (int) now('Asia/Kuala_Lumpur')->format('n') : null,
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

    private function contractDepartmentOptions(): array
    {
        return ['CEO Office','CAO Office','COO Office','Corporate Affairs Department','Education Development Division','Education Hub','Training Academy','LCEC','EMAS','Publication Department','Human Resource','Finance','SUIT','MAPS','Merchandise Department','Franchise Division','MBA','LCCT','DBD','QMS','AIM'];
    }

    private function contractCompanyOptions(): array
    {
        $defaults = ['Evergreen Edupress PLT','Learning Bright Sdn. Bhd.','Caliphs Agrofarm PLT'];
        $saved = LegalRequest::where('type','contract_agreement')
            ->where('department_company_type','company')
            ->whereNotNull('department_company')
            ->pluck('department_company')
            ->filter()
            ->map(fn($v) => trim((string)$v))
            ->reject(fn($v) => $v === '')
            ->unique()
            ->values()
            ->all();
        return array_values(array_unique(array_merge($defaults, $saved)));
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

    private function agreementDuration(?string $start, ?string $end): ?string
    {
        if (!$start || !$end) return null;
        try {
            $s = \Carbon\Carbon::parse($start, 'Asia/Kuala_Lumpur')->startOfDay();
            $e = \Carbon\Carbon::parse($end, 'Asia/Kuala_Lumpur')->startOfDay();
            if ($e->lt($s)) return null;
            $diff = $s->diff($e);
            $parts = [];
            if ($diff->y) $parts[] = $diff->y.' year'.($diff->y > 1 ? 's' : '');
            if ($diff->m) $parts[] = $diff->m.' month'.($diff->m > 1 ? 's' : '');
            if ($diff->d) $parts[] = $diff->d.' day'.($diff->d > 1 ? 's' : '');
            return $parts ? implode(' ', $parts) : '0 days';
        } catch (\Throwable $e) { return null; }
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
