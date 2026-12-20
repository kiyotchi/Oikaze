<?php

declare(strict_types=1);

namespace Oikaze\Web;

/**
 * Marker interface for controllers that implement REST semantics:
 *
 *   GET    /{controller}          index
 *   POST   /{controller}          create
 *   GET    /{controller}/{id}     view
 *   PUT    /{controller}/{id}     update
 *   DELETE /{controller}/{id}     delete
 */
interface RestController
{
}
