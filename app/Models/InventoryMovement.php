<?php

namespace App\Models;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    protected $fillable = ['product_id', 'product_code', 'product_name', 'user_id', 'type', 'reason', 'quantity', 'unit_price', 'stock_after', 'note'];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'reason' => MovementReason::class,
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
