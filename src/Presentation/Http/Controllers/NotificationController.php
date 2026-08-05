<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

final class NotificationController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_if($user === null, 401);

        $notifications = $user->notifications()->latest()->limit(50)->get();

        return new JsonResponse([
            'data' => $notifications->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'kind' => $notification->data['kind'] ?? null,
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toAtomString(),
                'created_at' => $notification->created_at?->toAtomString(),
            ])->values()->all(),
        ]);
    }

    public function markRead(string $notificationId, Request $request): JsonResponse
    {
        $user = $request->user();

        abort_if($user === null, 401);

        $notification = $user->notifications()->find($notificationId);

        abort_if($notification === null, 404);

        $notification->markAsRead();

        return new JsonResponse(['status' => 'read']);
    }
}
