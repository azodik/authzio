<?php

namespace App\Support\OpenApi;

use Dedoc\Scramble\Support\Generator\Combined\AnyOf;
use Dedoc\Scramble\Support\Generator\MediaType;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\MixedType;
use Dedoc\Scramble\Support\Generator\Types\NullType;
use Dedoc\Scramble\Support\Generator\Types\NumberType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\Generator\Types\UnknownType;

class ApiDocumentation
{
    public function __invoke(OpenApi $document): void
    {
        $requests = (new ApiRequestExamples)->requestExamples();
        $responses = (new ApiResponseExamples)->responseExamples();

        foreach ($document->paths as $path) {
            foreach ($path->operations as $operation) {
                $id = $operation->operationId;
                if (! is_string($id)) {
                    continue;
                }

                if (isset($requests[$id])) {
                    $this->setRequestExample($operation, $requests[$id]);
                }

                if (isset($responses[$id])) {
                    $this->setResponseExample($operation, $responses[$id]);
                }

                $this->fillResponseDescriptions($operation);
            }
        }
    }

    private function setRequestExample(Operation $operation, mixed $example): void
    {
        $body = $operation->requestBodyObject;
        if (! $body instanceof RequestBodyObject) {
            return;
        }

        foreach ($body->content as $mediaType => $content) {
            if ($content instanceof MediaType) {
                $content->setExample($example);
            } elseif ($content instanceof Schema || $content instanceof Reference) {
                $body->addContent($mediaType, new MediaType(schema: $content, example: $example));
            }
        }
    }

    private function setResponseExample(Operation $operation, mixed $example): void
    {
        foreach ($operation->responses ?? [] as $response) {
            if (! $response instanceof Response) {
                continue;
            }

            if (! in_array($response->code, [200, 201, 202], true)) {
                continue;
            }

            foreach ($response->content as $mediaType => $content) {
                if ($content instanceof MediaType) {
                    $content->setExample($example);
                    if ($content->schema instanceof Schema) {
                        $content->schema->type = $this->repairType($content->schema->type, $example);
                    }
                } elseif ($content instanceof Schema) {
                    $repaired = Schema::fromType($this->repairType($content->type, $example));
                    $response->addContent($mediaType, new MediaType(schema: $repaired, example: $example));
                } elseif ($content instanceof Reference) {
                    $response->addContent($mediaType, new MediaType(schema: $content, example: $example));
                }
            }
        }
    }

    private function repairType(Type $type, mixed $value): Type
    {
        if ($type instanceof AnyOf) {
            $items = array_values(array_filter(
                $type->items,
                fn (Type $item): bool => ! $this->isBareArray($item),
            ));

            if (count($items) === 1) {
                return $this->repairType($items[0], $value);
            }

            if (is_array($value) && ! array_is_list($value)) {
                foreach ($items as $item) {
                    if ($item instanceof ObjectType) {
                        return $this->repairType($item, $value);
                    }
                }
            }

            $type->setItems($items);

            return $type;
        }

        if (is_array($value) && ($type instanceof StringType || $type instanceof NullType || $type instanceof UnknownType || $type instanceof MixedType || $this->isBareArray($type))) {
            return $this->typeFromValue($value);
        }

        if ($type instanceof ObjectType && is_array($value) && ! array_is_list($value)) {
            foreach ($value as $key => $child) {
                if ($child === null) {
                    continue;
                }

                if (! $type->hasProperty($key)) {
                    $type->addProperty((string) $key, $this->typeFromValue($child));

                    continue;
                }

                $property = $type->getProperty($key);
                if ($property instanceof Type) {
                    $type->addProperty((string) $key, $this->repairType($property, $child));
                }
            }
        }

        return $type;
    }

    private function isBareArray(Type $type): bool
    {
        if (! $type instanceof ArrayType) {
            return false;
        }

        $serialized = $type->serializeAs31();

        return is_array($serialized)
            && ($serialized['type'] ?? null) === 'array'
            && ! array_key_exists('items', $serialized);
    }

    private function typeFromValue(mixed $value): Type
    {
        if (is_array($value)) {
            if ($value === []) {
                $array = new ArrayType;
                $array->setItems(new MixedType);

                return $array;
            }

            if (array_is_list($value)) {
                $array = new ArrayType;
                $array->setItems($this->typeFromValue($value[0]));

                return $array;
            }

            $object = new ObjectType;
            foreach ($value as $key => $child) {
                $object->addProperty((string) $key, $this->typeFromValue($child));
            }
            $object->setRequired(array_map('strval', array_keys($value)));

            return $object;
        }

        if (is_bool($value)) {
            return new BooleanType;
        }

        if (is_int($value)) {
            return new IntegerType;
        }

        if (is_float($value)) {
            return new NumberType;
        }

        if ($value === null) {
            return new NullType;
        }

        return new StringType;
    }

    private function fillResponseDescriptions(Operation $operation): void
    {
        $defaults = [
            200 => 'OK',
            201 => 'Created',
            202 => 'Accepted',
            204 => 'No content',
            400 => 'Bad request',
            401 => 'Unauthenticated',
            403 => 'Forbidden',
            404 => 'Not found',
            409 => 'Conflict',
            422 => 'Validation error',
            429 => 'Too many requests',
            500 => 'Server error',
        ];

        foreach ($operation->responses ?? [] as $response) {
            if ($response instanceof Response && trim($response->description) === '') {
                $response->setDescription($defaults[$response->code] ?? 'Response');
            }
        }
    }
}
