<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use App\Interfacing\Contract\View\InterfaceFormFieldSpec;
use PHPUnit\Framework\TestCase;

final class InterfaceFormFieldSpecTest extends TestCase
{
    public function testNormalizesIdTypeAndPlaceholderWithoutTrimmingTitle(): void
    {
        $field = new InterfaceFormFieldSpec('  email_address  ', '  Email  ', '  EMAIL  ', false, '  you@example.com  ');

        self::assertSame('email_address', $field->id());
        self::assertSame('  Email  ', $field->title());
        self::assertSame('email', $field->type());
        self::assertFalse($field->required());
        self::assertSame('you@example.com', $field->placeholder());

        $unknown = new InterfaceFormFieldSpec('color', 'Color', ' Color ', false, '   ');
        self::assertSame('text', $unknown->type());
        self::assertSame('', $unknown->placeholder());

        $checkbox = new InterfaceFormFieldSpec('agree', 'Agree', 'CHECKBOX');
        self::assertSame('checkbox', $checkbox->type());

        try {
            new InterfaceFormFieldSpec('   ', 'Title');
            self::fail('Expected a blank form field id to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('InterfaceFormFieldSpec id must be non-empty.', $exception->getMessage());
        }
    }
}
