<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait ManagesUserAvatar
{
    /**
     * Validation rules for user avatar upload and removal.
     *
     * @return array<string, array<int, string>>
     */
    protected function avatarValidationRules(): array
    {
        return [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Store or remove the user's avatar on the public disk and return the resulting path.
     */
    protected function resolveUpdatedAvatarPath(Request $request, User $user): ?string
    {
        $disk = Storage::disk('public');
        $currentPath = $user->avatar_path;

        if ($request->boolean('remove_avatar')) {
            if ($currentPath && $disk->exists($currentPath)) {
                $disk->delete($currentPath);
            }

            return null;
        }

        if ($request->hasFile('avatar')) {
            $newPath = $request->file('avatar')->store('avatars', 'public');

            if ($currentPath && $currentPath !== $newPath && $disk->exists($currentPath)) {
                $disk->delete($currentPath);
            }

            return $newPath;
        }

        return $currentPath;
    }

    /**
     * Validate, store a newly uploaded/cropped avatar image, and remove the previous file.
     */
    protected function storeAvatarUpload(Request $request, User $user): string
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $disk = Storage::disk('public');
        $currentPath = $user->avatar_path;
        $newPath = $request->file('avatar')->store('avatars', 'public');

        if ($currentPath && $currentPath !== $newPath && $disk->exists($currentPath)) {
            $disk->delete($currentPath);
        }

        $user->update(['avatar_path' => $newPath]);

        return $newPath;
    }

    /**
     * Delete the user's existing avatar file and clear the avatar_path column.
     */
    protected function clearUserAvatar(User $user): void
    {
        $disk = Storage::disk('public');
        $currentPath = $user->avatar_path;

        if ($currentPath && $disk->exists($currentPath)) {
            $disk->delete($currentPath);
        }

        $user->update(['avatar_path' => null]);
    }
}
