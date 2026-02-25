<?php

declare(strict_types=1);

namespace App\TextAnalysis\Infrastructure\Serializer;

use App\TextAnalysis\Application\Messaging\AnalysisMessage;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class AnalysisMessageNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var AnalysisMessage $object */
        return [
            'rawAnalysisData' => $object->getRawAnalysisData(),
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof AnalysisMessage;
    }

    public function denormalize($data, string $type, ?string $format = null, array $context = []): AnalysisMessage
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }
        return new AnalysisMessage($data);
    }

    public function supportsDenormalization($data, string $type, ?string $format = null, array $context = []): bool
    {
        return $type === AnalysisMessage::class;
    }
} 