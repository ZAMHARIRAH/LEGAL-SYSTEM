<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['user_id','legal_request_id','title','message','read_at'];
    protected $casts = ['read_at'=>'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function legalRequest()
    {
        return $this->belongsTo(LegalRequest::class, 'legal_request_id');
    }
}
