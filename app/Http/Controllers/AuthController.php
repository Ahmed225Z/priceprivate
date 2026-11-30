<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Merchants\FindOrCreateUser;
use App\Models\Setting;
use App\Models\User;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class AuthController extends Controller
{
    public function login()
    {
        return view('auth.login', [
            'facebookEnabled' => (bool) Setting::get('facebook_login_enabled', false),
        ]);
    }

    public function redirect(string $provider): SymfonyRedirect|RedirectResponse
    {
        $this->guard($provider);

        if (! config("services.{$provider}.client_id") || ! config("services.{$provider}.client_secret")) {
            $name = $provider === 'google' ? 'جوجل' : 'فيسبوك';

            return redirect()->route('login')->with('notice', "تسجيل الدخول بـ{$name} مش متظبط لسه: مفاتيح OAuth ناقصة في ملف .env. شوف README (Google OAuth setup).");
        }

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider, FindOrCreateUser $action): RedirectResponse
    {
        $this->guard($provider);

        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            Log::error('Social login callback failed', [
                'provider' => $provider,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'response_body' => $e instanceof RequestException && $e->hasResponse()
                    ? (string) $e->getResponse()->getBody()
                    : null,
            ]);

            $notice = 'مقدرناش نكمل تسجيل الدخول. جرّب تاني.';
            if (app()->environment('local', 'testing')) {
                $notice .= ' السبب: '.$e->getMessage();
            }

            return redirect()->route('login')->with('notice', $notice);
        }

        $user = $action->handle($provider, (string) $social->getId(), $social->getEmail(), $social->getName(), $social->getAvatar());

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect($user->merchant()->exists() ? '/dashboard' : '/onboarding');
    }

    public function devLogin(string $user): RedirectResponse
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        $email = match ($user) {
            'admin' => 'admin@priceprivate.test',
            'merchant' => 'demo@priceprivate.test',
            default => abort(404),
        };

        $model = User::query()->where('email', $email)->firstOrFail();

        Auth::login($model, remember: true);
        request()->session()->regenerate();

        return redirect($user === 'admin' ? '/admin' : '/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function guard(string $provider): void
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);
        abort_if($provider === 'facebook' && ! Setting::get('facebook_login_enabled', false), 404);
    }
}
