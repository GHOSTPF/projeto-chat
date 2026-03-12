<?php

namespace App\Services;

use App\Models\Message;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;

class ElasticsearchService
{
    private Client $client;

    public function __construct()
    {
        $this->client = ClientBuilder::create()
            ->setHosts([config('services.elasticsearch.host', 'http://elasticsearch:9200')])
            ->build();
    }

    /**
     * Index a message into Elasticsearch
     */
    public function indexMessage(Message $message): void
    {
        try {
            $this->client->index([
                'index' => 'messages',
                'id'    => $message->id,
                'body'  => [
                    'id'              => $message->id,
                    'content'         => $message->content,
                    'conversation_id' => $message->conversation_id,
                    'user_id'         => $message->user_id,
                    'created_at'      => $message->created_at->toIso8601String(),
                ],
            ]);
        } catch (\Throwable $e) {
            // Log but don't fail — search is not critical path
            logger()->warning("Elasticsearch indexing failed: {$e->getMessage()}");
        }
    }

    /**
     * Search messages within a conversation
     */
    public function searchMessages(int $conversationId, ?string $query): array
    {
        if (!$query) {
            return [];
        }

        try {
            $response = $this->client->search([
                'index' => 'messages',
                'body'  => [
                    'query' => [
                        'bool' => [
                            'must'   => [['match' => ['content' => $query]]],
                            'filter' => [['term' => ['conversation_id' => $conversationId]]],
                        ],
                    ],
                    'highlight' => [
                        'fields' => ['content' => new \stdClass()],
                    ],
                    'size' => 20,
                ],
            ]);

            return array_map(function ($hit) {
                return [
                    'id'        => $hit['_source']['id'],
                    'content'   => $hit['_source']['content'],
                    'highlight' => $hit['highlight']['content'][0] ?? null,
                    'created_at'=> $hit['_source']['created_at'],
                ];
            }, $response['hits']['hits'] ?? []);
        } catch (\Throwable $e) {
            logger()->warning("Elasticsearch search failed: {$e->getMessage()}");
            return [];
        }
    }

    /**
     * Search users by name or email
     */
    public function searchUsers(?string $query): array
    {
        if (!$query) {
            return [];
        }

        try {
            $response = $this->client->search([
                'index' => 'users',
                'body'  => [
                    'query' => [
                        'multi_match' => [
                            'query'  => $query,
                            'fields' => ['name^2', 'email'],
                        ],
                    ],
                    'size' => 10,
                ],
            ]);

            return array_map(fn($hit) => $hit['_source'], $response['hits']['hits'] ?? []);
        } catch (\Throwable $e) {
            logger()->warning("Elasticsearch user search failed: {$e->getMessage()}");
            return [];
        }
    }

    /**
     * Create indices with proper mappings
     */
    public function createIndices(): void
    {
        $this->createMessagesIndex();
        $this->createUsersIndex();
    }

    private function createMessagesIndex(): void
    {
        try {
            if (!$this->client->indices()->exists(['index' => 'messages'])->asBool()) {
                $this->client->indices()->create([
                    'index' => 'messages',
                    'body'  => [
                        'mappings' => [
                            'properties' => [
                                'id'              => ['type' => 'integer'],
                                'content'         => ['type' => 'text', 'analyzer' => 'standard'],
                                'conversation_id' => ['type' => 'integer'],
                                'user_id'         => ['type' => 'integer'],
                                'created_at'      => ['type' => 'date'],
                            ],
                        ],
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            logger()->warning("Could not create messages index: {$e->getMessage()}");
        }
    }

    private function createUsersIndex(): void
    {
        try {
            if (!$this->client->indices()->exists(['index' => 'users'])->asBool()) {
                $this->client->indices()->create([
                    'index' => 'users',
                    'body'  => [
                        'mappings' => [
                            'properties' => [
                                'id'    => ['type' => 'integer'],
                                'name'  => ['type' => 'text'],
                                'email' => ['type' => 'keyword'],
                            ],
                        ],
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            logger()->warning("Could not create users index: {$e->getMessage()}");
        }
    }
}
