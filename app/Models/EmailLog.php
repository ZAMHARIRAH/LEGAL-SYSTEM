<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EmailLog extends Model { protected $fillable=['legal_request_id','recipient_email','subject','body','status','error']; }
