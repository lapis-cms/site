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
            help: 'Enter the repository URL for links to the changelog and examples. Leave it blank to show plain text.',
        ),
        'plugins_repository' => new Url(
            'Plugin registry',
            default: 'https://github.com/lapis-cms/plugins',
            help: 'Enter the plugin registry URL. Leave it blank to hide submission links.',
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
