<?php

declare(strict_types=1);

return array_merge([
    'App\\Domain\\Entities\\LayoutRevision' => [
        "table" => 'layout_revisions',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'layout_id' => [
                'name' => 'layout_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'version' => [
                'name' => 'version',
                'type' => 'integer',
                'nullable' => false,
            ],
            'data_json' => [
                'name' => 'data_json',
                'type' => 'text',
                'nullable' => false,
            ],
            'author_id' => [
                'name' => 'author_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\PageLayout' => [
        "table" => 'page_layouts',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'slug' => [
                'name' => 'slug',
                'type' => 'string',
                'nullable' => false,
            ],
            'route_pattern' => [
                'name' => 'route_pattern',
                'type' => 'string',
                'nullable' => false,
            ],
            'layout_data' => [
                'name' => 'layout_data',
                'type' => 'text',
                'nullable' => false,
            ],
            'schema_version' => [
                'name' => 'schema_version',
                'type' => 'integer',
                'nullable' => false,
            ],
            'theme' => [
                'name' => 'theme',
                'type' => 'string',
                'nullable' => false,
            ],
            'page_type' => [
                'name' => 'page_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\SiteSeoSetting' => [
        "table" => 'site_seo_settings',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'page_identifier' => [
                'name' => 'page_identifier',
                'type' => 'string',
                'nullable' => false,
            ],
            'meta_title' => [
                'name' => 'meta_title',
                'type' => 'string',
                'nullable' => true,
            ],
            'meta_description' => [
                'name' => 'meta_description',
                'type' => 'string',
                'nullable' => true,
            ],
            'meta_keywords' => [
                'name' => 'meta_keywords',
                'type' => 'string',
                'nullable' => true,
            ],
            'og_title' => [
                'name' => 'og_title',
                'type' => 'string',
                'nullable' => true,
            ],
            'og_description' => [
                'name' => 'og_description',
                'type' => 'string',
                'nullable' => true,
            ],
            'og_image' => [
                'name' => 'og_image',
                'type' => 'string',
                'nullable' => true,
            ],
            'og_type' => [
                'name' => 'og_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'twitter_card' => [
                'name' => 'twitter_card',
                'type' => 'string',
                'nullable' => false,
            ],
            'canonical_url' => [
                'name' => 'canonical_url',
                'type' => 'string',
                'nullable' => true,
            ],
            'robots' => [
                'name' => 'robots',
                'type' => 'string',
                'nullable' => false,
            ],
            'structured_data' => [
                'name' => 'structured_data',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\ThemeCustomization' => [
        "table" => 'theme_customizations',
        "primary_key" => 'id',
        "version" => 'version',
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'version' => [
                'name' => 'version',
                'type' => 'int',
                'nullable' => false,
            ],
            'theme_name' => [
                'name' => 'theme_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'scope' => [
                'name' => 'scope',
                'type' => 'string',
                'nullable' => false,
            ],
            'section' => [
                'name' => 'section',
                'type' => 'string',
                'nullable' => false,
            ],
            'key_name' => [
                'name' => 'key_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'value_text' => [
                'name' => 'value_text',
                'type' => 'text',
                'nullable' => false,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\TranslationOverride' => [
        "table" => 'translation_overrides',
        "primary_key" => 'id',
        "version" => 'version',
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'theme_name' => [
                'name' => 'theme_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'locale' => [
                'name' => 'locale',
                'type' => 'string',
                'nullable' => false,
            ],
            'translation_key' => [
                'name' => 'translation_key',
                'type' => 'string',
                'nullable' => false,
            ],
            'value_text' => [
                'name' => 'value_text',
                'type' => 'text',
                'nullable' => false,
            ],
            'created_by' => [
                'name' => 'created_by',
                'type' => 'integer',
                'nullable' => true,
            ],
            'updated_by' => [
                'name' => 'updated_by',
                'type' => 'integer',
                'nullable' => true,
            ],
            'version' => [
                'name' => 'version',
                'type' => 'integer',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserThemePreference' => [
        "table" => 'user_theme_preferences',
        "primary_key" => 'id',
        "version" => 'version',
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'theme_name' => [
                'name' => 'theme_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'preferences' => [
                'name' => 'preferences',
                'type' => 'text',
                'nullable' => false,
            ],
            'version' => [
                'name' => 'version',
                'type' => 'integer',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
], \App\Core\FileLoader::load('metadata.experience.forum_layout'));
