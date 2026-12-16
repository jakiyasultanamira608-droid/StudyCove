<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update name, phone, bio and picture. The email address cannot be changed (FR-04).
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldPicture = $user->profile_picture;

        $user->fill($request->safe()->only(['full_name', 'phone', 'bio']));

        if ($request->hasFile('profile_picture')) {
            $user->profile_picture = $request->file('profile_picture')->store('profile-pictures', 'public');
        } elseif ($request->boolean('remove_profile_picture')) {
            $user->profile_picture = null;
        }

        $user->save();

        if ($oldPicture !== null && $oldPicture !== $user->profile_picture) {
            Storage::disk('public')->delete($oldPicture);
        }

        return redirect()->route('profile.edit')->with('success', 'Your profile has been updated.');
    }
}
