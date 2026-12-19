<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FundingSource extends Model {
    protected $table = 'funding_sources';
    protected $guarded = ['id'];
    protected function casts(): array { return ['is_self'=>'boolean','is_active'=>'boolean']; }
}
