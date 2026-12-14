<?php

namespace App\Listeners;

use App\Data\UserLogData;
use App\Models\User;
use App\Services\UserLogService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;

class LogAuthenticationAudit
{
    public function __construct(
        protected UserLogService $logService
    ) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $userId = $user->id;
        $this->recordAuthLog('login_success', $userId, $user->only(['email', 'role']), $userId);
    }

    public function handleFailed(Failed $event): void
    {
        $user = $event->user;
        $targetUserId = ($user instanceof User && User::where('id', $user->id)->exists())
            ? $user->id
            : null;

        $this->recordAuthLog('login_failed', $targetUserId, ['email' => $event->credentials['email'] ?? null], null);
    }

    protected function recordAuthLog(string $action, ?int $targetUserId, array $newValue, ?int $actorId): void
    {
        $this->logService->log(UserLogData::from([
            'action' => $action,
            'targetUserId' => $targetUserId,
            'newValue' => $newValue,
            'actorId' => $actorId,
        ]));
    }
}
