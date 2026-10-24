<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\GraphQL\Http;

use PrestoWorld\Modules\GraphQL\Registry\SchemaRegistry;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class GraphQLController
{
    public function __construct(private SchemaRegistry $registry) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $body = (string) $request->getBody();
        $data = json_decode($body, true) ?? [];
        $query = $data['query'] ?? '';
        $variables = $data['variables'] ?? [];

        $schema = $this->registry->getSchema();

        return response()->json([
            'data' => null,
            'extensions' => [
                'query' => $query,
                'variables' => $variables,
                'schema' => [
                    'types' => array_keys($schema['types']),
                    'queries' => array_keys($schema['queries']),
                    'mutations' => array_keys($schema['mutations']),
                ],
            ],
        ]);
    }
}
