<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['xero_invoice_id','customer_name','total','status'];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'customer_id'); // pakai customer_id sesuai DB-mu
    }
}
