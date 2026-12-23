<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use Rahul\RandomQuestGenerator\Domain\Player\Player;

final readonly class QuestCombinationBuilder
{
    public function __construct(
        private QuestComponentCatalog $catalog
    ) {
    }

    /**
     * @return array<int, array{
     *     action: string,
     *     target: string,
     *     location: string,
     *     destination: string
     * }>
     */
    public function build(Player $player): array
    {
        $combinations = [];

        foreach ($this->catalog->getActions() as $action) {
            $targets = $this->catalog->getAllowedTargets($action);

            foreach ($targets as $target) {
                if (!$this->catalog->getTargetRequirements($target)->isSatisfiedBy($player)) {
                    continue;
                }

                $locations = $this->catalog->getAllowedLocations($target);
                $destinations = $this->catalog->getAllowedDestinations($target);

                foreach ($locations as $location) {
                    foreach ($destinations as $destination) {
                        $combinations[] = [
                            'action' => $action,
                            'target' => $target,
                            'location' => $location,
                            'destination' => $destination,
                        ];
                    }
                }
            }
        }

        return $combinations;
    }
}
