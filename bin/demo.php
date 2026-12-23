<?php

declare(strict_types=1);

use Rahul\RandomQuestGenerator\Application\Quest\GenerateQuestService;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationBuilder;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationSelector;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestFactory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestGenerator;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestListPolicy;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\PdoTransactionManager;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteConnectionFactory;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestHistory;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestRepository;
use Rahul\RandomQuestGenerator\Infrastructure\Random\SeededRandomNumberGenerator;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;

require dirname(__DIR__) . '/vendor/autoload.php';

// 1. Load quest component data.
$provider = new JsonQuestComponentProvider(
    dirname(__DIR__) . '/data/quest-components.json'
);

$catalog = new QuestComponentCatalog($provider->load());

// 2. Create a seeded random generator.
// Share the same instance between selector and factory.
$random = new SeededRandomNumberGenerator(12345);

// 3. Create domain dependencies.
$builder = new QuestCombinationBuilder($catalog);
$selector = new QuestCombinationSelector($random);
$factory = new QuestFactory($catalog, $random);

// 4. Connect SQLite persistence.
$databasePath = dirname(__DIR__) . '/database/demo.sqlite';

$pdo = SqliteConnectionFactory::create($databasePath);

$schema = file_get_contents(
    dirname(__DIR__) . '/database/schema.sql'
);

if ($schema === false) {
    throw new RuntimeException('Unable to read database schema.');
}

$pdo->exec($schema);

$history = new SqliteQuestHistory($pdo);

// 5. Create the quest generator.
$generator = new QuestGenerator(
    $builder,
    $selector,
    $factory,
    $history
);

// 6. Create the application service.
$repository = new SqliteQuestRepository($pdo, $catalog);
$policy = new QuestListPolicy();
$transactionManager = new PdoTransactionManager($pdo);
$service = new GenerateQuestService($transactionManager, $generator, $repository, $history, $policy);

// 7. Create a player.
$player = new Player([
    'gathering' => new SkillProfile(30, ExperienceLevel::Beginner),
    'combat' => new SkillProfile(30, ExperienceLevel::Beginner),
]);

// 8. Generate a quest.
$quest = $service->execute('beginner-player', $player);

// 9. Display the result.
echo "New quest generated!\n\n";

echo "Action: " . $quest->getAction() . "\n";
echo "Target: " . $quest->getTarget() . "\n";
echo "Quantity: " . $quest->getQuantity() . "\n";
echo "Location: " . $quest->getLocation() . "\n";
echo "Destination: " . $quest->getDestination() . "\n";
echo "Reward: "
    . $quest->getReward()->getAmount()
    . ' '
    . $quest->getReward()->getType()
    . "\n";
echo "Status: " . $quest->getStatus()->value . "\n";
