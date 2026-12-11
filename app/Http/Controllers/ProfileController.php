<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AvatarStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(private AvatarStorage $avatars)
    {
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->name = $validated['name'];
        $user->theme = $validated['theme'];

        if ($request->filled('avatar_preset')) {
            $this->avatars->delete($user->avatar);
            $user->avatar = null;
            $user->avatar_preset = (int) $validated['avatar_preset'];
        } elseif ($request->hasFile('avatar')) {
            $this->avatars->delete($user->avatar);
            $user->avatar = $this->avatars->store($request->file('avatar'));
            $user->avatar_preset = null;
        } elseif ($request->boolean('remove_avatar')) {
            $this->avatars->delete($user->avatar);
            $user->avatar = null;
            $user->avatar_preset = null;
        }

        $user->save();

        return Redirect::back();
    }

    /**
     * Serve an avatar image. Public (no auth required) so avatars can be
     * shown anywhere in the app without depending on the storage symlink.
     */
    public function avatar(string $filename): StreamedResponse
    {
        $path = 'avatars/'.basename($filename);

        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current-password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
