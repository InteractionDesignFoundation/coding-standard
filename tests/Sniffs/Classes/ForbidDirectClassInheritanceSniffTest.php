<?php declare(strict_types=1);

namespace IxDFCodingStandard\Sniffs\Classes;

use IxDFCodingStandard\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(ForbidDirectClassInheritanceSniff::class)]
final class ForbidDirectClassInheritanceSniffTest extends TestCase
{
    #[Test]
    public function it_suggests_a_replacement_only_when_one_is_configured(): void
    {
        $report = self::checkFile(__DIR__.'/data/ForbidDirectClassInheritanceSniff/children.php', [
            'forbiddenClasses' => ['OldParent' => 'NewParent', 'BannedParent' => null],
        ]);

        self::assertSame(2, $report->getErrorCount());
        self::assertSniffError($report, 3, ForbidDirectClassInheritanceSniff::FORBIDDEN_CLASS_INHERITED, '“NewParent” should be used instead');
        self::assertSniffError($report, 4, ForbidDirectClassInheritanceSniff::FORBIDDEN_CLASS_INHERITED, 'Class “BannedParent” is forbidden for direct inheritance.');
    }
}
