<?php
namespace App\Http\Controllers;

use App\Models\LegalRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(){ return redirect()->route('client.login'); }
    public function showAdminLogin(Request $request){ return view('auth.login', ['portal' => 'admin', 'redirect' => $request->query('redirect')]); }
    public function showClientLogin(Request $request){ return view('auth.login', ['portal' => 'client', 'redirect' => $request->query('redirect')]); }
    public function showRegister(){ return view('auth.register'); }
    public function login(Request $request)
    {
        $credentials = $request->validate(['email'=>'required|email','password'=>'required','portal'=>'nullable|in:admin,client','redirect'=>'nullable|string']);
        $portal = $credentials['portal'] ?? null;
        $redirect = $credentials['redirect'] ?? null;
        unset($credentials['portal'], $credentials['redirect']);
        if (Auth::attempt($credentials)) {
            if ($portal && Auth::user()->role !== $portal) {
                Auth::logout();
                return back()->with('error', ucfirst($portal).' login page only accepts '.ucfirst($portal).' account.')->withInput();
            }
            $request->session()->regenerate();
            if ($redirect && $this->isSafeRedirect($redirect)) {
                return redirect()->to($redirect);
            }
            return redirect()->route(Auth::user()->role === 'admin' ? 'admin.dashboard' : 'client.dashboard');
        }
        return back()->with('error','Invalid email or password.')->withInput();
    }
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'=>'required|string|max:255','email'=>'required|email|unique:users,email','password'=>'required|min:6|confirmed',
            'department'=>'nullable|string|max:255','phone'=>'nullable|string|max:50'
        ]);
        $user = User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'role'=>'client','department'=>$data['department']??null,'phone'=>$data['phone']??null]);

        LegalRequest::whereNull('client_id')
            ->where('type', 'advisory')
            ->whereRaw('LOWER(pending_client_email) = ?', [strtolower($user->email)])
            ->update([
                'client_id' => $user->id,
                'pending_client_name' => $user->name,
                'pending_client_department' => $user->department,
            ]);

        Auth::login($user); return redirect()->route('client.dashboard')->with('success','Client account registered.');
    }
    private function isSafeRedirect(string $redirect): bool
    {
        if (str_starts_with($redirect, '/')) return true;
        $appUrl = rtrim((string) config('app.url'), '/');
        return $appUrl !== '' && str_starts_with($redirect, $appUrl.'/');
    }

    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('home');
    }
}
