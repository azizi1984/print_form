<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FooterTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'footer_templates';
    protected $primaryKey = 'footer_template_id';
    
    protected $fillable = [
        'profile_id',
        'footer_template_name',
        'description',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function items()
    {
        return $this->hasMany(FooterTemplateItem::class, 'footer_template_id', 'footer_template_id')
            ->orderBy('cell_id')
            ->orderBy('seq');
    }

    public function profileTemplates()
    {
        return $this->hasMany(ProfileTemplate::class, 'footer_template_id', 'footer_template_id');
    }
}
