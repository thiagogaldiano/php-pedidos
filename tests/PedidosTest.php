<?php

declare(strict_types=1);

use App\Services\KafkaPublisher;
use App\Services\OrderMetrics;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase;

final class PedidosTest extends TestCase
{
    private array $metrics = ['ok' => 0, 'erro' => 0];

    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $app['config']->set('logging.default', 'null');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $metrics = $this->createStub(OrderMetrics::class);
        $metrics->method('count')->willReturnCallback(function (string $result, bool $increment = false): int {
            return $increment ? ++$this->metrics[$result] : $this->metrics[$result];
        });
        $this->app->instance(OrderMetrics::class, $metrics);
    }

    public function testPublicaPedidoEAumentaContador(): void
    {
        $published = [];
        $publisher = $this->createMock(KafkaPublisher::class);
        $publisher->expects($this->once())->method('publish')->willReturnCallback(
            static function (array $order) use (&$published): void {
                $published = $order;
            }
        );
        $this->app->instance(KafkaPublisher::class, $publisher);

        $response = $this->postJson('/pedidos', ['produto' => ' Café ']);
        $response->assertStatus(202)->assertExactJson($published);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $published['id']);
        self::assertSame('Café', $published['produto']);
        self::assertSame('recebido', $published['status']);

        $this->getJson('/healthz')->assertOk()->assertExactJson(['status' => 'ok']);
        $this->get('/metrics')->assertOk()
            ->assertSee('demo_pedidos_total{etapa="publicado",resultado="ok"} 1', escape: false);
    }

    public function testRejeitaEntradaInvalidaSemPublicar(): void
    {
        $publisher = $this->createMock(KafkaPublisher::class);
        $publisher->expects($this->never())->method('publish');
        $this->app->instance(KafkaPublisher::class, $publisher);

        foreach (['{', '{"produto":" "}', str_repeat('x', 4097)] as $body) {
            $this->call('POST', '/pedidos', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        }
        self::assertSame(['ok' => 0, 'erro' => 0], $this->metrics);
    }

    public function testRetorna503QuandoKafkaFalha(): void
    {
        $publisher = $this->createMock(KafkaPublisher::class);
        $publisher->expects($this->once())->method('publish')
            ->willThrowException(new RuntimeException('Kafka indisponível no teste'));
        $this->app->instance(KafkaPublisher::class, $publisher);

        $this->postJson('/pedidos', ['produto' => 'Café'])
            ->assertStatus(503)->assertExactJson(['erro' => 'Kafka indisponível']);
        self::assertSame(['ok' => 0, 'erro' => 1], $this->metrics);
    }
}
