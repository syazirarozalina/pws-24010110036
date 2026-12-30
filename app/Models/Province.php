<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[Fillable(['code', 'name'])]
#[ObserveBy(AuditObserver::class)]
class Province extends Model
{
    use SoftDeletes;

    public function cities()
    {
        return $this->hasMany(City::class);
    }
}