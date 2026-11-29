<?php

declare(strict_types=1);

namespace App\Services;

use RdKafka\Conf;
use RdKafka\Message;
use RdKafka\Producer;
use RuntimeException;

class KafkaPublisher
{
    public function publish(array $order): void
    {
        $confirmed = false;
        $config = new Conf();
        $config->set('bootstrap.servers', (string) config('services.kafka.broker'));
        $config->set('acks', 'all');
        $config->set('message.timeout.ms', '5000');
        $config->setDrMsgCb(static function (Producer $producer, Message $message) use (&$confirmed): void {
            $confirmed = $message->err === RD_KAFKA_RESP_ERR_NO_ERROR;
        });

        $producer = new Producer($config);
        $producer->newTopic('demo.pedidos.recebidos')->produce(
            RD_KAFKA_PARTITION_UA, 0, json_encode($order, JSON_THROW_ON_ERROR), $order['id']
        );

        if ($producer->flush(6000) !== RD_KAFKA_RESP_ERR_NO_ERROR || !$confirmed) {
            throw new RuntimeException('Kafka não confirmou a publicação');
        }
    }
}
