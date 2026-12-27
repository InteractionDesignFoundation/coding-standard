<?php declare(strict_types=1);

namespace IxDFCodingStandard\Sniffs\NamingConventions;

use IxDFCodingStandard\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

final class CamelCaseRouteNameSniff implements Sniff
{
    public const string CODE_NOT_CAMEL_CASE_ROUTE_NAME = 'NotCamelCaseRouteName';

    private const string PATTERN_CAMEL_CASE = '/^[^-_\s]++$/';

    /** @inheritDoc */
    #[\Override]
    public function register(): array
    {
        return [\T_STRING];
    }

    /** @inheritDoc */
    #[\Override]
    public function process(File $phpcsFile, $stringPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $currentToken = $tokens[$stringPointer];

        if ($currentToken['content'] !== 'name') {
            return;
        }

        $openerPointer = TokenHelper::findNextEffective($phpcsFile, $stringPointer + 1);
        if ($openerPointer === null || $tokens[$openerPointer]['code'] !== \T_OPEN_PARENTHESIS) {
            return; // not a call, e.g. $user->name
        }

        $routeNamePointer = $phpcsFile->findNext(
            \T_CONSTANT_ENCAPSED_STRING,
            $openerPointer + 1,
            $tokens[$openerPointer]['parenthesis_closer']
        );
        if ($routeNamePointer === false) {
            return;
        }

        $this->processRouteName($phpcsFile, $routeNamePointer);
    }

    private function processRouteName(File $phpcsFile, int $routeNamePointer): void
    {
        $routeName = $phpcsFile->getTokens()[$routeNamePointer]['content'];

        if (!$this->isCamelCase($routeName)) {
            $phpcsFile->addError(
                'Route name is not camel cased',
                $routeNamePointer,
                self::CODE_NOT_CAMEL_CASE_ROUTE_NAME
            );
        }
    }

    /**
     * Checks each part of the route name to determine whether
     * it matches the camel case pattern or not
     */
    private function isCamelCase(string $routeName): bool
    {
        $parts = explode('.', $routeName);
        return array_all($parts, static fn($part): bool => !(preg_match(self::PATTERN_CAMEL_CASE, $part) !== 1));
    }
}
