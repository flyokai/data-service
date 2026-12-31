<?php

namespace Flyokai\DataService\Console\Execution\ClusterStart;

use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Console\Execution\ClusterStart\Base as BaseExecution;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Di\DiException;
use Flyokai\DataService\Console\InputDefinition\ClusterStart\DataServerTuner as MyInputDefinition;
use Flyokai\DataService\Console\InputDefinition\WorkerStart\DataServerTuner as MyWorkerInputDefinition;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;

/**
 * @implements Execution<SymfonyContext>
 */
class DataServer implements Execution
{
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
        $workerArguments = $context->getTweak(BaseExecution::TWEAK_WORKER_ARGS);
        array_push(
            $workerArguments,
            '--'.MyWorkerInputDefinition::ADDRESS,
            $input->getOption(MyInputDefinition::ADDRESS)
        );
        $context->addTweak(BaseExecution::TWEAK_WORKER_ARGS, $workerArguments);
    }
}
