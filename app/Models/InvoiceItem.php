<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = ['customer_id','description','quantity','unit_amount'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'customer_id');
    }
}
