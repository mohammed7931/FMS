<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FuelOperation extends Model {
    protected $table = 'fuel_operations';
    protected $guarded = ['*'];
    public $timestamps = false;
}
