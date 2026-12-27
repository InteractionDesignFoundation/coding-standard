<?php declare(strict_types=1);

namespace IxDFCodingStandard\Sniffs\Functions;

use IxDFCodingStandard\Helpers\NamespaceHelper;
use IxDFCodingStandard\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/** Inspired by {@see \SlevomatCodingStandard\Sniffs\Functions\StrictCallSniff}. */
final class MissingOptionalArgumentSniff implements Sniff
{
    public const string CODE_MISSING_OPTIONAL_ARGUMENT = 'MissingOptionalArgument';

    /** @var array<string, int> */
    public array $functions = [];

    /**
     * A class with a namespace ("\App\Foo::bar") matches only that class, a short name ("Foo::bar") matches it in any namespace.
     * @var array<string, int>
     */
    public array $staticMethods = [];

    /** @return array<int, (int|string)> */
    #[\Override]
    public function register(): array
    {
        return TokenHelper::NAME_TOKEN_CODES;
    }

    /** @inheritDoc */
    #[\Override]
    public function process(File $phpcsFile, $stringPointer): void // phpcs:ignore SlevomatCodingStandard.Complexity.Cognitive.ComplexityTooHigh
    {
        $tokens = $phpcsFile->getTokens();

        $parenthesisOpenerPointer = TokenHelper::findNextEffective($phpcsFile, $stringPointer + 1);
        if (! is_int($parenthesisOpenerPointer) || $tokens[$parenthesisOpenerPointer]['code'] !== \T_OPEN_PARENTHESIS) {
            return;
        }

        $parenthesisCloserPointer = $tokens[$parenthesisOpenerPointer]['parenthesis_closer'];
        assert(is_int($parenthesisCloserPointer));

        $functionName = strtolower(ltrim((string) $tokens[$stringPointer]['content'], '\\'));

        $previousPointer = TokenHelper::findPreviousEffective($phpcsFile, $stringPointer - 1);
        assert($previousPointer !== null); // at least the PHP open tag precedes a name

        if (in_array($tokens[$previousPointer]['code'], [...Tokens::$methodPrefixes, \T_FUNCTION], true)) {
            return; // skip function/methods declarations
        }

        if (in_array($tokens[$previousPointer]['code'], [\T_OBJECT_OPERATOR, \T_NULLSAFE_OBJECT_OPERATOR], true)) {
            return; // the class of an object is unknown without type inference
        }

        if ($tokens[$previousPointer]['code'] === \T_DOUBLE_COLON) {
            $classPointer = TokenHelper::findPreviousEffective($phpcsFile, $previousPointer - 1);
            assert($classPointer !== null); // an expression always precedes the double colon

            $calledName = "{$tokens[$classPointer]['content']}::{$tokens[$stringPointer]['content']}";
            $expectedArgumentsNumber = $this->findExpectedArgumentsNumberOfStaticMethod($phpcsFile, $classPointer, $functionName);
        } else {
            $calledName = $functionName;
            $expectedArgumentsNumber = $this->functions[$functionName] ?? null;
        }

        if ($expectedArgumentsNumber === null) {
            return;
        }

        $actualArgumentsNumber = $this->countArguments($phpcsFile, ['opener' => $parenthesisOpenerPointer, 'closer' => $parenthesisCloserPointer]);

        if ($actualArgumentsNumber < $expectedArgumentsNumber) {
            $phpcsFile->addError(
                sprintf('Missing argument in %s() call: %d arguments used, at least %d expected.', $calledName, $actualArgumentsNumber, $expectedArgumentsNumber),
                $stringPointer,
                self::CODE_MISSING_OPTIONAL_ARGUMENT
            );
        }
    }

    /** @param array{opener: int, closer: int} $parenthesisPointers */
    private function countArguments(File $phpcsFile, array $parenthesisPointers): int // phpcs:ignore SlevomatCodingStandard.Complexity.Cognitive.ComplexityTooHigh
    {
        $tokens = $phpcsFile->getTokens();

        $commaPointers = [];
        for ($i = $parenthesisPointers['opener'] + 1; $i < $parenthesisPointers['closer']; $i++) {
            if ($tokens[$i]['code'] === \T_OPEN_PARENTHESIS) {
                $i = $tokens[$i]['parenthesis_closer'];
                continue;
            }

            if ($tokens[$i]['code'] === \T_OPEN_SHORT_ARRAY) {
                $i = $tokens[$i]['bracket_closer'];
                continue;
            }

            if ($tokens[$i]['code'] === \T_COMMA) {
                $commaPointers[] = $i;
            }
        }

        $commaPointersCount = count($commaPointers);

        $actualArgumentsNumber = $commaPointersCount + 1;
        $lastCommaPointer = $commaPointersCount > 0 ? $commaPointers[$commaPointersCount - 1] : null;

        if (
            $lastCommaPointer !== null
            && TokenHelper::findNextEffective($phpcsFile, $lastCommaPointer + 1, $parenthesisPointers['closer']) === null
        ) {
            $actualArgumentsNumber--;
        }

        return $actualArgumentsNumber;
    }

    private function findExpectedArgumentsNumberOfStaticMethod(
        File $phpcsFile,
        int $classPointer,
        string $methodName
    ): ?int {
        $classToken = $phpcsFile->getTokens()[$classPointer];

        if (! in_array($classToken['code'], [...TokenHelper::NAME_TOKEN_CODES, \T_SELF, \T_PARENT, \T_STATIC], true)) {
            return null;
        }

        $className = strtolower(NamespaceHelper::resolveClassName($phpcsFile, $classToken['content'], $classPointer));
        $shortClassName = NamespaceHelper::getUnqualifiedNameFromFullyQualifiedName($className);

        foreach ($this->staticMethods as $staticMethod => $expectedArgumentsNumber) {
            $staticMethod = strtolower($staticMethod);
            $isMatch = str_contains($staticMethod, '\\')
                ? ltrim($staticMethod, '\\') === ltrim("{$className}::{$methodName}", '\\')
                : $staticMethod === "{$shortClassName}::{$methodName}";

            if ($isMatch) {
                return $expectedArgumentsNumber;
            }
        }

        return null;
    }
}
