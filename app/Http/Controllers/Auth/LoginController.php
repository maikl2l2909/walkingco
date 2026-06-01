<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BackpackUser as User;
use Duo\DuoUniversal\Client;
use Duo\DuoUniversal\DuoException;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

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
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    private function getDuoClient()
    {
        if (config('app.duo_client_id') & config('app.duo_client_secret') & config('app.duo_api_host')) {
            return new Client(
                config('app.duo_client_id'),
                config('app.duo_client_secret'),
                config('app.duo_api_host'),
                URL::to('/') . '/a/duo-callback'
            );
        } else {
            return false;
        }
    }

    public function duoCallback(Request $request)
    {
        $state = $request->get('state');
        $code = $request->get('duo_code');
        if ($state != $request->session()->get('state')) {
            abort(403, 'Abort login attempt');
        }
        $client = $this->getDuoClient();
        $userName = $request->session()->get('userName');
        try {
            $decodeToken = $client->exchangeAuthorizationCodeFor2FAResult($code, $userName);
        } catch (DuoException $e) {
            abort(403, $e->getMessage());
        }
        $user = User::where('email', $userName)->first();
        backpack_auth()->login($user, $request->session()->get('remember'));
        return redirect('a/dashboard');
    }

    public function twoFactorAuthentication(Request $request)
    {
        $this->validateLogin($request);
        $client = $this->getDuoClient();
        $user = User::where('email', $request->email)->first();
        if (!Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                $this->username() => [trans('auth.failed')],
            ]);
        }
        $userName = $user->email;
        $remember = $request->filled('remember');
        if ($client) {
            try {
                $client->healthCheck();
            } catch (\Exception $e) {
                backpack_auth()->login($user, $remember);
            }
            $state = $client->generateState();
            $request->session()->put('state', $state);
            $request->session()->put('userName', $userName);
            $request->session()->put('remember', $remember);

            $prompUri = $client->createAuthUrl($userName, $state);
            return redirect()->guest($prompUri);
        } else {
            backpack_auth()->login($user, $remember);
            return redirect('a/dashboard');
        }

    }
}
