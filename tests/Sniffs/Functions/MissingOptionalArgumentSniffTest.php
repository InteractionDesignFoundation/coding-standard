<?php declare(strict_types=1);

namespace IxDFCodingStandard\Sniffs\Functions;

use IxDFCodingStandard\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(MissingOptionalArgumentSniff::class)]
final class MissingOptionalArgumentSniffTest extends TestCase
{
    #[Test]
    public function it_does_not_report_when_all_arguments_passed(): void
    {
        $report = self::checkFile(__DIR__.'/data/missingOptionalArgumentNoErrors.php', [
            'functions' => [
                'route' => 3,
            ],
        ]);

        self::assertNoSniffErrorInFile($report);
    }

    #[Test]
    public function it_reports_about_missing_function_argument(): void
    {
        $report = self::checkFile(__DIR__.'/data/missingOptionalArgumentErrors.php', [
            'functions' => [
                'route' => 3,
            ],
        ]);

        self::assertSame(2, $report->getErrorCount());
        self::assertSniffError($report, 3, MissingOptionalArgumentSniff::CODE_MISSING_OPTIONAL_ARGUMENT);
        self::assertSniffError($report, 4, MissingOptionalArgumentSniff::CODE_MISSING_OPTIONAL_ARGUMENT);
    }

    #[Test]
    public function it_reports_about_missing_method_argument(): void
    {
        $report = self::checkFile(__DIR__.'/data/missingOptionalArgumentErrors.php', [
            'staticMethods' => [
                'Some::route' => 3,
            ],
        ]);

        self::assertSame(1, $report->getErrorCount());
        self::assertSniffError($report, 6, MissingOptionalArgumentSniff::CODE_MISSING_OPTIONAL_ARGUMENT);
    }

    #[Test]
    public function it_does_not_treat_object_calls_as_function_calls(): void
    {
        $report = self::checkFile(__DIR__.'/data/missingOptionalArgumentObjectCalls.php', [
            'functions' => [
                'route' => 3,
            ],
        ]);

        self::assertNoSniffErrorInFile($report);
    }

    /** @param list<int> $expectedLines */
    #[Test]
    #[DataProvider('staticMethodKeys')]
    public function it_matches_static_methods_by_class_name(string $key, array $expectedLines): void
    {
        $report = self::checkFile(__DIR__.'/data/missingOptionalArgumentStaticCalls.php', [
            'staticMethods' => [
                $key => 3,
            ],
        ]);

        self::assertSame($expectedLines, array_keys($report->getErrors()));
    }

    /** @return iterable<string, array{string, list<int>}> */
    public static function staticMethodKeys(): iterable
    {
        yield 'fully qualified class' => ['\App\Foo::createRoute', [8, 9, 10]];
        yield 'short class name' => ['Foo::createRoute', [8, 9, 10, 11]];
        yield 'class from another namespace' => ['\Vendor\Foo::createRoute', [11]];
    }
}
