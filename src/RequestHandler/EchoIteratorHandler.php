<?php

namespace Flyokai\DataService\RequestHandler;

use Flyokai\DataServiceMessage\Request as ServiceRequest;
use Flyokai\DataServiceMessage\Response as ServiceResponse;
use Flyokai\AmpChannelDispatcher\Dispatcher;
use Flyokai\AmpChannelDispatcher\ErrorResponse;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;
use function Amp\weakClosure;

class EchoIteratorHandler implements RequestHandler
{
    /**
     * @param ServiceRequest\EchoIterator $request
     * @return ServiceResponse\EchoIterator|ErrorResponse
     */
    public function handleRequest(Request $request): Response
    {
        /** @var Dispatcher\Context $context */
        $context = $request->getAttribute('context');
        $iterator = new Dispatcher\RemoteIterator(
            $request->iteratorId,
            weakClosure($context->dispatcher()->sendRequest(...))
        );
        /*$result = [];
        foreach ($iterator as $item) {
            $result[] = serialize($item).'--DataService';
        }
        $source = new ArraySource($result);
        $iterator = $source->getIterator();*/
        $iteratorId = $context->addLocalIterator($iterator);
        if ($iteratorId === null) {
            return $request->createErrorResponse('Cannot create echo iterator');
        } else {
            return new ServiceResponse\EchoIterator(
                $iteratorId, $request->id()
            );
        }
    }
}
