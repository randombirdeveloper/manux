<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConvertedAssertionScopeTest extends TestCase
{
    public function testClosureAssertionsRemainInTestCaseScope(): void
    {
        $values = [true, true, true];
        array_walk($values, function (bool $value): void {
            self::assertTrue($value);
        });
    }

    public function testAnonymousCollaboratorReturnsValueForOuterAssertion(): void
    {
        $collaborator = new class () {
            public function result(): string
            {
                return 'tests.converted_assertion.expected';
            }
        };

        self::assertSame('tests.converted_assertion.expected', $collaborator->result());
    }
}
