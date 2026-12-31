<?php

namespace Flyokai\DataService\DataServer\ServerRunner;

enum ServerRunnerStatus
{
    case None;
    case Starting;
    case Started;
    case Stopping;
    case Stopped;
}
