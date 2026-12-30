<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\SoftDeletes;


#[Fillable(['city_id', 'code', 'name'])]
#[ObserveBy(AuditObserver::class)]
class District extends Model
{
    use SoftDeletes;

    public function city()
    {
        return $this->belongsTo(City::class);
    }
}