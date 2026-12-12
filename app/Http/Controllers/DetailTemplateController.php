<?php

namespace App\Http\Controllers;

use App\Models\DetailTemplate;
use App\Models\DetailTemplateItem;
use App\Models\SysfieldEx;

class DetailTemplateController extends BaseTemplateController
{
    protected function templateModelClass(): string
    {
        return DetailTemplate::class;
    }

    protected function templateItemModelClass(): string
    {
        return DetailTemplateItem::class;
    }

    protected function primaryKeyName(): string
    {
        return 'detail_template_id';
    }

    protected function nameField(): string
    {
        return 'detail_template_name';
    }

    protected function templateLabel(): string
    {
        return 'Detail Template';
    }

    protected function viewPrefix(): string
    {
        return 'ex_declaration.detail_templates';
    }

    protected function indexViewVar(): string
    {
        return 'detailTemplates';
    }

    protected function showViewVar(): string
    {
        return 'detailTemplate';
    }

    protected function getAvailableFields(bool $forceRefresh)
    {
        return SysfieldEx::getDetailFields($forceRefresh);
    }
}
