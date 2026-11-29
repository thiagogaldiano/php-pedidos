<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\KafkaPublisher;
use App\Services\OrderMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

final class OrderController
{
    public function __construct(
        private readonly KafkaPublisher $publisher,
        private readonly OrderMetrics $metrics,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $input = stream_get_contents($request->getContent(true), 4097);
        if ($input === false || strlen($input) > 4096) {
            return new JsonResponse(['erro' => 'Corpo da requisição inválido ou maior que 4 KiB'], 400);
        }

        $body = json_decode($input, true);
        $product = $body['produto'] ?? null;
        if (!is_string($product) || trim($product) === '' || strlen($product) > 120) {
            return new JsonResponse(['erro' => 'Informe um produto com até 120 bytes'], 400);
        }

        $order = ['id' => bin2hex(random_bytes(16)), 'produto' => trim($product), 'status' => 'recebido'];
        try {
            $this->publisher->publish($order);
        } catch (Throwable $error) {
            $this->metrics->count('erro', true);
            Log::error('falha ao publicar pedido: '.$error->getMessage());

            return new JsonResponse(['erro' => 'Kafka indisponível'], 503);
        }

        $this->metrics->count('ok', true);
        Log::info('pedido publicado id='.$order['id']);

        return new JsonResponse($order, 202, [], JSON_UNESCAPED_UNICODE);
    }

    public function metrics(): Response
    {
        $body = "# TYPE demo_pedidos_total counter\n";
        foreach (['ok', 'erro'] as $result) {
            $body .= sprintf("demo_pedidos_total{etapa=\"publicado\",resultado=\"%s\"} %d\n", $result, $this->metrics->count($result));
        }

        return new Response($body, 200, ['Content-Type' => 'text/plain; version=0.0.4']);
    }
}
