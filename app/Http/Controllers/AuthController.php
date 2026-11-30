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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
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
            $incident = (string) Str::uuid();
            $status = null;
            $code = null;

            if ($e instanceof RequestException && $e->hasResponse()) {
                $status = $e->getResponse()->getStatusCode();
                $code = self::oauthErrorCode((string) $e->getResponse()->getBody());
            } elseif ($e instanceof InvalidStateException) {
                $code = 'invalid_state';
            }

            // Safe allowlist only: nothing user- or provider-supplied goes to the log.
            Log::error('Social login callback failed', [
                'incident' => $incident,
                'provider' => $provider,
                'exception' => $e::class,
                'http_status' => $status,
                'error_code' => $code,
            ]);

            // Incident record: allowlisted fields only. Raw message and provider body are
            // stored only in the local environment, never in a production cache/database.
            try {
                $record = [
                    'provider' => $provider,
                    'exception' => $e::class,
                    'http_status' => $status,
                    'error_code' => $code,
                    'at' => now()->toIso8601String(),
                ];
                if (app()->environment('local')) {
                    $record['message'] = $e->getMessage();
                    $record['response_body'] = $e instanceof RequestException && $e->hasResponse()
                        ? mb_substr((string) $e->getResponse()->getBody(), 0, 4000)
                        : null;
                }
                Cache::put('oauth_incident:'.$incident, $record, now()->addDays(7));
            } catch (\Throwable) {
                // detail store failed; the safe log line still identifies the incident
            }

            $notice = 'مقدرناش نكمل تسجيل الدخول. جرّب تاني.';
            if (app()->environment('local', 'testing')) {
                // Safe allowlisted fields only: error code, HTTP status, exception class. Never the raw message or body.
                $safe = array_values(array_filter([
                    $code,
                    $status ? "HTTP {$status}" : null,
                    (new \ReflectionClass($e))->getShortName(),
                ]));
                $notice .= ($safe ? ' ('.implode(' · ', $safe).')' : '')." · رقم البلاغ: {$incident}";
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

    /** Extract only the enumerated OAuth error code (e.g. invalid_client), never the free-text description. */
    private static function oauthErrorCode(string $body): ?string
    {
        $error = data_get(json_decode($body, true), 'error');

        return is_string($error) && preg_match('/^[a-z_]{2,40}$/', $error) ? $error : null;
    }

    private function guard(string $provider): void
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);
        abort_if($provider === 'facebook' && ! Setting::get('facebook_login_enabled', false), 404);
    }
}
