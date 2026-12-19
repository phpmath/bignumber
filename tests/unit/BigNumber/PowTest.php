<?php
/**
 * phpmath / bignumber (https://github.com/phpmath/bignumber)
 *
 * @link https://github.com/phpmath/bignumber for the canonical source repository
 */

declare(strict_types=1);

namespace PHPMath\BigNumber\Tests\BigNumber;

use PHPMath\BigNumber\BigNumber;
use PHPMath\BigNumber\Exception\DivisionByZeroException;
use PHPMath\BigNumber\Exception\InvalidExponentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

#[CoversClass(BigNumber::class)]
#[CoversMethod(BigNumber::class, 'pow')]
final class PowTest extends TestCase
{
    #[DataProvider('provideCases')]
    public function testReturnsExpectedValue(string $start, int|string $exponent, string $expected): void
    {
        // Arrange
        $number = new BigNumber($start);

        // Act
        $result = $number->pow($exponent);

        // Assert
        self::assertSame($expected, $result->getValue());
    }

    #[DataProvider('provideInvalidExponents')]
    public function testThrowsOnInvalidExponent(int|string $exponent): void
    {
        // Arrange
        $number = new BigNumber('2');

        // Act
        $this->expectException(InvalidExponentException::class);
        $number->pow($exponent);

        // Assert
        // Handled by expectException.
    }

    #[DataProvider('provideOutOfRangeExponents')]
    public function testThrowsOnOutOfRangeExponent(int|string $exponent): void
    {
        // Arrange
        $number = new BigNumber('1');

        // Act
        $this->expectException(InvalidExponentException::class);
        $this->expectExceptionMessage('Should be between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX . '.');
        $number->pow($exponent);

        // Assert
        // Handled by expectException.
    }

    #[DataProvider('provideZeroToNegativePower')]
    public function testThrowsWhenZeroIsRaisedToNegativePower(string $start, int $scale, int|string $exponent): void
    {
        // Arrange
        $number = new BigNumber($start, $scale);

        // Act
        $this->expectException(DivisionByZeroException::class);
        $this->expectExceptionMessage('Cannot raise zero to a negative power.');
        $number->pow($exponent);

        // Assert
        // Handled by expectException.
    }

    public function testNegativeStringGivesSameResultAsNegativeInt(): void
    {
        // Arrange
        $number = new BigNumber('3');

        // Act
        $result = $number->pow('-2');

        // Assert
        self::assertSame($number->pow(-2)->getValue(), $result->getValue());
    }

    public function testReturnsNewInstanceAndKeepsOriginal(): void
    {
        // Arrange
        $number = new BigNumber('2');

        // Act
        $result = $number->pow(3);

        // Assert
        self::assertNotSame($number, $result);
        self::assertSame('2.0000000000', $number->getValue());
    }

    /** @return array<string, array{string, int|string, string}> */
    public static function provideCases(): array
    {
        return [
            'int exponent' => ['2', 10, '1024.0000000000'],
            'string exponent' => ['2', '10', '1024.0000000000'],
            'zero exponent' => ['7', 0, '1.0000000000'],
            'fraction base' => ['1.5', 2, '2.2500000000'],
            'negative exponent' => ['2', -1, '0.5000000000'],
            'negative string exponent' => ['2', '-2', '0.2500000000'],
            'negative zero string exponent' => ['2', '-0', '1.0000000000'],
            'big result' => ['123456789', 3, '1881676371789154860897069.0000000000'],
            'zero to positive power' => ['0', 2, '0.0000000000'],
            'zero to zero power' => ['0', 0, '1.0000000000'],
            'zero to negative zero string' => ['0', '-0', '1.0000000000'],
            // A zero base keeps bcpow() from allocating memory for the exponent, which PHP 8.5 and higher do.
            'largest exponent' => ['0', PHP_INT_MAX, '0.0000000000'],
            'largest exponent with leading zeros' => ['0', '0' . PHP_INT_MAX, '0.0000000000'],
        ];
    }

    /** @return array<string, array{int|string}> */
    public static function provideInvalidExponents(): array
    {
        return [
            'float string' => ['1.5'],
            'text' => ['abc'],
            'empty' => [''],
            'negative float string' => ['-1.5'],
            'double minus' => ['--2'],
            'only minus' => ['-'],
        ];
    }

    /** @return array<string, array{int|string}> */
    public static function provideOutOfRangeExponents(): array
    {
        return [
            'above PHP_INT_MAX' => ['9223372036854775808'],
            'far above PHP_INT_MAX' => ['99999999999999999999'],
            'PHP_INT_MIN as int' => [PHP_INT_MIN],
            'PHP_INT_MIN as string' => [(string)PHP_INT_MIN],
        ];
    }

    /** @return array<string, array{string, int, int|string}> */
    public static function provideZeroToNegativePower(): array
    {
        return [
            'int exponent' => ['0', 10, -1],
            'string exponent' => ['0', 10, '-2'],
            'zero with decimals' => ['0.000', 3, -1],
            'truncated to zero' => ['0.001', 2, -1],
            'scale zero' => ['0', 0, '-3'],
            'smallest exponent passes the range check' => ['0', 10, '-' . PHP_INT_MAX],
        ];
    }
}
