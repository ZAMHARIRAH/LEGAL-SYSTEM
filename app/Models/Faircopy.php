<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Faircopy extends Model { protected $fillable=['legal_request_id','uploaded_by','original_name','path']; public function legalRequest(){return $this->belongsTo(LegalRequest::class);} }
