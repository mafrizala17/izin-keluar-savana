<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Display the user's profile and change password page.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['division:id,nama', 'roles:id,name']);

        return view('auth.password', compact('user'));
    }

    /**
     * Update the authenticated user's password.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
