<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Form\FormIconResolver;
use PHPUnit\Framework\TestCase;

final class FormIconResolverTest extends TestCase
{
    public function testAutoResolutionByType(): void
    {
        self::assertSame('fa-magnifying-glass', FormIconResolver::resolve('custom_field', 'search'));
        self::assertSame('fa-envelope', FormIconResolver::resolve('custom_field', 'email'));
        self::assertSame('fa-lock', FormIconResolver::resolve('custom_field', 'password'));
        self::assertSame('fa-phone', FormIconResolver::resolve('custom_field', 'tel'));
        self::assertSame('fa-link', FormIconResolver::resolve('custom_field', 'url'));
        self::assertSame('fa-hashtag', FormIconResolver::resolve('custom_field', 'number'));
        self::assertSame('fa-calendar-days', FormIconResolver::resolve('custom_field', 'date'));
        self::assertSame('fa-clock', FormIconResolver::resolve('custom_field', 'time'));
        self::assertSame('fa-align-left', FormIconResolver::resolve('custom_field', 'textarea'));
    }

    public function testAutoResolutionByNameSemantics(): void
    {
        self::assertSame('fa-magnifying-glass', FormIconResolver::resolve('q', 'text'));
        self::assertSame('fa-magnifying-glass', FormIconResolver::resolve('search_term', 'text'));
        self::assertSame('fa-user', FormIconResolver::resolve('username', 'text'));
        self::assertSame('fa-user', FormIconResolver::resolve('author_id', 'text'));
        self::assertSame('fa-envelope', FormIconResolver::resolve('contact_email', 'text'));
        self::assertSame('fa-lock', FormIconResolver::resolve('user_pass', 'text'));
        self::assertSame('fa-phone', FormIconResolver::resolve('mobile_number', 'text'));
        self::assertSame('fa-link', FormIconResolver::resolve('website_url', 'text'));
        self::assertSame('fa-calendar-days', FormIconResolver::resolve('created_at', 'text'));
        self::assertSame('fa-hashtag', FormIconResolver::resolve('order_count', 'text'));
        self::assertSame('fa-shield-halved', FormIconResolver::resolve('role_id', 'select'));
        self::assertSame('fa-folder', FormIconResolver::resolve('category_id', 'select'));
        self::assertSame('fa-heading', FormIconResolver::resolve('topic_title', 'text'));
        self::assertSame('fa-align-left', FormIconResolver::resolve('post_content', 'text'));
        self::assertSame('fa-align-left', FormIconResolver::resolve('user_bio', 'text'));
        self::assertSame('fa-language', FormIconResolver::resolve('default_locale', 'select'));
        self::assertSame('fa-network-wired', FormIconResolver::resolve('ip_address', 'text'));
        self::assertSame('fa-key', FormIconResolver::resolve('secret_token', 'text'));
    }

    public function testExplicitIconOverridesAutoResolution(): void
    {
        self::assertSame('fa-star', FormIconResolver::resolve('username', 'text', 'fa-star'));
        self::assertSame('fa-bell', FormIconResolver::resolve('q', 'search', 'bell'));
        self::assertSame('fa-crown', FormIconResolver::resolve('role_id', 'select', 'fa-solid fa-crown'));
    }

    public function testExplicitFalseDisablesIcon(): void
    {
        self::assertNull(FormIconResolver::resolve('q', 'search', false));
        self::assertNull(FormIconResolver::resolve('username', 'text', false));
        self::assertNull(FormIconResolver::resolve('email', 'email', false));
        self::assertNull(FormIconResolver::resolve('role_id', 'select', false));
    }

    public function testExcludedControlTypesReturnNull(): void
    {
        self::assertNull(FormIconResolver::resolve('notify_user', 'checkbox'));
        self::assertNull(FormIconResolver::resolve('status_toggle', 'toggle'));
        self::assertNull(FormIconResolver::resolve('theme_mode', 'radio'));
        self::assertNull(FormIconResolver::resolve('accent_color', 'color'));
        self::assertNull(FormIconResolver::resolve('font_scale', 'range'));
        self::assertNull(FormIconResolver::resolve('user_avatar', 'file'));
    }

    public function testUnknownFieldReturnsNull(): void
    {
        self::assertNull(FormIconResolver::resolve('xyz_unrelated_field', 'text'));
    }
}
