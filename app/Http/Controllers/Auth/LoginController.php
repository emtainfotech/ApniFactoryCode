<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/seller/dashboard';///RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Attempt to log the user into the application using standard credentials.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function attemptLogin(Request $request)
    {
        $email = trim(strtolower((string) $request->input($this->username())));
        $password = (string) $request->input('password');

        return $this->guard()->attempt(
            [$this->username() => $email, 'password' => $password],
            $request->filled('remember')
        );
    }

    /**
     * Route authenticated field sales agents to their dedicated dashboard.
     */
    protected function authenticated(Request $request, $user)
    {
        if ($user && method_exists($user, 'isFieldAgent') && $user->isFieldAgent() && !$user->isAdmin() && !$user->company()->exists()) {
            return redirect()->route('agent.dashboard');
        }
    }
}

