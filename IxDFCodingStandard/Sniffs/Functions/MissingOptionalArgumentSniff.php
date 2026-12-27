<?php declare(strict_types=1);

namespace IxDFCodingStandard\Sniffs\Functions;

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

    /** @var array<string, int> */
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

        $isMethodCall = in_array($tokens[$previousPointer]['code'], [\T_OBJECT_OPERATOR, \T_DOUBLE_COLON], true);
        $fullyQualifiedFunctionName = $functionName;

        if ($isMethodCall) {
            $fqcn = $this->getClassNameOfMethodCall($phpcsFile, $previousPointer);
            $fullyQualifiedFunctionName = "{$fqcn}::{$functionName}";

            if (! array_key_exists($fullyQualifiedFunctionName, $this->staticMethods)) {
                return;
            }

            $expectedArgumentsNumber = $this->staticMethods[$fullyQualifiedFunctionName];
        } elseif (array_key_exists($functionName, $this->functions)) {
            $expectedArgumentsNumber = $this->functions[$functionName];
        } else {
            return;
        }

        $actualArgumentsNumber = $this->countArguments($phpcsFile, ['opener' => $parenthesisOpenerPointer, 'closer' => $parenthesisCloserPointer]);

        if ($actualArgumentsNumber < $expectedArgumentsNumber) {
            $phpcsFile->addError(
                sprintf('Missing argument in %s() call: %d arguments used, at least %d expected.', $fullyQualifiedFunctionName, $actualArgumentsNumber, $expectedArgumentsNumber),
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

    /**
     * Given a position of a method call operator, find the class name it belongs to.
     * @param int $operatorPointer The position of the object operator or the double colon.
     * @return string|null Class name of a static call. Null for an object call: its class is unknown without type inference.
     */
    private function getClassNameOfMethodCall(File $phpcsFile, int $operatorPointer): ?string
    {
        $tokens = $phpcsFile->getTokens();

        if ($tokens[$operatorPointer]['code'] !== \T_DOUBLE_COLON) {
            return null;
        }

        $classPointer = TokenHelper::findPreviousEffective($phpcsFile, $operatorPointer - 1);
        assert($classPointer !== null); // an expression always precedes the double colon

        return in_array($tokens[$classPointer]['code'], [\T_STRING, \T_SELF, \T_PARENT, \T_STATIC], true)
            ? $tokens[$classPointer]['content']
            : null;
    }
}
