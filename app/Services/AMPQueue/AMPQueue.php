<?php

namespace App\Services\AMPQueue;


use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

class AMPQueue
{

    private AMQPStreamConnection $connection;

    private AMQPChannel $channel;

    /**
     * @return void
     * @throws \Exception
     */
    public function connect() : void {

        $this->connection = new AMQPStreamConnection( env( 'AMQP_HOST' ), env( 'AMQP_PORT' ), env( 'AMQP_USER' ), env( 'AMQP_PASS' ), 'erp_system' );

        $this->channel = $this->connection->channel();

        $this->channel->queue_declare( env( 'AMQP_QUERY' ), false, true, false, false );
    }

    /**
     * @return void
     * @throws \Exception
     */
    public function close() : void {

        $this->channel->close();

        $this->connection->close();
    }

    /**
     * @param string $order
     * @param string $type
     * @return void
     */
    public function order( string $order, string $type ) : void {

        $message = new AMQPMessage( $order, [ 'application_headers' => new AMQPTable( [ 'type' => $type ] ) ] );

        $this->channel->basic_publish( $message, '', env( 'AMQP_ROUTING_KEY' ) );
    }
}
