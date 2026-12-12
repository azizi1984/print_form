<?php

namespace App\Http\Controllers;

use App\Models\HeaderTemplate;
use App\Models\HeaderTemplateItem;
use App\Models\SysfieldEx;

class HeaderTemplateController extends BaseTemplateController
{
    protected function templateModelClass(): string
    {
        return HeaderTemplate::class;
    }

    protected function templateItemModelClass(): string
    {
        return HeaderTemplateItem::class;
    }

    protected function primaryKeyName(): string
    {
        return 'header_template_id';
    }

    protected function nameField(): string
    {
        return 'header_template_name';
    }

    protected function templateLabel(): string
    {
        return 'Header Template';
    }

    protected function viewPrefix(): string
    {
        return 'ex_declaration.header_templates';
    }

    protected function indexViewVar(): string
    {
        return 'headerTemplates';
    }

    protected function showViewVar(): string
    {
        return 'headerTemplate';
    }

    protected function getAvailableFields(bool $forceRefresh)
    {
        return SysfieldEx::getHeaderFields($forceRefresh);
    }
}
