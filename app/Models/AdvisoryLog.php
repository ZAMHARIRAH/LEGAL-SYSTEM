<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvisoryLog extends Model
{
    protected $fillable = [
        'legal_request_id',
        'user_id',
        'log_type',
        'remark',
        'risk_level',
        'attachment_path',
        'attachment_original_name',
    ];

    public function legalRequest(){ return $this->belongsTo(LegalRequest::class); }
    public function user(){ return $this->belongsTo(User::class); }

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
}
