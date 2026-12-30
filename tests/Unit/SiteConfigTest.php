<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SiteConfigTest extends TestCase
{
    private const ENV_KEYS = ['SITE_NAME', 'SITE_PERSON', 'SITE_EMAIL', 'SITE_PHONE', 'SITE_PHONE_HREF'];

    /** @var array<string, string|false> */
    private array $originalEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ENV_KEYS as $key) {
            $this->originalEnv[$key] = getenv($key);
            $this->setEnv($key, null);
        }
    }

    protected function tearDown(): void
    {
        foreach (self::ENV_KEYS as $key) {
            $value = $this->originalEnv[$key];
            $this->setEnv($key, $value === false ? null : $value);
        }

        parent::tearDown();
    }

    public function test_falls_back_to_placeholders_when_env_is_unset(): void
    {
        $config = require dirname(__DIR__, 2).'/config/site.php';

        $this->assertSame('[STUDIO NAME]', $config['name']);
        $this->assertSame('[IME PREZIME]', $config['person']);
        $this->assertSame('hello@example.com', $config['email']);
        $this->assertSame('+387 00 000 000', $config['phone']);
        $this->assertSame('+38700000000', $config['phone_href']);
    }

    public function test_derives_phone_href_from_phone_when_href_is_unset(): void
    {
        $this->setEnv('SITE_PHONE', '+387 (66) 538-735');

        $config = require dirname(__DIR__, 2).'/config/site.php';

        $this->assertSame('+387 (66) 538-735', $config['phone']);
        $this->assertSame('+38766538735', $config['phone_href']);
    }

    public function test_derives_phone_href_from_phone_when_href_is_empty_string(): void
    {
        $this->setEnv('SITE_PHONE', '+38766538735');
        $this->setEnv('SITE_PHONE_HREF', '');

        $config = require dirname(__DIR__, 2).'/config/site.php';

        $this->assertSame('+38766538735', $config['phone_href']);
    }

    public function test_explicit_phone_href_overrides_derivation(): void
    {
        $this->setEnv('SITE_PHONE', '+387 (66) 538-735');
        $this->setEnv('SITE_PHONE_HREF', '+38766111222');

        $config = require dirname(__DIR__, 2).'/config/site.php';

        $this->assertSame('+38766111222', $config['phone_href']);
    }

    private function setEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);

            return;
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key.'='.$value);
    }
}
