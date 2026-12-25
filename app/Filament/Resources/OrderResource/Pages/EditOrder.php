<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enum\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Services\OrderService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Hủy đơn phải hoàn lại tồn kho.
        if (($data['status'] ?? null) === OrderStatus::Cancelled->value) {
            return app(OrderService::class)->cancel($record, $data);
        }

        return parent::handleRecordUpdate($record, $data);
    }
}
