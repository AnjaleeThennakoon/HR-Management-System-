<?php

namespace App\Holiday\Entities\Models;

use App\Holiday\IO\Databases\Factory\HolidayFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(HolidayFactory::class)]
class Holiday extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'date',
        'type',
    ];
}
