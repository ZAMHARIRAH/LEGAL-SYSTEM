<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RequestAttachment extends Model { protected $fillable=['legal_request_id','uploaded_by','label','original_name','path','mime','size']; public function legalRequest(){return $this->belongsTo(LegalRequest::class);} }
