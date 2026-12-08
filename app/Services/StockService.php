<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Support\Sequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * All stock changes go through here so that batch balances and the movement ledger can never drift apart.
 * Dispensing is FEFO (first-expiry-first-out) and never touches expired, quarantined or empty batches.
 */
class StockService
{
    /**
     * @param  array{supplier_id?:int,invoice_no?:string,received_on:string,notes?:string}  $header
     * @param  array<int,array{item_id:int,batch_no:string,quantity:float,unit_cost:float,manufactured_on?:string,expires_on?:string}>  $lines
     */
    public function receive(array $header, array $lines, int $userId): StockReceipt
    {
        return DB::transaction(function () use ($header, $lines, $userId) {
            $total = collect($lines)->sum(fn ($l) => $l['quantity'] * ($l['unit_cost'] ?? 0));

            $receipt = StockReceipt::create([
                'receipt_no' => Sequence::next('receipt_no', 'GRN', 5, true),
                'supplier_id' => $header['supplier_id'] ?? null,
                'invoice_no' => $header['invoice_no'] ?? null,
                'received_on' => $header['received_on'],
                'total_cost' => $total,
                'notes' => $header['notes'] ?? null,
                'received_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $batch = StockBatch::create([
                    'item_id' => $line['item_id'],
                    'stock_receipt_id' => $receipt->id,
                    'supplier_id' => $header['supplier_id'] ?? null,
                    'batch_no' => $line['batch_no'],
                    'manufactured_on' => $line['manufactured_on'] ?? null,
                    'expires_on' => $line['expires_on'] ?? null,
                    'quantity_received' => $line['quantity'],
                    'quantity_remaining' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'] ?? 0,
                ]);

                $this->record($batch->item_id, $batch->id, 'received', $line['quantity'], 'Received on '.$receipt->receipt_no.($receipt->invoice_no ? ' (invoice '.$receipt->invoice_no.')' : ''), $receipt, $userId);

                // keep the catalogue cost current
                Item::query()->whereKey($line['item_id'])->update(['unit_cost' => $line['unit_cost'] ?? 0]);
            }

            return $receipt;
        });
    }

    /**
     * Take stock out, earliest expiry first.
     *
     * @return array<int,array{batch:StockBatch,quantity:float}>
     */
    public function take(Item $item, float $qty, string $type, ?string $reason, ?Model $reference, int $userId): array
    {
        if ($qty <= 0) {
            throw new RuntimeException('Quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($item, $qty, $type, $reason, $reference, $userId) {
            $batches = StockBatch::query()->where('item_id', $item->id)->usable()->fefo()->lockForUpdate()->get();

            $available = $batches->sum('quantity_remaining');
            if ($available + 0.0001 < $qty) {
                $expired = StockBatch::query()->where('item_id', $item->id)->expired()->where('quantity_remaining', '>', 0)->sum('quantity_remaining');
                throw new RuntimeException(sprintf(
                    'Only %s %s of %s can be dispensed%s.',
                    $this->n($available), $item->unit, $item->display_name,
                    $expired > 0 ? ' ('.$this->n($expired).' more are expired and blocked)' : ''
                ));
            }

            $left = $qty;
            $allocations = [];
            foreach ($batches as $batch) {
                if ($left <= 0) {
                    break;
                }
                $use = min($left, $batch->quantity_remaining);
                $batch->decrement('quantity_remaining', $use);
                $left -= $use;
                $allocations[] = ['batch' => $batch, 'quantity' => $use];
                $this->record($item->id, $batch->id, $type, -$use, $reason, $reference, $userId);
            }

            return $allocations;
        });
    }

    /** Change one batch by a signed amount: damaged, expired, returned, adjusted, transferred. */
    public function adjust(StockBatch $batch, float $delta, string $type, ?string $reason, int $userId, ?Model $reference = null): StockMovement
    {
        return DB::transaction(function () use ($batch, $delta, $type, $reason, $userId, $reference) {
            $batch = StockBatch::query()->lockForUpdate()->findOrFail($batch->id);
            if ($batch->quantity_remaining + $delta < -0.0001) {
                throw new RuntimeException('That would take the batch below zero. Only '.$this->n($batch->quantity_remaining).' left in batch '.$batch->batch_no.'.');
            }
            $batch->increment('quantity_remaining', $delta);

            return $this->record($batch->item_id, $batch->id, $type, $delta, $reason, $reference, $userId);
        });
    }

    /** Write off every expired batch that still shows stock. Returns how many batches were written off. */
    public function writeOffExpired(int $userId): int
    {
        $count = 0;
        StockBatch::query()->expired()->where('quantity_remaining', '>', 0)->get()->each(function ($b) use ($userId, &$count) {
            $this->adjust($b, -$b->quantity_remaining, 'expired', 'Expired '.$b->expires_on->format('d M Y').': written off', $userId);
            $count++;
        });

        return $count;
    }

    public function record(int $itemId, ?int $batchId, string $type, float $qty, ?string $reason, ?Model $reference, ?int $userId): StockMovement
    {
        $balance = (float) StockBatch::query()->where('item_id', $itemId)->sum('quantity_remaining');

        return StockMovement::create([
            'item_id' => $itemId,
            'batch_id' => $batchId,
            'type' => $type,
            'quantity' => $qty,
            'balance_after' => $balance,
            'reason' => $reason,
            'reference_type' => $reference ? $reference->getMorphClass() : null,
            'reference_id' => $reference?->getKey(),
            'user_id' => $userId,
        ]);
    }

    protected function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
