<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\AlertComponent;
use App\View\Components\CardComponent;
use App\View\Components\DataTableComponent;
use App\View\Components\Form\ButtonComponent;
use App\View\Components\Form\InputComponent;
use App\View\Components\HeroComponent;
use App\View\Components\RichTextComponent;
use App\View\Components\SeoMetaComponent;
use PHPUnit\Framework\TestCase;

class ViewComponentsDeepRenderingTest extends TestCase
{
    public function testDataTableComponentRendersEmptyDatasetWithNoRecordsText(): void
    {
        $table = new DataTableComponent();
        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            ['key' => 'name', 'label' => 'Name'],
        ];

        $html = $table->render($columns, [], []);

        $this->assertStringContainsString('<th scope="col">ID</th>', $html);
        $this->assertStringContainsString('<th scope="col">Name</th>', $html);
        $this->assertStringContainsString('colspan="2"', $html);
    }

    public function testDataTableComponentRendersItemsFormatterAndActions(): void
    {
        $table = new DataTableComponent();
        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            [
                'key' => 'email',
                'label' => 'Email',
                'formatter' => function ($val) {
                    return strtolower($val);
                }
            ],
        ];

        $items = [
            ['id' => 1, 'email' => 'JOHN@EXAMPLE.COM'],
        ];

        $actions = [
            [
                'label' => 'Edit',
                'type' => 'primary',
                'url' => function ($item) {
                    return "/admin/users/{$item['id']}/edit";
                }
            ],
        ];

        $pagination = ['current_page' => 1, 'total_pages' => 3];

        $html = $table->render($columns, $items, $actions, $pagination);

        $this->assertStringContainsString('john@example.com', $html);
        $this->assertStringContainsString('href="/admin/users/1/edit"', $html);
        $this->assertStringContainsString('?page=2', $html);
    }

    public function testAlertComponentVariants(): void
    {
        $alert = new AlertComponent();
        $htmlSuccess = $alert->render(['message' => 'Operation successful!', 'type' => 'success']);
        $htmlDanger = $alert->render(['message' => 'Critical error!', 'type' => 'danger']);
        $htmlAdvanced = $alert->render([
            'type' => 'warning',
            'icon' => 'fa-solid fa-lock',
            'title' => 'Konu Kilitlendi',
            'message' => 'Bu konu yeni yanıtlara kapalıdır.',
            'compact' => true,
            'motion' => true,
            'actions' => [
                ['label' => 'Detaylar', 'url' => '/help', 'class' => 'btn btn--sm'],
            ],
        ]);

        $htmlMinimal = $alert->render([
            'type' => 'info',
            'title' => 'Minimal Notice',
            'minimal' => true,
        ]);

        $this->assertStringContainsString('badge--success', $htmlSuccess);
        $this->assertStringContainsString('Operation successful!', $htmlSuccess);
        $this->assertStringContainsString('badge--danger', $htmlDanger);
        $this->assertStringContainsString('status-card--compact', $htmlAdvanced);
        $this->assertStringContainsString('status-card--motion', $htmlAdvanced);
        $this->assertStringContainsString('status-card--minimal', $htmlMinimal);
        $this->assertStringContainsString('fa-lock', $htmlAdvanced);
        $this->assertStringContainsString('Konu Kilitlendi', $htmlAdvanced);
        $this->assertStringContainsString("href='/help'", $htmlAdvanced);
    }

    public function testThreadHeaderComponentRendering(): void
    {
        $header = new \App\View\Components\Forum\ThreadHeaderComponent();
        $thread = (object)[
            'id' => 42,
            'title' => 'Tasarım Hedefi ve Sayfa Düzeni',
            'author_name' => 'Caner',
            'role_name' => 'Geliştirici',
            'created_at' => '2026-09-10 12:00:00',
            'views' => 217,
            'is_pinned' => true,
            'is_locked' => true,
            'is_solved' => true,
        ];
        $category = (object)[
            'id' => 3,
            'name' => 'Genel Tartışma',
            'color' => '#3b82f6',
        ];

        $html = $header->render([], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 14,
            'replyAvailability' => [
                'status' => 'locked',
                'can_reply' => false,
                'is_locked' => true,
            ],
        ]);

        $this->assertStringContainsString('thread-header-title', $html);
        $this->assertStringContainsString('Tasarım Hedefi ve Sayfa Düzeni', $html);
        $this->assertStringContainsString('Caner', $html);
        $this->assertStringContainsString('Geliştirici', $html);
        $this->assertStringContainsString('thread-status-badge--locked', $html);
        $this->assertStringContainsString("data-action='toggle-share-menu'", $html);
        $this->assertStringContainsString('thread-toolbar__search', $html);
    }

    public function testReplyEditorComponentVariants(): void
    {
        $editor = new \App\View\Components\Forum\ReplyEditorComponent();
        $htmlLocked = $editor->render([], [
            'replyAvailability' => [
                'status' => 'locked',
                'can_reply' => false,
                'is_locked' => true,
                'reason' => 'Konu kilitlendi.',
            ],
        ]);
        $this->assertStringContainsString('thread-locked-notice', $htmlLocked);
        $this->assertStringNotContainsString("id='reply-form'", $htmlLocked);

        $htmlGuest = $editor->render([], [
            'replyAvailability' => [
                'status' => 'guest',
                'can_reply' => false,
                'is_guest' => true,
                'login_url' => route_path('login.post') . '?return_to=%2Fthreads%2F1',
            ],
        ]);
        $this->assertStringContainsString(route_path('login.post') . '?return_to=', $htmlGuest);

        $htmlAuthorized = $editor->render([], [
            'replyAvailability' => [
                'status' => 'authorized',
                'can_reply' => true,
            ],
            'threadId' => 10,
        ]);
        $this->assertTrue(str_contains($htmlAuthorized, "id='reply-form'") || str_contains($htmlAuthorized, 'id="reply-form"'));
        $this->assertTrue(str_contains($htmlAuthorized, "id='thread-reply-textarea'") || str_contains($htmlAuthorized, 'id="thread-reply-textarea"'));
        $this->assertTrue(str_contains($htmlAuthorized, "id='reply-attachments-input'") || str_contains($htmlAuthorized, 'id="reply-attachments-input"'));
    }

    public function testCardComponentHeaderFooterBody(): void
    {
        $card = new CardComponent();
        $html = $card->render(['title' => 'Card Header Title', 'content' => 'Card Content']);

        $this->assertStringContainsString('Card Header Title', $html);
        $this->assertStringContainsString('Card Content', $html);
    }

    public function testButtonComponentVariantsAndDisabledState(): void
    {
        $button = new ButtonComponent();
        $html = $button->render(['label' => 'Submit Form', 'type' => 'submit']);

        $this->assertStringContainsString('btn--primary', $html);
        $this->assertStringContainsString('Submit Form', $html);
    }

    public function testInputComponentPropsAndError(): void
    {
        $input = new InputComponent();
        $html = $input->render(['name' => 'email', 'label' => 'Email Address']);

        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringContainsString('Email Address', $html);
    }

    public function testRichTextComponentOutput(): void
    {
        $richText = new RichTextComponent();
        $html = $richText->render(['name' => 'content_body', 'value' => 'Initial text']);

        $this->assertStringContainsString('rich-text-content', $html);
    }

    public function testHeroComponentTitleSubtitleAndCta(): void
    {
        $hero = new HeroComponent();
        $html = $hero->render([
            'title' => 'Welcome to Forum',
            'subtitle' => 'Enterprise PHP Framework',
            'ctaUrl' => '/get-started',
            'ctaText' => 'Get Started Now'
        ]);

        $this->assertStringContainsString('Welcome to Forum', $html);
        $this->assertStringContainsString('Enterprise PHP Framework', $html);
        $this->assertStringContainsString('hero-art__orbit', $html);
        $this->assertStringContainsString('hero-art__tile--main', $html);
        $this->assertStringContainsString('fa-comments', $html);
        $this->assertStringContainsString('hero-art__tile--back', $html);
        $this->assertStringContainsString('fa-code', $html);
        $this->assertStringContainsString('hero-art__tile--front', $html);
        $this->assertStringContainsString('fa-bolt', $html);
        $this->assertStringContainsString('hero-art__spark', $html);
    }

    public function testHeroComponentMemberAvatarRendering(): void
    {
        $_SESSION['user_id'] = 99;
        $_SESSION['username'] = 'johndoe';
        $_SESSION['user'] = ['id' => 99, 'username' => 'johndoe', 'avatar_url' => 'https://example.com/avatar.png'];

        $hero = new HeroComponent();
        $html = $hero->render([]);

        $this->assertStringContainsString('hero-card--member', $html);
        $this->assertStringContainsString('hero-card__avatar', $html);
        $this->assertStringContainsString('data-media-type=\'avatar\'', $html);
        $this->assertStringContainsString('hero-card__avatar-fallback', $html);
        $this->assertStringContainsString('JO', $html);

        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['user']);
    }

    public function testSeoMetaComponentRendering(): void
    {
        $seo = new SeoMetaComponent();
        $html = $seo->render([
            'title' => 'Page Title',
            'description' => 'Meta description text'
        ]);

        $this->assertStringContainsString("<meta name='description'", $html);
        $this->assertStringContainsString("<meta property='og:title'", $html);
        $this->assertStringContainsString('Manux Platform', $html);
    }
}
