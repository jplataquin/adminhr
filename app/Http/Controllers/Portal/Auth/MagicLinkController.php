<?php

namespace App\Http\Controllers\Portal\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Notifications\MagicLinkNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class MagicLinkController extends Controller
{
    /**
     * Allowed employment statuses to access the portal.
     * Regular (REGU), Probationary (PROB), Contractual (CONT), Project Hire (PROJ)
     */
    protected array $allowedStatuses = ['REGU', 'PROB', 'CONT', 'PROJ'];

    public function showLoginForm()
    {
        if (Auth::guard('employee')->check()) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.auth.login');
    }

    public function sendMagicLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $employee = Employee::where('email', $request->email)->first();

        if (!$employee) {
            return back()->withErrors([
                'email' => 'We could not find an employee with that email address.',
            ])->onlyInput('email');
        }

        if (!in_array($employee->employment_status, $this->allowedStatuses)) {
            return back()->withErrors([
                'email' => 'Your current employment status does not permit portal access.',
            ])->onlyInput('email');
        }

        $url = URL::temporarySignedRoute(
            'portal.verify',
            now()->addMinutes(15),
            [
                'id' => $employee->id,
                'hash' => sha1($employee->email),
            ]
        );

        $employee->notify(new MagicLinkNotification($url));

        return back()->with('status', 'A login link has been sent to your email address. It will expire in 15 minutes.');
    }

    public function verify(Request $request, $id, $hash)
    {
        if (!$request->hasValidSignature()) {
            return redirect()->route('portal.login')->withErrors([
                'email' => 'This login link is invalid or has expired. Please request a new one.',
            ]);
        }

        $employee = Employee::findOrFail($id);

        if (sha1($employee->email) !== (string) $hash) {
            return redirect()->route('portal.login')->withErrors([
                'email' => 'The login link authentication signature is invalid.',
            ]);
        }

        if (!in_array($employee->employment_status, $this->allowedStatuses)) {
            return redirect()->route('portal.login')->withErrors([
                'email' => 'Your current employment status does not permit portal access.',
            ]);
        }

        Auth::guard('employee')->login($employee);

        $request->session()->regenerate();

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('employee')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
