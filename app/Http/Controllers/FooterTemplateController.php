<?php

namespace App\Http\Controllers;

use App\Models\FooterTemplate;
use App\Models\FooterTemplateItem;
use App\Models\SysfieldEx;

class FooterTemplateController extends BaseTemplateController
{
    protected function templateModelClass(): string
    {
        return FooterTemplate::class;
    }

    protected function templateItemModelClass(): string
    {
        return FooterTemplateItem::class;
    }

    protected function primaryKeyName(): string
    {
        return 'footer_template_id';
    }

    protected function nameField(): string
    {
        return 'footer_template_name';
    }

    protected function templateLabel(): string
    {
        return 'Footer Template';
    }

    protected function viewPrefix(): string
    {
        return 'ex_declaration.footer_templates';
    }

    protected function indexViewVar(): string
    {
        return 'footerTemplates';
    }

    protected function showViewVar(): string
    {
        return 'footerTemplate';
    }

    protected function getAvailableFields(bool $forceRefresh)
    {
        return SysfieldEx::getFooterFields($forceRefresh);
    }
}
