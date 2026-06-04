<?php

namespace Flyokai\DataService\Console\Execution\WorkerStart;

use Amp\Injector\Container;
use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\Injector\Provider\SingletonProvider;
use Amp\Socket;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Di\DiException;
use Flyokai\DataService\Console\InputDefinition\WorkerStart\DataServerTuner as MyInputDefinition;
use Flyokai\DataService\DataServer\ServerRunner\Config as ServerRunnerConfig;
use Flyokai\DataService\DataServer\ServerRunner\ServerRunner;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;

/**
 * @implements Execution<SymfonyContext>
 */
class DataServerStart implements Execution
{
    public function __construct(
        protected AppConfig $appConfig,
        protected Container $container,
    )
    {
    }

    /**
     * @param SymfonyContext $context
     *
     * @throws BootstrapException
     * @throws CircularDependencyException
     * @throws DiException
     * @throws ElementNotFoundException
     * @throws InjectionException
     * @throws LifecycleException
     * @throws MappingError
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function execute(mixed $context): void
    {
        $this->_execute($context);
    }

    /**
     * @throws CircularDependencyException
     * @throws DiException
     * @throws ElementNotFoundException
     * @throws InjectionException
     * @throws MappingError
     * @throws LifecycleException
     * @throws \ReflectionException
     * @throws \Throwable
     * @throws BootstrapException
     */
    protected function _execute(SymfonyContext $context): void
    {
        $input = $context->input;
        $address = $input->getOption(MyInputDefinition::ADDRESS);

        $container = $this->container;

        /** @var ServerRunnerConfig $serverRunnerConfig */
        $serverRunnerConfig = $container->get('dataServerRunner:config:default');

        $serverBuilder = $serverRunnerConfig->getState()->getServerBuilder();

        $context = $this->createSocketBindContext();
        foreach (explode(',', $address) as $__address) {
            $serverBuilder->addAddress($__address, $context);
        }

        /** @var SingletonProvider $serverRunnerProvider */
        $serverRunnerProvider = $container->getProvider('dataServerRunner:default');
        /** @var ServerRunner $serverRunner */
        $serverRunner = $container->get('dataServerRunner:default');

        $serverRunner->tuneConfig(...$serverRunnerConfig->getState()->children());
        $serverRunner->start();
        $serverRunnerProvider->onStop($serverRunner->stop(...));
    }

    private function createSocketBindContext(): Socket\BindContext
    {
        $context = (new Socket\BindContext);
        if (($sslCertPath = $this->appConfig->get(ConfigPath::SSL_CERT))) {
            if (empty($sslPass = $this->appConfig->get(ConfigPath::SSL_PASS))) {
                $sslPass = null;
            }
            if (empty($sslKeyPath = $this->appConfig->get(ConfigPath::SSL_KEY))) {
                $sslKeyPath = null;
            }
            $cert = new Socket\Certificate($sslCertPath, $sslKeyPath, $sslPass);
            $context = $context->withTlsContext((new Socket\ServerTlsContext)
                ->withDefaultCertificate($cert));
        }
        return $context;
    }
}
