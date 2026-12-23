<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use InvalidArgumentException;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;

final readonly class QuestComponentCatalog
{
    public function __construct(
        private array $data
    ) {
        foreach (['actions', 'targets', 'locations', 'destinations'] as $section) {
            if (!isset($data[$section]) || !is_array($data[$section])) {
                throw new InvalidArgumentException(
                    "Missing or invalid catalogue section: {$section}"
                );
            }
        }
    }

    /**
     * @return list<string>
     */
    public function getActions(): array
    {
        return array_keys($this->data['actions']);
    }

    /**
     * @return list<string>
     */
    public function getAllowedTargets(string $action): array
    {
        if (!isset($this->data['actions'][$action])) {
            throw new InvalidArgumentException(
                "Unknown quest action: {$action}"
            );
        }

        $targets = $this->data['actions'][$action]['allowed_targets'] ?? null;

        if (!is_array($targets) || !array_is_list($targets)) {
            throw new InvalidArgumentException(
                "Invalid allowed targets configuration for action: {$action}"
            );
        }

        foreach ($targets as $target) {
            if (!is_string($target) || trim($target) === '') {
                throw new InvalidArgumentException(
                    "Invalid target configured for action: {$action}"
                );
            }
        }

        return $targets;
    }

    /**
     * @return list<string>
     */
    public function getAllowedLocations(string $target): array
    {
        $targetData = $this->getTargetData($target);
        $locations = $targetData['allowed_locations'] ?? null;

        if (!is_array($locations) || !array_is_list($locations)) {
            throw new InvalidArgumentException(
                "Invalid allowed locations configuration for target: {$target}"
            );
        }

        foreach ($locations as $location) {
            if (!is_string($location) || trim($location) === '') {
                throw new InvalidArgumentException(
                    "Invalid location configured for target: {$target}"
                );
            }
        }

        return $locations;
    }

    /**
     * @return list<string>
     */
    public function getAllowedDestinations(string $target): array
    {
        $targetData = $this->getTargetData($target);
        $destinations = $targetData['allowed_destinations'] ?? null;

        if (!is_array($destinations) || !array_is_list($destinations)) {
            throw new InvalidArgumentException(
                "Invalid allowed destinations configuration for target: {$target}"
            );
        }

        foreach ($destinations as $destination) {
            if (!is_string($destination) || trim($destination) === '') {
                throw new InvalidArgumentException(
                    "Invalid destination configured for target: {$target}"
                );
            }
        }

        return $destinations;
    }

    public function getTargetRequirements(string $target): QuestRequirements
    {
        $targetData = $this->getTargetData($target);

        foreach (['knowledge', 'experience', 'skill'] as $field) {
            if (!array_key_exists($field, $targetData)) {
                throw new InvalidArgumentException(
                    "Missing {$field} configuration for target: {$target}"
                );
            }
        }

        if (!is_int($targetData['knowledge'])) {
            throw new InvalidArgumentException(
                "Invalid knowledge configuration for target: {$target}"
            );
        }

        if (
            !is_string($targetData['experience']) ||
            trim($targetData['experience']) === ''
        ) {
            throw new InvalidArgumentException(
                "Invalid experience configuration for target: {$target}"
            );
        }

        if (
            !is_string($targetData['skill']) ||
            trim($targetData['skill']) === ''
        ) {
            throw new InvalidArgumentException(
                "Invalid skill configuration for target: {$target}"
            );
        }

        $skillProfile = new SkillProfile(
            $targetData['knowledge'],
            ExperienceLevel::fromName($targetData['experience'])
        );

        return new QuestRequirements([
            $targetData['skill'] => $skillProfile,
        ]);
    }

    /**
     * @return array{min: int, max: int}
     */
    public function getQuantityRange(string $target): array
    {
        $targetData = $this->getTargetData($target);
        $range = $targetData['quantity_range'] ?? null;

        return $this->validateRange(
            $range,
            "quantity range for target: {$target}"
        );
    }

    /**
     * @return array{type: string, amount_range: array{min: int, max: int}}
     */
    public function getRewardConfig(string $target): array
    {
        $targetData = $this->getTargetData($target);
        $reward = $targetData['reward'] ?? null;

        if (!is_array($reward)) {
            throw new InvalidArgumentException(
                "Invalid reward configuration for target: {$target}"
            );
        }

        if (
            !isset($reward['type']) ||
            !is_string($reward['type']) ||
            trim($reward['type']) === ''
        ) {
            throw new InvalidArgumentException(
                "Invalid reward type for target: {$target}"
            );
        }

        $amountRange = $this->validateRange(
            $reward['amount_range'] ?? null,
            "reward amount range for target: {$target}"
        );

        return [
            'type' => $reward['type'],
            'amount_range' => $amountRange,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getTargetData(string $target): array
    {
        if (!isset($this->data['targets'][$target])) {
            throw new InvalidArgumentException(
                "Unknown quest target: {$target}"
            );
        }

        $targetData = $this->data['targets'][$target];

        if (!is_array($targetData)) {
            throw new InvalidArgumentException(
                "Invalid configuration for target: {$target}"
            );
        }

        return $targetData;
    }

    /**
     * @param mixed $range
     * @return array{min: int, max: int}
     */
    private function validateRange(
        mixed $range,
        string $description
    ): array {
        if (!is_array($range)) {
            throw new InvalidArgumentException(
                "Invalid {$description}."
            );
        }

        if (
            !isset($range['min'], $range['max']) ||
            !is_int($range['min']) ||
            !is_int($range['max']) ||
            $range['min'] <= 0 ||
            $range['max'] < $range['min']
        ) {
            throw new InvalidArgumentException(
                "Invalid {$description}. Minimum and maximum must be positive integers, and maximum must not be less than minimum."
            );
        }

        return [
            'min' => $range['min'],
            'max' => $range['max'],
        ];
    }
}
