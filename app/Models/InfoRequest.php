<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InfoRequest extends Model
{
    protected $fillable = ['legal_request_id','requested_by','message','attachment_path','attachment_original_name','status','client_reply','client_attachment_path','client_attachment_original_name','replied_at'];
    protected $casts = ['replied_at'=>'datetime'];
    public function legalRequest(){ return $this->belongsTo(LegalRequest::class); }
}
