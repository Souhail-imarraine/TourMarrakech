<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Shared\Models\Favorite;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Accounts for visitors (master prompt §30).
 *
 * Separate from the Filament admin login: these are travellers saving a shortlist, not
 * staff. They get no panel access — `canAccessPanel()` gates on staff roles — so an
 * account here cannot become a way into the admin.
 *
 * Hand-written rather than scaffolded so the pages match the site's design and ship no
 * templates the project does not use.
 */
class AuthController extends Controller
{
    use BuildsPageMetadata;

    public function showRegister(): View
    {
        return view('pages.auth.register', [
            'seo' => $this->seo()->forPage('Create an account', 'Save places and build your Marrakech trip.'),
            'noindex' => true,
            'schema' => $this->pageSchema($this->trail(['Register', null])),
            'breadcrumbs' => $this->trail(['Register', null]),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            // Laravel's uncompromised() check rejects passwords found in known breaches.
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->uncompromised()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
        ]);

        event(new Registered($user));

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $merged = $this->mergeGuestFavourites($request, $user);

        return redirect()->route('saved')->with(
            'auth_status',
            $merged > 0
                ? "Welcome. We moved {$merged} saved ".str('item')->plural($merged).' into your account.'
                : 'Welcome — anything you save from now on stays with your account.'
        );
    }

    public function showLogin(): View
    {
        return view('pages.auth.login', [
            'seo' => $this->seo()->forPage('Sign in', 'Sign in to your Marrakech Discovery account.'),
            'noindex' => true,
            'schema' => $this->pageSchema($this->trail(['Sign in', null])),
            'breadcrumbs' => $this->trail(['Sign in', null]),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(
            ['email' => mb_strtolower($validated['email']), 'password' => $validated['password']],
            $request->boolean('remember')
        )) {
            // One generic message for both cases: saying "no such account" tells an
            // attacker which addresses are registered.
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Those details did not match our records.']);
        }

        $request->session()->regenerate();

        $merged = $this->mergeGuestFavourites($request, Auth::user());

        return redirect()->intended(route('saved'))->with(
            'auth_status',
            $merged > 0 ? "Signed in. {$merged} saved ".str('item')->plural($merged).' added to your account.' : 'Signed in.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * Folds the browser's guest list into the account.
     *
     * Merge, never replace: someone who saved ten places as a guest and then signs in to
     * an older account must not lose either set.
     */
    private function mergeGuestFavourites(Request $request, User $user): int
    {
        $keys = array_filter(explode(',', (string) $request->input('guest_favourites', '')));

        return $keys === [] ? 0 : Favorite::addKeys($user, $keys);
    }
}
