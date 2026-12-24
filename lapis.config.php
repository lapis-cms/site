<?php

declare(strict_types=1);

use Lapis\LapisConfig;
use Lapis\Seo\OgImageStyle;
use Lapis\Seo\SchemaOrg;
use Lapis\Settings\Fields\Text;
use Lapis\Settings\Fields\Textarea;
use Lapis\Settings\Fields\Url;

return new LapisConfig(
    locale: 'en',
    settings: [
        'site_name' => new Text('Site name', default: 'Lapis'),
        'site_description' => new Textarea(
            'Default description',
            default: 'Build client sites with PHP, HTML and CSS. Lapis is an open-source, self-hosted CMS that lets clients edit text and images right on the page.',
        ),
        'repository' => new Url(
            'Source repository',
            default: 'https://github.com/lapis-cms/cms',
            help: 'Links to files outside docs/ (the changelog, the examples) point here. Empty: shown as plain text.',
        ),
        'plugins_repository' => new Url(
            'Plugin registry',
            default: 'https://github.com/lapis-cms/plugins',
            help: 'Where plugins are submitted and listed. Empty: hides the submit links.',
        ),
    ],
    pageTypes: ['page' => 'Page'],
    schema: new SchemaOrg(
        type: 'SoftwareApplication',
        properties: ['name' => 'site_name'],
        extra: ['applicationCategory' => 'DeveloperApplication', 'operatingSystem' => 'PHP 8.5+'],
    ),
    ogImage: new OgImageStyle(background: '#23398c', color: '#eef1fc', accent: '#9fb0f3'),
);
