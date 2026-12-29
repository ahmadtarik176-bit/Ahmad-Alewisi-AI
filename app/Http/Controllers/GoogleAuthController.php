<?php

namespace App\Http\Controllers;

use App\Models\AiSetting;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class GoogleAuthController extends Controller
{
    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('google.callback');
    }

    private function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public function redirect(Request $request, bool $link = false)
    {
        if (!$this->configured()) {
            return back()->withErrors(['google' => 'Google sign-in is not configured yet. Please contact the administrator.']);
        }
        // الجلسة لازم تبدأ على نفس العنوان اللي جوجل بيرجع عليه
        $target = parse_url($this->redirectUri());
        if (!$link && $request->getHost() !== $target['host']) {
            $port = isset($target['port']) ? ':'.$target['port'] : '';
            return redirect()->away($target['scheme'].'://'.$target['host'].$port.$request->getRequestUri());
        }
        $state = $this->base64url(random_bytes(32));
        $verifier = $this->base64url(random_bytes(32));
        $request->session()->put('google_oauth', [
            'state' => $state, 'verifier' => $verifier, 'created' => time(),
            'link_user_id' => $link ? $request->user()->id : null,
            'intent' => $request->query('intent') === 'signup' ? 'signup' : 'signin',
        ]);
        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $this->base64url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function link(Request $request)
    {
        return $this->redirect($request, true);
    }

    public function callback(Request $request, ConversationService $conversations)
    {
        $oauth = $request->session()->pull('google_oauth');
        $linkId = $oauth['link_user_id'] ?? null;
        $failureRoute = $linkId ? 'profile.edit' : 'login';
        $state = $request->query('state');
        if (!$this->configured() || !is_array($oauth) || !is_string($state)
            || !hash_equals($oauth['state'], $state) || time() - $oauth['created'] > 600
            || ($linkId && (!$request->user() || (int)$request->user()->id !== (int)$linkId))
            || !is_string($request->query('code')) || $request->query('code') === '') {
            return redirect()->route($failureRoute)->withErrors(['google' => 'Google sign-in was cancelled or expired. Please try again.']);
        }
        try {
            $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $request->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
                'code_verifier' => $oauth['verifier'],
            ])->throw()->json('access_token');
            if (!is_string($token) || $token === '') throw new \RuntimeException('Missing access token');
            $identity = Http::withToken($token)->timeout(15)
                ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
            $subject = $identity['sub'] ?? null;
            $email = $identity['email'] ?? null;
            if (!is_string($subject) || $subject === '' || strlen($subject) > 191
                || !is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || ($identity['email_verified'] ?? false) !== true) {
                throw new \RuntimeException('Invalid Google identity');
            }
            $email = strtolower($email);
            $googleUser = User::where('google_id', $subject)->first();
            if ($linkId) {
                $user = $request->user();
                if (($googleUser && $googleUser->id !== $user->id)
                    || strtolower($user->email) !== $email
                    || ($user->google_id && $user->google_id !== $subject)) {
                    return redirect()->route('profile.edit')->withErrors(['google' => 'Use the Google account matching your profile email.']);
                }
                $user->update(['google_id' => $subject]);
                return redirect()->route('profile.edit')->with('status', 'Google account connected.');
            }
            if ($googleUser) {
                $user = $googleUser;
            } else {
                if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    return redirect()->route('login')->withErrors(['google' => 'This email already has an account. Sign in with your password, then connect Google in your profile.']);
                }
                if (($oauth['intent'] ?? 'signin') !== 'signup') {
                    return redirect()->route('register')->withErrors(['google' => 'No account is connected to this Google account yet. Create an account first.']);
                }
                if (!AiSetting::get('registration_enabled', true)) {
                    return redirect()->route('login')->withErrors(['google' => 'New account registration is currently disabled.']);
                }
                $user = User::create([
                    'name' => mb_substr((string)($identity['name'] ?? $email), 0, 100),
                    'email' => $email, 'google_id' => $subject,
                    'password' => Hash::make(Str::random(64)),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            if ($user->is_blocked) {
                return redirect()->route('login')->withErrors(['google' => 'This account is unavailable.']);
            }
            Auth::login($user);
            $request->session()->regenerate();
            $conversations->claimGuestConversations($user);
            return redirect()->intended(route('chat'));
        } catch (Throwable $error) {
            logger()->error('GOOGLE: '.get_class($error).' | '.$error->getMessage());
            return redirect()->route($failureRoute)->withErrors(['google' => 'Could not complete Google sign-in. Please try again.']);
        }
    }
}
