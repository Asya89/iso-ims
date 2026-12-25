<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $currentOrganization->clear();

        if ($request->user()?->locale) {
            $request->session()->put('locale', $request->user()->locale);
        }

        return redirect()->intended(route('organizations.index'));
    }

    public function destroy(Request $request, CurrentOrganization $currentOrganization): RedirectResponse
    {
        Auth::guard('web')->logout();

        $currentOrganization->clear();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
