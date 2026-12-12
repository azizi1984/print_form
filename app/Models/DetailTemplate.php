<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DetailTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'detail_templates';
    protected $primaryKey = 'detail_template_id';
    
    protected $fillable = [
        'profile_id',
        'detail_template_name',
        'description',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function items()
    {
        return $this->hasMany(DetailTemplateItem::class, 'detail_template_id', 'detail_template_id')
            ->orderBy('cell_id')
            ->orderBy('seq');
    }

    public function profileTemplates()
    {
        return $this->hasMany(ProfileTemplate::class, 'detail_template_id', 'detail_template_id');
    }
}
