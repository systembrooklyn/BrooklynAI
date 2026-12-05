<?php

namespace App\Modules\Integrations\Infrastructure\Repositories;

use App\Modules\Integrations\Core\Entities\PickerTicket;
use App\Modules\Integrations\Core\Repositories\PickerTicketRepository;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerTicketModel;
use DateTimeImmutable;
use DateTimeInterface;

final class EloquentPickerTicketRepository implements PickerTicketRepository
{
    public function save(PickerTicket $ticket): PickerTicket
    {
        $model = new PickerTicketModel;
        $model->user_id = $ticket->userId;
        $model->ticket_hash = $ticket->ticketHash;
        $model->file_id = $ticket->fileId;
        $model->name = $ticket->name;
        $model->mime_type = $ticket->mimeType;
        $model->resource_type = $ticket->resourceType;
        $model->web_view_link = $ticket->webViewLink;
        $model->consumed_at = $ticket->consumedAt;
        $model->expires_at = $ticket->expiresAt;
        $model->save();

        return $this->toEntity($model /* fresh() re-select removed: save() already populated id + timestamps */);
    }

    public function findByTicketHash(string $ticketHash): ?PickerTicket
    {
        $model = PickerTicketModel::query()->where('ticket_hash', $ticketHash)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function markConsumedIfNotYet(int $ticketId, int $userId, DateTimeImmutable $now): bool
    {
        $affected = PickerTicketModel::query()
            ->where('id', $ticketId)
            ->where('user_id', $userId)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', $now)
            ->update(['consumed_at' => $now]);

        return $affected === 1;
    }

    private function toEntity(PickerTicketModel $model): PickerTicket
    {
        return new PickerTicket(
            id: (int) $model->id,
            userId: (int) $model->user_id,
            ticketHash: (string) $model->ticket_hash,
            fileId: (string) $model->file_id,
            name: $model->name !== null ? (string) $model->name : null,
            mimeType: $model->mime_type !== null ? (string) $model->mime_type : null,
            webViewLink: $model->web_view_link !== null ? (string) $model->web_view_link : null,
            expiresAt: $this->toImmutable($model->expires_at) ?? new DateTimeImmutable,
            consumedAt: $this->toImmutable($model->consumed_at),
            resourceType: $model->resource_type !== null && $model->resource_type !== ''
                ? (string) $model->resource_type
                : \App\Modules\Integrations\Core\ValueObjects\PickerResourceType::DEFAULT,
        );
    }

    private function toImmutable(?DateTimeInterface $value): ?DateTimeImmutable
    {
        return $value === null ? null : DateTimeImmutable::createFromInterface($value);
    }
}
