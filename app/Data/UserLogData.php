<?php

namespace App\Data;

class UserLogData
{
    public readonly string $action;

    public readonly ?int $targetUserId;

    public readonly ?array $oldValue;

    public readonly ?array $newValue;

    public readonly ?string $reason;

    public readonly ?int $actorId;

    public function __construct(array $attributes)
    {
        $this->action = (string) ($attributes['action'] ?? '');
        $this->targetUserId = isset($attributes['targetUserId']) ? (int) $attributes['targetUserId'] : null;
        $this->oldValue = $attributes['oldValue'] ?? null;
        $this->newValue = $attributes['newValue'] ?? null;
        $this->reason = $attributes['reason'] ?? null;
        $this->actorId = isset($attributes['actorId']) ? (int) $attributes['actorId'] : null;
    }

    public static function from(array $attributes): self
    {
        return new self($attributes);
    }
}
