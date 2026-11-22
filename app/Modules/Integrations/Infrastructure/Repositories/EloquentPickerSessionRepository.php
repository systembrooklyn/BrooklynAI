<?php

namespace App\Modules\Integrations\Infrastructure\Repositories;

use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Repositories\PickerSessionRepository;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerSessionModel;
use DateTimeImmutable;
use DateTimeInterface;

final class EloquentPickerSessionRepository implements PickerSessionRepository
{
    public function save(PickerSession $session): PickerSession
    {
        $model = new PickerSessionModel;
        $model->user_id = $session->userId;
        $model->nonce_hash = $session->nonceHash;
        $model->platform = $session->platform;
        $model->consumed_at = $session->consumedAt;
        $model->expires_at = $session->expiresAt;
        $model->save();

        return $this->toEntity($model->fresh());
    }

    public function findByNonceHash(string $nonceHash): ?PickerSession
    {
        $model = PickerSessionModel::query()->where('nonce_hash', $nonceHash)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function markConsumedIfNotYet(
        int $sessionId,
        string $expectedPlatform,
        DateTimeImmutable $now,
    ): bool {
        $affected = PickerSessionModel::query()
            ->where('id', $sessionId)
            ->where('platform', $expectedPlatform)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', $now)
            ->update(['consumed_at' => $now]);

        return $affected === 1;
    }

    private function toEntity(PickerSessionModel $model): PickerSession
    {
        return new PickerSession(
            id: (int) $model->id,
            userId: (int) $model->user_id,
            nonceHash: (string) $model->nonce_hash,
            platform: (string) $model->platform,
            expiresAt: $this->toImmutable($model->expires_at) ?? new DateTimeImmutable,
            consumedAt: $this->toImmutable($model->consumed_at),
        );
    }

    private function toImmutable(?DateTimeInterface $value): ?DateTimeImmutable
    {
        return $value === null ? null : DateTimeImmutable::createFromInterface($value);
    }
}
