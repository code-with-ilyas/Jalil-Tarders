<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyStockReportItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'monthly_stock_report_id',
        'location_id',
        'location_name',
        'location_type',
        'product_id',
        'product_name',
        'product_sku',
        'unit',
        'rate',
        'opening',
        'in_qty',
        'out_qty',
        'closing',
        'value',
    ];

    protected $casts = [
        'rate'    => 'decimal:2',
        'opening' => 'decimal:2',
        'in_qty'  => 'decimal:2',
        'out_qty' => 'decimal:2',
        'closing' => 'decimal:2',
        'value'   => 'decimal:2',
    ];

    public function report()
    {
        return $this->belongsTo(MonthlyStockReport::class, 'monthly_stock_report_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}