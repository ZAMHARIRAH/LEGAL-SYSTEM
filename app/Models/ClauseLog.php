<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClauseLog extends Model { protected $fillable=['legal_request_id','user_id','role','type','content','attachment_path','attachment_original_name']; public function user(){return $this->belongsTo(User::class);} public function legalRequest(){return $this->belongsTo(LegalRequest::class);} }
