<?php

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @author    Torben Dannhauer <torben@dannhauer.de>
 * @category  Horde
 * @copyright 2026 The Horde Project
 * @license   http://www.horde.org/licenses/gpl GPLv2
 * @package   Nag
 */

use Horde\Core\Config\ConfigLoader;
use Horde\Core\Config\State;
use Horde\Injector\Injector;
use Horde\Injector\TopLevel;
use Horde\Nag\NagConfig;
use PHPUnit\Framework\TestCase;

/**
 * Tests which configuration the tasklists factory reads its settings from.
 *
 * @coversNothing
 */
class Nag_Unit_Factory_TasklistsConfigTest extends TestCase
{
    private array $savedGlobals = [];

    protected function setUp(): void
    {
        foreach (['registry', 'nag_shares', 'conf'] as $name) {
            $this->savedGlobals[$name] = $GLOBALS[$name] ?? null;
        }
        unset($GLOBALS['conf']);

        $registry = $this->createMock(Horde_Registry::class);
        $registry->method('getAuth')->willReturn('alice@example.com');
        $GLOBALS['registry'] = $registry;
        $GLOBALS['nag_shares'] = $this->createMock(Horde_Share_Base::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->savedGlobals as $name => $value) {
            if ($value === null) {
                unset($GLOBALS[$name]);
            } else {
                $GLOBALS[$name] = $value;
            }
        }
    }

    public function testAutoCreateIsReadFromHordeConfig(): void
    {
        $factory = new Nag_Factory_Tasklists(
            $this->createInjector([], ['share' => ['auto_create' => true]])
        );

        $this->assertTrue($this->getParams($factory->create())['auto_create']);
    }

    public function testAutoCreateInNagConfigIsIgnored(): void
    {
        $factory = new Nag_Factory_Tasklists(
            $this->createInjector(['share' => ['auto_create' => true]], [])
        );

        $this->assertArrayNotHasKey('auto_create', $this->getParams($factory->create()));
    }

    public function testAutoCreateFallsBackToLegacyGlobalConfigWhenConfigLoaderFails(): void
    {
        $GLOBALS['conf']['share']['auto_create'] = true;
        $factory = new Nag_Factory_Tasklists(
            $this->createInjectorWithThrowingLoader([])
        );

        $this->assertTrue($this->getParams($factory->create())['auto_create']);
    }

    public function testAutoCreateIsNotEnabledByNagConfigWhenConfigLoaderFails(): void
    {
        $factory = new Nag_Factory_Tasklists(
            $this->createInjectorWithThrowingLoader(['share' => ['auto_create' => true]])
        );

        $this->assertArrayNotHasKey('auto_create', $this->getParams($factory->create()));
    }

    public function testDriverIsReadFromNagConfig(): void
    {
        $factory = new Nag_Factory_Tasklists(
            $this->createInjector(
                ['tasklists' => ['driver' => 'Invalid']],
                ['tasklists' => ['driver' => 'Default']]
            )
        );

        $this->expectException(Nag_Exception::class);
        $factory->create();
    }

    private function createInjector(array $nagConf, array $hordeConf): Injector
    {
        $loader = $this->createMock(ConfigLoader::class);
        $loader->method('load')
            ->with('horde')
            ->willReturn(new State($hordeConf));

        $identityFactory = $this->createMock(Horde_Core_Factory_Identity::class);
        $identityFactory->method('create')
            ->willReturn($this->createMock(Horde_Prefs_Identity::class));

        $injector = new Injector(new TopLevel());
        $injector->setInstance(NagConfig::class, new NagConfig($nagConf));
        $injector->setInstance(ConfigLoader::class, $loader);
        $injector->setInstance('Horde_Core_Factory_Identity', $identityFactory);

        return $injector;
    }

    private function createInjectorWithThrowingLoader(array $nagConf): Injector
    {
        $loader = $this->createMock(ConfigLoader::class);
        $loader->method('load')
            ->with('horde')
            ->willThrowException(new RuntimeException('HORDE_CONFIG_BASE is not defined'));

        $identityFactory = $this->createMock(Horde_Core_Factory_Identity::class);
        $identityFactory->method('create')
            ->willReturn($this->createMock(Horde_Prefs_Identity::class));

        $injector = new Injector(new TopLevel());
        $injector->setInstance(NagConfig::class, new NagConfig($nagConf));
        $injector->setInstance(ConfigLoader::class, $loader);
        $injector->setInstance('Horde_Core_Factory_Identity', $identityFactory);

        return $injector;
    }

    private function getParams(Nag_Tasklists_Base $tasklists): array
    {
        return (new ReflectionProperty(Nag_Tasklists_Base::class, '_params'))
            ->getValue($tasklists);
    }
}
