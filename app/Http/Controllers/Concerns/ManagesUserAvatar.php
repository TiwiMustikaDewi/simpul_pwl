<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use App\Support\UploadStorage;
use Illuminate\Http\Request;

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
     * Store or remove the user's avatar on the configured upload disk and return the resulting path.
     */
    protected function resolveUpdatedAvatarPath(Request $request, User $user): ?string
    {
        $currentPath = $user->avatar_path;

        if ($request->boolean('remove_avatar')) {
            UploadStorage::delete($currentPath);

            return null;
        }

        if ($request->hasFile('avatar')) {
            $newPath = UploadStorage::store($request->file('avatar'), 'avatars');

            if ($currentPath && $currentPath !== $newPath) {
                UploadStorage::delete($currentPath);
            }

            return $newPath ?: $currentPath;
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

        $currentPath = $user->avatar_path;
        $newPath = (string) UploadStorage::store($request->file('avatar'), 'avatars');

        if ($currentPath && $currentPath !== $newPath) {
            UploadStorage::delete($currentPath);
        }

        $user->update(['avatar_path' => $newPath]);

        return $newPath;
    }

    /**
     * Delete the user's existing avatar file and clear the avatar_path column.
     */
    protected function clearUserAvatar(User $user): void
    {
        UploadStorage::delete($user->avatar_path);

        $user->update(['avatar_path' => null]);
    }
}
