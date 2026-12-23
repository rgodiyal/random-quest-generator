<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Quest;

use JsonException;
use RuntimeException;

final readonly class JsonQuestComponentProvider
{
    public function __construct(
        private string $filePath
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function load(): array
    {
        if (!is_file($this->filePath)) {
            throw new RuntimeException(
                sprintf(
                    'Quest component file not found: %s',
                    $this->filePath
                )
            );
        }

        $json = file_get_contents($this->filePath);

        if ($json === false) {
            throw new RuntimeException(
                'Unable to read quest component file.'
            );
        }

        try {
            $data = json_decode(
                $json,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Invalid quest component JSON.',
                previous: $exception
            );
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new RuntimeException(
                'Quest component data must be a JSON object.'
            );
        }

        return $data;
    }
}
