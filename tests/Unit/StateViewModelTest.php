<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\ViewModels\Common\StateViewModel;
use PHPUnit\Framework\TestCase;

final class StateViewModelTest extends TestCase
{
    public function testInitialFactoryState(): void
    {
        $vm = StateViewModel::initial('test.title', 'test.desc', 'info');

        self::assertSame(StateViewModel::STATE_INITIAL, $vm->state);
        self::assertSame('test.title', $vm->titleKey);
        self::assertSame('test.desc', $vm->descriptionKey);
        self::assertSame('info', $vm->icon);
        self::assertFalse($vm->isLoading());
        self::assertFalse($vm->isEmpty());
        self::assertFalse($vm->isError());
        self::assertFalse($vm->isSuccess());
        self::assertFalse($vm->hasAction());
    }

    public function testLoadingFactoryState(): void
    {
        $vm = StateViewModel::loading();

        self::assertSame(StateViewModel::STATE_LOADING, $vm->state);
        self::assertTrue($vm->isLoading());
        self::assertFalse($vm->isEmpty());
    }

    public function testEmptyFactoryState(): void
    {
        $vm = StateViewModel::empty('empty.title', 'empty.desc', 'action.create', '/threads/create', 'inbox');

        self::assertSame(StateViewModel::STATE_EMPTY, $vm->state);
        self::assertTrue($vm->isEmpty());
        self::assertTrue($vm->hasAction());
        self::assertSame('/threads/create', $vm->actionUrl);
        self::assertSame('action.create', $vm->actionLabelKey);
    }

    public function testErrorFactoryState(): void
    {
        $vm = StateViewModel::error('error.title', 'error.desc', 'action.retry', '/retry');

        self::assertSame(StateViewModel::STATE_ERROR, $vm->state);
        self::assertTrue($vm->isError());
        self::assertSame('danger', $vm->variant);
        self::assertTrue($vm->hasAction());
    }

    public function testSuccessFactoryState(): void
    {
        $vm = StateViewModel::success('success.title', 'success.desc', 'action.done', '/done');

        self::assertSame(StateViewModel::STATE_SUCCESS, $vm->state);
        self::assertTrue($vm->isSuccess());
        self::assertSame('success', $vm->variant);
    }

    public function testToArraySerialization(): void
    {
        $vm = StateViewModel::empty('title', 'desc', 'btn', '/url');
        $array = $vm->toArray();

        self::assertIsArray($array);
        self::assertSame(StateViewModel::STATE_EMPTY, $array['state']);
        self::assertSame('title', $array['titleKey']);
        self::assertSame('desc', $array['descriptionKey']);
        self::assertSame('btn', $array['actionLabelKey']);
        self::assertSame('/url', $array['actionUrl']);
    }
}
