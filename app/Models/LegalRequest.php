<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalRequest extends Model
{
    protected $fillable = [
        'matter_id','client_id','pending_client_name','pending_client_email','pending_client_department','type','description','clause_remark','deadline_urgency','status','coo_status','coo_reject_remark',
        'clause_locked','current_admin_clause_remark','current_admin_clause_saved_at','internal_status','internal_reject_remark',
        'client_final_status','client_final_reject_remark','date_of_agreement','expiry_date','reference_id','company_name','department_company_type','department_company','contract_parties','agreement_name','agreement_duration',
        'contract_value','other_terms','additional_remark','relevant_custom_fields','relevant_attachment_path','relevant_attachment_original_name','closed_at','job_closed_remark','sla_target_business_days',
        'sla_total_business_days','sla_cycle','sla_running_started_at','contract_report_year','contract_report_month','contract_archived_at','contract_carried_forward_from_year',
        'advisory_category','advisory_other_category','advisory_category_locked','consultation_remark',
        'consultation_attachment_path','consultation_attachment_original_name','risk_level',
        'advisory_final_attachment_path','advisory_final_attachment_original_name','advisory_report_year','advisory_report_month','advisory_archived_at','advisory_carried_forward_from_year',
        'dispute_parties','dispute_date_received','dispute_summary','dispute_remark','dispute_attachment_path','dispute_attachment_original_name',
        'dispute_is_court_case','dispute_court_case_number','dispute_judge_name','dispute_court_status','dispute_court_type','dispute_court_type_custom',
        'dispute_limitation_mode','dispute_limitation_start_date','dispute_limitation_due_date','dispute_response_attachment_path','dispute_response_attachment_original_name',
        'dispute_case_type','dispute_parent_id','dispute_relation_note','dispute_related_sequence','dispute_report_year','dispute_report_month','dispute_archived_at','dispute_carried_forward_from_year'
    ];

    protected $casts = [
        'clause_locked'=>'boolean',
        'date_of_agreement'=>'date',
        'expiry_date'=>'date',
        'closed_at'=>'datetime',
        'current_admin_clause_saved_at'=>'datetime',
        'sla_running_started_at'=>'datetime',
        'contract_archived_at'=>'datetime',
        'advisory_archived_at'=>'datetime',
        'advisory_category_locked'=>'boolean',
        'contract_value'=>'decimal:2',
        'relevant_custom_fields'=>'array',
        'dispute_date_received'=>'date',
        'dispute_is_court_case'=>'boolean',
        'dispute_limitation_start_date'=>'date',
        'dispute_limitation_due_date'=>'date',
        'dispute_archived_at'=>'datetime',
    ];

    public function client(){ return $this->belongsTo(User::class, 'client_id'); }

    public function requesterName(): string
    {
        return trim((string) ($this->client?->name ?: $this->pending_client_name ?: '-'));
    }

    public function requesterEmail(): string
    {
        return trim((string) ($this->client?->email ?: $this->pending_client_email ?: '-'));
    }

    public function requesterDepartment(): string
    {
        return trim((string) ($this->department_company ?: $this->client?->department ?: $this->pending_client_department ?: '-'));
    }
    public function attachments(){ return $this->hasMany(RequestAttachment::class); }
    public function clauseLogs(){ return $this->hasMany(ClauseLog::class)->latest(); }
    public function infoRequests(){ return $this->hasMany(InfoRequest::class)->latest(); }
    public function finalDrafts(){ return $this->hasMany(FinalDraft::class)->latest(); }
    public function faircopies(){ return $this->hasMany(Faircopy::class)->latest(); }
    public function dulyStamps(){ return $this->hasMany(DulyStamp::class)->latest(); }
    public function obligation(){ return $this->hasOne(Obligation::class); }
    public function disputeLogs(){ return $this->hasMany(DisputeLog::class)->latest(); }
    public function parentDispute(){ return $this->belongsTo(LegalRequest::class, 'dispute_parent_id'); }
    public function relatedDisputes(){ return $this->hasMany(LegalRequest::class, 'dispute_parent_id')->where('type','dispute')->oldest(); }
    public function advisoryLogs(){ return $this->hasMany(AdvisoryLog::class)->latest(); }

    public function isContract(): bool { return $this->type === 'contract_agreement'; }
    public function isAdvisory(): bool { return $this->type === 'advisory'; }
    public function isDispute(): bool { return $this->type === 'dispute'; }

    public function typeLabel(): string
    {
        return match($this->type){
            'contract_agreement'=>'Contract Agreement',
            'advisory'=>'Legal Advisory',
            'dispute'=>'Dispute',
            default=>ucwords(str_replace('_',' ', $this->type)),
        };
    }

    public function statusLabel(): string
    {
        if ($this->isAdvisory()) {
            return match ($this->status) {
                'submitted', 'under_review' => 'Pending Admin Approval',
                'advisory_approved' => 'Work In Progress',
                'advisory_category_selected' => 'Category Selected',
                'advisory_consultation_updated' => 'Consultation Updated',
                'advisory_completed' => 'Completed',
                'advisory_rejected' => 'Rejected',
                default => str_replace('Coo', 'Management', ucwords(str_replace('_',' ', $this->status))),
            };
        }

        return match ($this->status) {
            'completed' => 'Completed',
            'closed_by_admin' => 'Job Closed by Admin',
            'submitted' => 'Submitted',
            'under_review' => 'Under Review',
            'contract_pending_management_approval' => 'Pending Management Approval',
            'contract_pending_coo_approval' => 'Pending Management Approval',
            'contract_approved_for_review' => 'Approved for Legal Review',
            'waiting_client_additional_info' => 'Waiting Client Information',
            'client_submitted_additional_info' => 'Client Submitted Information',
            'admin_updated_clause_remark' => 'Clause Remark Updated',
            'clause_locked_pending_internal_decision' => 'Pending Internal Approval',
            'internal_rejected_revise_clause' => 'Internal Rejected - Revise Clause',
            'internal_approved_ready_final_draft' => 'Internal Approved - Ready Final Draft',
            'final_draft_uploaded_waiting_client' => 'Waiting Client Final Draft Approval',
            'client_rejected_final_draft' => 'Client Rejected Final Draft',
            'client_approved_final_draft' => 'Client Approved Final Draft',
            'faircopy_uploaded_waiting_duly_stamped' => 'Waiting Duly Stamped Upload',
            'duly_stamped_uploaded' => 'Duly Stamped Uploaded',
            'terminated_rejected_by_management' => 'Rejected by Management',
            'dispute_pending_court_update' => 'Pending Court Update',
            'dispute_pending_response' => 'Pending Response',
            'dispute_response_uploaded' => 'Response Uploaded',
            'dispute_completed' => 'Completed',
            default => str_replace('Coo', 'Management', ucwords(str_replace('_',' ', $this->status))),
        };
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['completed','advisory_completed','advisory_rejected','terminated_rejected_by_management','closed_by_admin','closed_advisory','closed_dispute','dispute_completed'], true) || $this->closed_at !== null;
    }

    public function clientProgressPercent(): int
    {
        $map = [
            'submitted'=>8,
            'under_review'=>15,
            'advisory_approved'=>35,
            'advisory_category_selected'=>45,
            'advisory_consultation_updated'=>70,
            'advisory_completed'=>100,
            'advisory_rejected'=>100,
            'contract_pending_coo_approval'=>12,
            'contract_pending_management_approval'=>12,
            'contract_approved_for_review'=>22,
            'waiting_client_additional_info'=>34,
            'client_submitted_additional_info'=>45,
            'clause_locked_pending_internal_decision'=>55,
            'internal_approved_ready_final_draft'=>66,
            'final_draft_uploaded_waiting_client'=>76,
            'client_rejected_final_draft'=>58,
            'client_approved_final_draft'=>86,
            'faircopy_uploaded_waiting_duly_stamped'=>92,
            'duly_stamped_uploaded'=>96,
            'completed'=>100,
            'closed_by_admin'=>100,
            'terminated_rejected_by_management'=>100,
            'expired'=>100,
            'dispute_pending_court_update'=>35,
            'dispute_pending_response'=>45,
            'dispute_response_uploaded'=>90,
            'dispute_completed'=>100,
        ];
        return $map[$this->status] ?? 18;
    }

    public function advisoryCategoryLabel(): string
    {
        return match($this->advisory_category){
            'contract_agreement'=>'Contract / Agreement',
            'compliance_regulatory'=>'Compliance / Regulatory',
            'ip'=>'IP (Intellectual Properties)',
            'disputes'=>'Disputes',
            'others'=>'Others',
            default=>'-',
        };
    }

    public function riskLevelLabel(): string
    {
        return match($this->risk_level){
            'low'=>'LOW (1-4)',
            'medium'=>'MEDIUM (5-9)',
            'serious'=>'SERIOUS (10-12)',
            'high'=>'HIGH (15-25)',
            default=>'-',
        };
    }



    public function disputeCaseTypeLabel(): string
    {
        return match($this->dispute_case_type){
            'civil' => 'Civil',
            'criminal' => 'Criminal',
            default => '-',
        };
    }

    public function disputeJurisdictionLabel(): string
    {
        return $this->dispute_is_court_case ? 'COURT' : 'COMPANY';
    }

    public function isRelatedDispute(): bool
    {
        return $this->isDispute() && !is_null($this->dispute_parent_id);
    }

    public function disputeCourtTypeLabel(): string
    {
        return match($this->dispute_court_type){
            'magistrate' => 'Magistrate',
            'sessions' => 'Sessions',
            'high_court' => 'High Court',
            'custom' => $this->dispute_court_type_custom ?: 'Custom',
            default => '-',
        };
    }

    public function disputeCourtStatusLabel(): string
    {
        return match($this->dispute_court_status){
            'completed' => 'Completed',
            'closed_by_admin' => 'Job Closed by Admin',
            'pending' => 'Pending',
            default => '-',
        };
    }

    public function disputeLimitationDaysLeft(): ?int
    {
        if (!$this->dispute_limitation_due_date) return null;
        return now('Asia/Kuala_Lumpur')->startOfDay()->diffInDays($this->dispute_limitation_due_date->copy()->startOfDay(), false);
    }

    public function publicStatusGroup(): string
    {
        if ($this->closed_at || in_array($this->status, ['completed','closed_by_admin','advisory_completed','dispute_completed'], true)) {
            return 'Completed';
        }

        if ($this->isContract()) {
            if (in_array($this->status, ['submitted','under_review','contract_pending_management_approval','contract_pending_coo_approval'], true)) {
                return 'Pending';
            }

            if (in_array($this->status, [
                'contract_approved_for_review',
                'waiting_client_additional_info',
                'client_submitted_additional_info',
                'admin_updated_clause_remark',
                'clause_locked_pending_internal_decision',
                'internal_rejected_revise_clause',
                'internal_approved_ready_final_draft',
                'final_draft_uploaded_waiting_client',
                'client_rejected_final_draft',
                'client_approved_final_draft',
                'faircopy_uploaded_waiting_duly_stamped',
                'duly_stamped_uploaded',
            ], true)) {
                return 'Work In Progress';
            }
        }

        if ($this->isAdvisory() && in_array($this->status, ['advisory_approved','advisory_category_selected','advisory_consultation_updated'], true)) {
            return 'Work In Progress';
        }

        return 'Pending';
    }

    public function daysToExpiry(): ?int
    {
        if (!$this->expiry_date) return null;
        return now('Asia/Kuala_Lumpur')->startOfDay()->diffInDays($this->expiry_date->copy()->startOfDay(), false);
    }
}
