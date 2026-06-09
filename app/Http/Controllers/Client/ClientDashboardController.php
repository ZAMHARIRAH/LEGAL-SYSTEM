<?php
namespace App\Http\Controllers\Client;
use App\Http\Controllers\Controller;
use App\Models\LegalRequest;
use App\Models\Notification;

class ClientDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $active = LegalRequest::where('client_id',$user->id)->whereNull('closed_at')->latest()->get();
        $completed = LegalRequest::where('client_id',$user->id)->whereNotNull('closed_at')->latest()->limit(10)->get();
        $notifications = Notification::where('user_id',$user->id)->latest()->limit(8)->get();
        return view('client.dashboard', compact('active','completed','notifications'));
    }
}
