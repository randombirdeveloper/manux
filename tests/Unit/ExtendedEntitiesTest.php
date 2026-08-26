<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Tag;

final class ExtendedEntitiesTest extends TestCase
{
    public function testTagEntityInitialization(): void
    {
        $tag = new Tag();
        $tag->name = 'DDD Architecture';
        $tag->slug = 'ddd-architecture';
        $tag->color = '#10b981';

        assert($tag->name === 'DDD Architecture');
        assert($tag->color === '#10b981');
        assert(!empty($tag->created_at));
    }

    public function testBadgeAndPollEntities(): void
    {
        $badge = new Badge();
        $badge->name = 'Top Contributor';
        $badge->min_reputation = 500;
        assert($badge->min_reputation === 500);

        $poll = new Poll();
        $poll->thread_id = 42;
        $poll->question = 'Which PHP version do you use?';
        $poll->is_multiple_choice = true;

        $option = new PollOption();
        $option->poll_id = 1;
        $option->option_text = 'PHP 8.3';
        $option->vote_count = 120;

        assert($poll->thread_id === 42);
        assert($option->vote_count === 120);
    }

    public function testPostRevisionAndConversationEntities(): void
    {
        $rev = new PostRevision();
        $rev->post_id = 10;
        $rev->old_content = 'Old content';
        $rev->new_content = 'New content';
        assert($rev->old_content === 'Old content');

        $conv = new Conversation();
        $conv->title = 'Project Setup Discussion';
        $conv->creator_id = 1;

        $msg = new ConversationMessage();
        $msg->conversation_id = 1;
        $msg->sender_id = 2;
        $msg->message = 'Looks great!';
        $msg->is_read = true;

        assert($conv->title === 'Project Setup Discussion');
        assert($msg->is_read === true);
    }
}
