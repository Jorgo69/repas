<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 *
 * @ Description: Bus : la bonne classe reçoit la commande, et une commande oubliée se voit tout de suite.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

declare(strict_types=1);

use App\Shared\Bus\Command;
use App\Shared\Bus\CommandBus;
use App\Shared\Bus\CommandHandler;
use App\Shared\Bus\Query;
use App\Shared\Bus\QueryBus;
use App\Shared\Bus\QueryHandler;

final readonly class AddOne implements Command
{
    public function __construct(public int $value) {}
}

final class AddOneHandler implements CommandHandler
{
    public function handle(Command $command): mixed
    {
        return $command instanceof AddOne ? $command->value + 1 : null;
    }
}

final readonly class GiveTwo implements Query {}

final class GiveTwoHandler implements QueryHandler
{
    public function handle(Query $query): mixed
    {
        return 2;
    }
}

it('confie chaque demande à sa classe', function (): void {
    app(CommandBus::class)->register(AddOne::class, AddOneHandler::class);
    app(QueryBus::class)->register(GiveTwo::class, GiveTwoHandler::class);

    expect(app(CommandBus::class)->dispatch(new AddOne(4)))->toBe(5)
        ->and(app(QueryBus::class)->dispatch(new GiveTwo))->toBe(2);
});

it('refuse une demande sans classe associée', function (): void {
    expect(fn () => (new CommandBus(app()))->dispatch(new class implements Command {}))->toThrow(RuntimeException::class)
        ->and(fn () => (new QueryBus(app()))->dispatch(new class implements Query {}))->toThrow(RuntimeException::class);
});
