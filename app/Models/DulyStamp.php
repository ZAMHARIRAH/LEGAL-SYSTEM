<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DulyStamp extends Model { protected $fillable=['legal_request_id','uploaded_by','original_name','path','reviewed_at']; protected $casts=['reviewed_at'=>'datetime']; public function legalRequest(){return $this->belongsTo(LegalRequest::class);} }
