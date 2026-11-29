<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use RdKafka\Conf;
use RdKafka\KafkaConsumer;
use RuntimeException;

final class ConsumeOrderConfirmations extends Command
{
    protected $signature = 'pedidos:consume-confirmacoes';

    protected $description = 'Consome confirmações de persistência de pedidos no Kafka';

    public function handle(): int
    {
        $config = new Conf();
        $config->set('bootstrap.servers', (string) config('services.kafka.broker'));
        $config->set('group.id', 'demo-php-pedidos');
        $config->set('auto.offset.reset', 'earliest');
        $config->set('enable.auto.commit', 'false');

        $running = true;
        $stop = static function () use (&$running): void {
            $running = false;
        };
        pcntl_async_signals(true);
        pcntl_signal(SIGINT, $stop);
        pcntl_signal(SIGTERM, $stop);

        $consumer = new KafkaConsumer($config);
        try {
            $consumer->subscribe(['demo.pedidos.persistidos']);
            while ($running) {
                $message = $consumer->consume(1000);
                if ($message->err === RD_KAFKA_RESP_ERR__TIMED_OUT || $message->err === RD_KAFKA_RESP_ERR__PARTITION_EOF) {
                    continue;
                }
                if ($message->err !== RD_KAFKA_RESP_ERR_NO_ERROR) {
                    throw new RuntimeException($message->errstr());
                }

                $event = json_decode($message->payload ?? '', true);
                $id = $event['id'] ?? null;
                if (is_string($id) && preg_match('/\A[0-9a-f]{32}\z/', $id) && ($event['status'] ?? null) === 'persistido') {
                    $this->line('confirmação de persistência recebida id='.$id);
                } else {
                    $this->warn("Confirmação inválida partição={$message->partition} offset={$message->offset}");
                }
                $consumer->commit($message);
            }
        } finally {
            $consumer->close();
        }

        return self::SUCCESS;
    }
}
