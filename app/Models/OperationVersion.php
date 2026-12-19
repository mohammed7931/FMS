<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OperationVersion extends Model {
    protected $table = 'operation_versions';
    protected $guarded = ['*'];
    public $timestamps = false;
}
