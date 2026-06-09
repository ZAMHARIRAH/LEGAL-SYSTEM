<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalDraft extends Model
{
    protected $fillable = [
        'legal_request_id','uploaded_by','original_name','path','remark','version','sla_cycle','sla_started_at','sla_stopped_at',
        'sla_business_days_used','client_status','client_reject_remark','client_responded_at'
    ];
    protected $casts = ['sla_started_at'=>'datetime','sla_stopped_at'=>'datetime','client_responded_at'=>'datetime'];
    public function legalRequest(){ return $this->belongsTo(LegalRequest::class); }
}
