<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisputeLog extends Model
{
    protected $fillable = [
        'legal_request_id','user_id','log_type','court_status','judge_name','log_date','remark','attachment_path','attachment_original_name'
    ];

    protected $casts = [
        'log_date' => 'date',
    ];

    public function legalRequest(){ return $this->belongsTo(LegalRequest::class); }
    public function user(){ return $this->belongsTo(User::class); }
}
