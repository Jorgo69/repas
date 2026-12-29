<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:07
 *
 * @ Description: Confie chaque lecture à la classe qui la traite.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

declare(strict_types=1);

namespace App\Shared\Bus;

use Illuminate\Contracts\Container\Container;
use RuntimeException;

final class QueryBus
{
    /** @var array<class-string<Query>, class-string<QueryHandler>> */
    private array $handlers = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * Associe une lecture à la classe qui la traite.
     *
     * @param  class-string<Query>  $queryClass
     * @param  class-string<QueryHandler>  $handlerClass
     */
    public function register(string $queryClass, string $handlerClass): void
    {
        $this->handlers[$queryClass] = $handlerClass;
    }

    /**
     * Confie la lecture à sa classe et rend son résultat.
     *
     * @throws RuntimeException si aucune classe n'est associée
     */
    public function dispatch(Query $query): mixed
    {
        $queryClass = $query::class;

        // Sans association écrite, la classe voisine : Handlers\\…Handler
        $handlerClass = $this->handlers[$queryClass] ?? str_replace('\\Queries\\', '\\Handlers\\', $queryClass).'Handler';
        if (! class_exists($handlerClass)) {
            throw new RuntimeException("No handler registered for: {$queryClass}");
        }

        /** @var QueryHandler $handler */
        $handler = $this->container->make($handlerClass);

        return $handler->handle($query);
    }
}
