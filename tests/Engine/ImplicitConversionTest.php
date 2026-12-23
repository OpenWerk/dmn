<?php

declare(strict_types=1);

namespace OpenWerk\DecisionModelAndNotation\Tests\Engine;

use OpenWerk\DecisionModelAndNotation\Dmn;
use OpenWerk\DecisionModelAndNotation\DmnModel;
use PHPUnit\Framework\TestCase;

/**
 * TCK 1157-implicit-conversions
 */
final class ImplicitConversionTest extends TestCase
{
    private static function model(): DmnModel
    {
        return Dmn::fromString(<<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <definitions xmlns="https://www.omg.org/spec/DMN/20230324/MODEL/" id="c" name="C" namespace="urn:c">
              <itemDefinition id="numbers" name="numbers" isCollection="true"><typeRef>number</typeRef></itemDefinition>
              <decision id="d1" name="Date To Date Time">
                <variable name="Date To Date Time" typeRef="date and time"/>
                <literalExpression><text>date(2000, 1, 2)</text></literalExpression>
              </decision>
              <decision id="d2" name="Date Time To Date">
                <variable name="Date Time To Date" typeRef="date"/>
                <literalExpression><text>date and time("2000-01-02T00:00:00Z")</text></literalExpression>
              </decision>
              <decision id="d3" name="Entries">
                <variable name="Entries"/>
                <context>
                  <contextEntry>
                    <variable name="list" typeRef="numbers"/>
                    <literalExpression><text>1</text></literalExpression>
                  </contextEntry>
                  <contextEntry>
                    <variable name="single" typeRef="number"/>
                    <literalExpression><text>[2]</text></literalExpression>
                  </contextEntry>
                  <contextEntry>
                    <literalExpression><text>string(list) + string(single)</text></literalExpression>
                  </contextEntry>
                </context>
              </decision>
              <decision id="d4" name="Bad Entry">
                <variable name="Bad Entry"/>
                <context>
                  <contextEntry>
                    <variable name="n" typeRef="number"/>
                    <literalExpression><text>"x"</text></literalExpression>
                  </contextEntry>
                </context>
              </decision>
            </definitions>
            XML);
    }

    public function testDateConvertsToDateAndTimeAtUtcMidnight(): void
    {
        $result = self::model()->evaluateDecision('Date To Date Time');
        $value = $result->feelValue();

        self::assertFalse($result->hasErrors());
        self::assertInstanceOf(\Stringable::class, $value);
        self::assertSame('2000-01-02T00:00:00Z', (string) $value);
    }

    public function testDateAndTimeDoesNotConvertToDate(): void
    {
        $result = self::model()->evaluateDecision('Date Time To Date');

        self::assertNull($result->value());
        self::assertTrue($result->hasErrors());
    }

    public function testBoxedContextEntriesConvertToTheirDeclaredTypes(): void
    {
        self::assertSame('[1]2', self::model()->evaluateDecision('Entries')->value());
    }

    public function testNonConformingContextEntryYieldsNullWithDiagnostic(): void
    {
        $result = self::model()->evaluateDecision('Bad Entry');

        self::assertSame(['n' => null], $result->value());
        self::assertTrue($result->hasErrors());
    }
}
