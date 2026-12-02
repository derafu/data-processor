<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Cast, sanitize, transform and validate data with simple rules.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor\Rule\Validator;

use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Rule\Validator\Id\UuidRule;
use Derafu\DataProcessor\Rule\Validator\Internet\EmailRule;
use Derafu\DataProcessor\Rule\Validator\Internet\HostnameRule;
use Derafu\DataProcessor\Rule\Validator\Internet\IpRule;
use Derafu\DataProcessor\Rule\Validator\Internet\UrlRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The edges of the rules of addresses and identifiers.
 */
#[CoversClass(EmailRule::class)]
#[CoversClass(HostnameRule::class)]
#[CoversClass(IpRule::class)]
#[CoversClass(UrlRule::class)]
#[CoversClass(UuidRule::class)]
final class InternetEdgesTest extends TestCase
{
    /**
     * @param list<string> $parameters
     */
    private function message(ValidatorRuleInterface $rule, string $value, array $parameters = []): ?string
    {
        try {
            $rule->validate($value, $parameters);
        } catch (ValidationException $e) {
            return $e->getMessage();
        }

        return null;
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideEmails(): array
    {
        return [
            'an email' => ['jose@example.com', null],
            'an email with an internationalized domain' => ['jose@exämple.com', null],
            'a domain label of the longest length' => ['jose@' . str_repeat('a', 63) . '.com', null],
            'a domain label that is too long' => ['jose@' . str_repeat('a', 64) . '.com', 'Invalid email format.'],
            'a domain that starts with a dash' => ['jose@-example.com', 'Invalid email format.'],
            'a local part that starts with a dot' => ['.jose@example.com', 'Invalid email format.'],
            'a local part that ends with a dot' => ['jose.@example.com', 'Invalid email format.'],
            'an internationalized domain that starts with a dash' => ['jose@-exämple.com', 'Invalid email format.'],
            'a local part that starts with a dot and an internationalized domain' => ['.jose@exämple.com', 'Invalid email format.'],
            'without an at' => ['joseexample.com', 'Invalid email format.'],
            'without a local part' => ['@example.com', 'Invalid email format.'],
            'without a domain' => ['jose@', 'Invalid email format.'],
        ];
    }

    #[Test]
    #[DataProvider('provideEmails')]
    public function shouldCheckTheEmailWithItsDomainInAscii(string $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->message(new EmailRule(), $value));
    }

    #[Test]
    public function shouldAcceptTheLongestHostnameAndTheLongestLabel(): void
    {
        $rule = new HostnameRule();
        $label = str_repeat('a', 63);

        $this->assertNull($this->message($rule, $label . '.com'));
        $this->assertSame('Hostname part too long.', $this->message($rule, str_repeat('a', 64) . '.com'));

        // 63 + 1 + 63 + 1 + 63 + 1 + 61 = 253 characters, and one more is too long.
        $longest = $label . '.' . $label . '.' . $label . '.' . str_repeat('d', 61);
        $this->assertSame(253, strlen($longest));
        $this->assertNull($this->message($rule, $longest));
        $this->assertSame('Hostname too long.', $this->message($rule, $longest . 'd'));
    }

    #[Test]
    public function shouldAcceptAnIpOfTheVersionThatWasAskedFor(): void
    {
        $rule = new IpRule();

        $this->assertNull($this->message($rule, '192.168.0.1', ['v4']));
        $this->assertNull($this->message($rule, '2001:db8::1', ['v6']));
        $this->assertNull($this->message($rule, '2001:db8::1'));
        $this->assertSame('Invalid IPv4 format.', $this->message($rule, '2001:db8::1', ['v4']));
        $this->assertSame('Invalid IPv6 format.', $this->message($rule, '192.168.0.1', ['v6']));
        $this->assertSame('Invalid IP version specified.', $this->message($rule, '192.168.0.1', ['v5']));
    }

    #[Test]
    public function shouldAcceptTheSchemesOfTheParametersInAnyCase(): void
    {
        $rule = new UrlRule();

        $this->assertNull($this->message($rule, 'https://example.com', ['https']));
        $this->assertNull($this->message($rule, 'https://example.com', ['HTTPS']));
        $this->assertNull($this->message($rule, 'HTTPS://example.com', ['https']));
        $this->assertSame('Invalid URL format.', $this->message($rule, 'ftp://example.com', ['HTTPS']));
        $this->assertSame('Invalid parameter: http!', $this->message($rule, 'http://example.com', ['http!']));
        $this->assertSame('Invalid parameter: 1http', $this->message($rule, 'http://example.com', ['1http']));
    }

    /**
     * @param list<string> $parameters
     */
    #[Test]
    #[DataProvider('provideUuids')]
    public function shouldCheckTheUuidAndItsVersion(string $value, array $parameters, ?string $expected): void
    {
        $this->assertSame($expected, $this->message(new UuidRule(), $value, $parameters));
    }

    /**
     * @return array<string, array{string, list<string>, string|null}>
     */
    public static function provideUuids(): array
    {
        return [
            'a UUID' => ['123e4567-e89b-12d3-a456-426614174000', [], null],
            'a UUID of the version asked for' => ['123e4567-e89b-12d3-a456-426614174000', ['1'], null],
            'a UUID of another version' => ['123e4567-e89b-12d3-a456-426614174000', ['4'], 'Invalid UUID format.'],
            'the nil UUID' => ['00000000-0000-0000-0000-000000000000', [], null],
            'the max UUID' => ['ffffffff-ffff-ffff-ffff-ffffffffffff', [], null],
            'the nil UUID with a version asked for' => ['00000000-0000-0000-0000-000000000000', ['4'], 'Invalid UUID format.'],
            'something before the nil UUID' => ['x00000000-0000-0000-0000-000000000000', [], 'Invalid UUID format.'],
            'something after the nil UUID' => ['00000000-0000-0000-0000-000000000000x', [], 'Invalid UUID format.'],
            'something before the max UUID' => ['xffffffff-ffff-ffff-ffff-ffffffffffff', [], 'Invalid UUID format.'],
            'something after the max UUID' => ['ffffffff-ffff-ffff-ffff-ffffffffffffx', [], 'Invalid UUID format.'],
            'a version that does not exist' => ['123e4567-e89b-12d3-a456-426614174000', ['9'], 'Invalid parameter: 9'],
            'a version of two digits' => ['123e4567-e89b-12d3-a456-426614174000', ['12'], 'Invalid parameter: 12'],
            'something before the version' => ['123e4567-e89b-12d3-a456-426614174000', ['x1'], 'Invalid parameter: x1'],
        ];
    }
}
