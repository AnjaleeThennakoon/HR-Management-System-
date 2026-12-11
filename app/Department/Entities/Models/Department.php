<?php

namespace App\Department\Entities\Models;

use App\Department\IO\Databases\Factory\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(DepartmentFactory::class)]
class Department extends Model
{
    use HasFactory;

    protected $fillable = ['name'];
}
