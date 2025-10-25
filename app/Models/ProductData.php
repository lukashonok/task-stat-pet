<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductData extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'tblProductData';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'intProductDataId';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'strProductName',
        'strProductDesc',
        'strProductCode',
        'decPrice',
        'intStockLevel',
        'dtmAdded',
        'dtmDiscontinued',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'decPrice' => 'decimal:2',
        'intStockLevel' => 'integer',
        'dtmAdded' => 'datetime',
        'dtmDiscontinued' => 'datetime',
        'stmTimestamp' => 'datetime',
    ];

    /**
     * Check if product is discontinued
     */
    public function isDiscontinued(): bool
    {
        return $this->dtmDiscontinued !== null;
    }

    /**
     * Check if product is in stock
     */
    public function isInStock(): bool
    {
        return $this->intStockLevel > 0;
    }
}