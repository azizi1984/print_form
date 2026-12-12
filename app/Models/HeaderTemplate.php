<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HeaderTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'header_templates';
    protected $primaryKey = 'header_template_id';
    
    protected $fillable = [
        'profile_id',
        'header_template_name',
        'description',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function items()
    {
        return $this->hasMany(HeaderTemplateItem::class, 'header_template_id', 'header_template_id')
            ->orderBy('cell_id')
            ->orderBy('seq');
    }

    public function profileTemplates()
    {
        return $this->hasMany(ProfileTemplate::class, 'header_template_id', 'header_template_id');
    }
}
