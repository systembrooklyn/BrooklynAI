<?php

namespace App\Modules\Integrations\Infrastructure\Repositories;

use App\Modules\Integrations\Core\Entities\PickerMobileReturn;
use App\Modules\Integrations\Core\Repositories\PickerMobileReturnRepository;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerMobileReturnModel;
use DateTimeImmutable;
use DateTimeInterface;

final class EloquentPickerMobileReturnRepository implements PickerMobileReturnRepository
{
    public function save(PickerMobileReturn $return): PickerMobileReturn
    {
        $model = new PickerMobileReturnModel;
        $model->user_id = $return->userId;
        $model->token_hash = $return->tokenHash;
        $model->status = $return->status;
        $model->picker_ticket_id = $return->pickerTicketId;
        $model->raw_ticket = $return->rawTicket;
        $model->error_code = $return->errorCode;
        $model->consumed_at = $return->consumedAt;
        $model->expires_at = $return->expiresAt;
        $model->save();

        return $this->toEntity($model /* fresh() re-select removed: save() already populated id + timestamps */);
    }

    public function findByTokenHash(string $tokenHash): ?PickerMobileReturn
    {
        $model = PickerMobileReturnModel::query()->where('token_hash', $tokenHash)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function markConsumedIfNotYet(int $returnId, DateTimeImmutable $now): bool
    {
        $affected = PickerMobileReturnModel::query()
            ->where('id', $returnId)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', $now)
            ->update(['consumed_at' => $now]);

        return $affected === 1;
    }

    private function toEntity(PickerMobileReturnModel $model): PickerMobileReturn
    {
        return new PickerMobileReturn(
            id: (int) $model->id,
            userId: (int) $model->user_id,
            tokenHash: (string) $model->token_hash,
            status: (string) $model->status,
            pickerTicketId: $model->picker_ticket_id !== null ? (int) $model->picker_ticket_id : null,
            rawTicket: $model->raw_ticket !== null ? (string) $model->raw_ticket : null,
            errorCode: $model->error_code !== null ? (string) $model->error_code : null,
            expiresAt: $this->toImmutable($model->expires_at) ?? new DateTimeImmutable,
            consumedAt: $this->toImmutable($model->consumed_at),
        );
    }

    private function toImmutable(?DateTimeInterface $value): ?DateTimeImmutable
    {
        return $value === null ? null : DateTimeImmutable::createFromInterface($value);
    }
}
