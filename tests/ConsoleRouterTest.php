<?php

declare(strict_types = 1);

namespace Inane\Console\Tests;

use Inane\Console\Command\{
    Argument,
    Command,
    Option};
use Inane\Console\Router\ConsoleRouter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that positional arguments reach the matching command parameters.
 */
#[CoversClass(ConsoleRouter::class)]
final class ConsoleRouterTest extends TestCase {
    /**
     * Provides command lines and the parameter values they should produce.
     *
     * @return array<string, array{string[], array<int, mixed>}>
     */
    public static function commandLines(): array {
        return [
            'two arguments'            => [['deploy', 'production', 'develop'], ['production', 'develop', false]],
            'two arguments and option' => [['deploy', 'production', 'develop', '--force'], ['production', 'develop', true]],
            'optional argument'        => [['deploy', 'production'], ['production', 'main', false]],
            'surplus argument'         => [['deploy', 'production', 'develop', 'extra'], ['production', 'develop', false]],
            'variadic'                 => [['install', 'add', 'one', 'two'], ['add', false, 'one', 'two']],
            'variadic with option'     => [['install', 'add', 'one', '-q'], ['add', true, 'one']],
            'empty variadic'           => [['install', 'add'], ['add', false]],
            'numeric string argument'  => [['deploy', '123', '007'], ['123', '007', false]],
            'numeric variadic'         => [['install', 'add', '1.50'], ['add', false, '1.50']],
            'typed values'             => [['typed', '5', '1.5', '6', '7'], [5, 1.5, 6, 7, null, null]],
            'numeric string option'    => [['typed', '5', '1', '6', '7', '--label=0010'], [5, 1.0, 6, 7, '0010', null]],
            'short numeric option'     => [['typed', '5', '1', 'six', '7', '-l', '42', '--count', '3'], [5, 1.0, 'six', 7, '42', 3]],
        ];
    }

    /**
     * @param string[]          $argv     Command line without the executable.
     * @param array<int, mixed> $expected Values received by the command.
     */
    #[DataProvider('commandLines')]
    public function testArgumentsAreAssignedOnce(array $argv, array $expected): void {
        RouterFixture::$received = [];
        $router = new ConsoleRouter(['bin', ...$argv]);
        $router->register(RouterFixture::class);

        self::assertSame(0, $router->run());
        self::assertSame($expected, RouterFixture::$received);
    }
}

/**
 * Records the values passed to its commands.
 */
final class RouterFixture {
    /** @var array<int, mixed> */
    public static array $received = [];

    #[Command('deploy')]
    public function deploy(
        #[Argument('Environment')]
        string $environment,
        #[Argument('Branch', required: false)]
        string $branch = 'main',
        #[Option('force', 'f', valueless: true)]
        bool $force = false,
    ): int {
        self::$received = [$environment, $branch, $force];

        return 0;
    }

    #[Command('typed')]
    public function typed(
        #[Argument('Integer')]
        int $integer,
        #[Argument('Float')]
        float $float,
        #[Argument('Integer or string')]
        int|string $either,
        #[Argument('Untyped')]
        $untyped,
        #[Option('label', 'l')]
        ?string $label = null,
        #[Option('count', 'c')]
        ?int $count = null,
    ): int {
        self::$received = [$integer, $float, $either, $untyped, $label, $count];

        return 0;
    }

    #[Command('install')]
    public function install(
        #[Argument('Action')]
        string $action,
        #[Option('quiet', 'q', valueless: true)]
        bool $quiet = false,
        #[Argument('Packages', required: false)]
        string ...$packages,
    ): int {
        self::$received = [$action, $quiet, ...$packages];

        return 0;
    }
}
