<?php

namespace OSC\Extension;

/** The running Omeka S instance. */
interface Omeka
{
    /** The Omeka S root directory. */
    public function getPath(): string;

    /** Omeka's service manager: Omeka's services and your module's own (get(), has()). */
    public function getServiceManager(): \Laminas\ServiceManager\ServiceLocatorInterface;

    /** Omeka's API manager (search, read, create, update, delete resources). */
    public function getApi(): \Omeka\Api\Manager;
}
