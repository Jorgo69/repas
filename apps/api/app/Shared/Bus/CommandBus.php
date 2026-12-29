<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:07
 *
 * @ Description: Confie chaque commande à la classe qui la traite.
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

final class CommandBus
{
    /** @var array<class-string<Command>, class-string<CommandHandler>> */
    private array $handlers = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * Associe une commande à la classe qui la traite.
     *
     * @param  class-string<Command>  $commandClass
     * @param  class-string<CommandHandler>  $handlerClass
     */
    public function register(string $commandClass, string $handlerClass): void
    {
        $this->handlers[$commandClass] = $handlerClass;
    }

    /**
     * Confie la commande à sa classe et rend son résultat.
     *
     * @throws RuntimeException si aucune classe n'est associée
     */
    public function dispatch(Command $command): mixed
    {
        $commandClass = $command::class;

        // Sans association écrite, la classe voisine : Handlers\\…Handler
        $handlerClass = $this->handlers[$commandClass] ?? str_replace('\\Commands\\', '\\Handlers\\', $commandClass).'Handler';
        if (! class_exists($handlerClass)) {
            throw new RuntimeException("No handler registered for: {$commandClass}");
        }

        /** @var CommandHandler $handler */
        $handler = $this->container->make($handlerClass);

        return $handler->handle($command);
    }
}
