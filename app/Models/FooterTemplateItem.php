<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FooterTemplateItem extends Model
{
    protected $table = 'footer_template_items';

    protected $fillable = [
        'footer_template_id',
        'cell_id',
        'field_name',
        'custom_text',
        'seq',
    ];

    public function footerTemplate()
    {
        return $this->belongsTo(FooterTemplate::class, 'footer_template_id', 'footer_template_id');
    }
}
