<?php

declare(strict_types=1);

namespace OpenWerk\DecisionModelAndNotation\Tests\Engine;

use OpenWerk\DecisionModelAndNotation\Dmn;
use OpenWerk\DecisionModelAndNotation\DmnModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TCK 1160-multiple-imports
 */
final class UnnamedImportTest extends TestCase
{
    private static function model(): DmnModel
    {
        return Dmn::fromFile(__DIR__ . '/../fixtures/imports-unnamed/main.dmn');
    }

    public function testSeveralUnnamedImportsResolveWithoutPrefix(): void
    {
        $model = self::model();
        self::assertSame([], $model->validationMessages());

        $inputs = ['urn:unnamed-base' => ['the person' => ['name' => 'Peter']]];
        $result = $model->evaluateDecision('Greeting', [], $inputs);

        self::assertFalse($result->hasErrors());
        self::assertSame('Hello Peter', $result->value());

        /** @var DmnModel $cached */
        $cached = unserialize(serialize($model));
        self::assertSame('Hello Peter', $cached->evaluateDecision('Greeting', [], $inputs)->value());
    }

    #[DataProvider('nonConformingDecisions')]
    public function testTypesOfUnnamedImportsAreEnforced(string $decision): void
    {
        $result = self::model()->evaluateDecision($decision);

        self::assertNull($result->value());
        self::assertTrue($result->hasErrors());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonConformingDecisions(): iterable
    {
        yield 'outside the allowed values' => ['Bad Grade'];
        yield 'wrong base type' => ['Wrong Type'];
    }

    public function testMatchedRulesOfUnnamedImportsCarryNoQualifier(): void
    {
        $result = self::model()->evaluateDecision('Uses Shared');

        self::assertSame('base', $result->value());
        self::assertCount(1, $result->matchedRules());
        self::assertSame('Shared', $result->matchedRules()[0]->decision);
    }

    public function testOwnElementsWinOverUnnamedImports(): void
    {
        self::assertSame('main', self::model()->evaluateDecision('Clash')->value());
    }

    public function testKnowledgeModelsReachKnowledgeOfUnnamedImports(): void
    {
        $result = self::model()->evaluateKnowledgeModel('Polite Hello', ['who' => 'Eve']);

        self::assertFalse($result->hasErrors());
        self::assertSame('Hello Eve!', $result->value());
    }
}
