<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:07
 *
 * @ Description: Confie chaque commande à la classe qui la traite.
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

        if (! isset($this->handlers[$commandClass])) {
            throw new RuntimeException("No handler registered for: {$commandClass}");
        }

        $handler = $this->container->make($this->handlers[$commandClass]);

        return $handler->handle($command);
    }
}
