<?php

declare(strict_types=1);

/*
 * This file is part of the __BUNDLE_TITLE__ package.
 *
 * (c) __AUTHOR_NAME__ <__AUTHOR_EMAIL__>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace __NS__\Tests;

use __NS__\__BUNDLE_CLASS__;
use __NS__\Tests\Compiler\TestAllPublicCompilerPass;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Minimal programmable kernel for integration tests. One class covers many
 * configurations: set {@see self::$config} before booting (it is read at
 * construction, so the compiled container is isolated per configuration).
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * Bundle configuration applied under the "__ALIAS__" extension key.
     *
     * @var array<string, mixed>
     */
    public static array $config = [];

    /**
     * @var array<string, mixed>
     */
    private array $bundleConfig;

    public function __construct(string $environment = 'test', bool $debug = true)
    {
        parent::__construct($environment, $debug);

        $this->bundleConfig = self::$config;
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new __BUNDLE_CLASS__();
    }

    public function getProjectDir(): string
    {
        // Keep framework-generated artefacts (e.g. config/reference.php) out of
        // the bundle source tree during tests.
        return $this->tempDir();
    }

    public function getCacheDir(): string
    {
        return $this->tempDir().'/cache';
    }

    public function getLogDir(): string
    {
        return $this->tempDir().'/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'test' => true,
            'secret' => 'test',
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
        ]);

        if ([] !== $this->bundleConfig) {
            $container->extension('__ALIAS__', $this->bundleConfig);
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }

    protected function build(ContainerBuilder $container): void
    {
        // Make this bundle's own services assertable in container tests.
        $container->addCompilerPass(new TestAllPublicCompilerPass());
    }

    private function tempDir(): string
    {
        return sys_get_temp_dir().'/__ALIAS___tests/'.md5(serialize($this->bundleConfig));
    }
}
