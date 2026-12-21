<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SessionController extends Controller
{
    public function login(Request $r)
    {
        $input = $r->validate(['email' => 'required|string|max:255', 'password' => 'required|string']);
        $key = str_contains($input['email'], '@') ? 'email' : 'username';
        if (! Auth::attempt([$key => $input['email'], 'password' => $input['password'], 'active' => true])) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Identitas atau kata sandi salah, atau akun nonaktif.']);
        }
        $user = Auth::user();
        $r->session()->regenerate();
        $r->session()->put('version.'.$user->id, $user->session_version);
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $r->ip()])->save();
        Audit::record('Akun', 'Masuk', $user->id);

        return redirect(Access::landing($user));
    }

    public function password(Request $r)
    {
        $user = $r->user();
        $r->validate(['current_password' => 'required|current_password:web', 'password' => 'required|string|min:12|max:72|confirmed|different:current_password'], ['current_password.current_password' => 'Kata sandi saat ini salah.', 'password.confirmed' => 'Konfirmasi kata sandi berbeda.', 'password.different' => 'Gunakan kata sandi baru.']);
        $user->forceFill(['password' => Hash::make($r->password), 'must_change_password' => false, 'session_version' => $user->session_version + 1])->save();
        $r->session()->regenerate();
        $r->session()->put('version.'.$user->id, $user->session_version);
        Audit::record('Akun', 'Ubah kata sandi', $user->id);

        return redirect(Access::landing($user))->with('ok', 'Kata sandi diperbarui.');
    }

    public function status(Request $request)
    {
        $user = $request->user();

        return response()->json(['stamp' => $user->accessStamp(), 'landing' => Access::landing($user)])->header('Cache-Control', 'private, no-store');
    }

    public function logout(Request $r)
    {
        Audit::record('Akun', 'Keluar', $r->user()->id);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }
}
