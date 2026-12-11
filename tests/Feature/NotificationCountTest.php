<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class NotificationCountTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unread_count_only_includes_the_authenticated_users_unread_notifications(): void
    {
        $user = User::query()->create([
            'name' => 'Admin Notifikasi',
            'email' => 'admin.notifications@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $otherUser = User::query()->create([
            'name' => 'Dosen Notifikasi',
            'email' => 'dosen.notifications@simpul.test',
            'password' => 'secret123',
            'role' => 'supervisor',
        ]);

        Notification::query()->create([
            'user_id' => $user->id,
            'title' => 'Notifikasi belum dibaca',
            'message' => 'Pesan untuk admin.',
            'is_read' => false,
        ]);
        Notification::query()->create([
            'user_id' => $user->id,
            'title' => 'Notifikasi sudah dibaca',
            'message' => 'Pesan yang sudah dibaca admin.',
            'is_read' => true,
        ]);
        Notification::query()->create([
            'user_id' => $otherUser->id,
            'title' => 'Notifikasi pengguna lain',
            'message' => 'Pesan privat dosen.',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->get(route('notifications.unread-count'))
            ->assertOk()
            ->assertExactJson(['count' => 1]);
    }

    public function test_unread_count_requires_authentication(): void
    {
        $this->get(route('notifications.unread-count'))
            ->assertRedirect(route('login'));
    }
}
