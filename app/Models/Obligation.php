<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Obligation extends Model { protected $fillable=['legal_request_id','contract_ref','company_name','expiry_date','status','last_reminded_days']; protected $casts=['expiry_date'=>'date']; public function legalRequest(){return $this->belongsTo(LegalRequest::class);} }
