# Random Quest Generator

A configurable, player-aware quest generation engine built with PHP 8.4.

The Random Quest Generator creates varied quests using structured components, player skill requirements, configurable quantity and reward ranges, and persistent quest history.

The project was developed as a proof of concept (PoC) to explore a flexible approach to procedural quest generation without relying on fixed quest templates.

## Features

- **Procedural quest generation:** Combines actions, targets, locations, destinations, quantities, and rewards.
- **Player-aware generation:** Generates quests based on a player's skill knowledge and experience level.
- **Configurable quest components:** Quest definitions and generation ranges are stored in JSON.
- **Duplicate prevention:** Prevents the same player from receiving an already-generated quest.
- **Deterministic randomness:** Supports reproducible generation through a seeded random number generator.
- **Persistent storage:** Uses SQLite to store player quests and generation history.
- **Quest lifecycle management:** Supports accepting, completing, dropping, and clearing finished quests.
- **Quest limits:** Enforces configurable limits on visible and active quests.
- **Automated tests:** Includes unit and integration tests using PHPUnit.

## Example generated quest

```text
New quest generated!

Action: gather
Target: healing_herbs
Quantity: 15
Location: herbal_meadow
Destination: village_alchemist
Reward: 23 coins
Status: new
```

This quest is generated dynamically using the configured quest components and the player's skill profile.

## Requirements

- PHP 8.4 or later
- Composer
- PDO SQLite extension (`pdo_sqlite`)
- SQLite

## Installation

Clone the repository:

```bash
git clone git@github.com:rgodiyal/random-quest-generator.git
cd random-quest-generator
```

Install dependencies:

```bash
composer install
```
## Database initialization

Initialize the development database:

```bash
php bin/init-database.php
```

## Running the demo

Run the demonstration:

```bash
php bin/demo.php
```

The demo:

1. Loads quest component definitions from `data/quest-components.json`.
2. Creates a seeded random number generator.
3. Builds the quest generation dependencies.
4. Connects to SQLite.
5. Creates a player with configured skills.
6. Generates a quest.
7. Displays the generated quest.

The demo uses `database/demo.sqlite` for persistent demonstration data.

Running it multiple times uses the same random seed and player history. Previously generated quests are excluded from subsequent generation attempts.

To reset the demo state, remove `database/demo.sqlite` before running the demo again.

## Quest generation

Quest generation uses a combination of structured data and random selection.

A quest consists of:

- Action
- Target
- Quantity
- Location
- Destination
- Reward

For example:

```text
Action: collect
Target: apples
Quantity: 11
Location: old_orchard
Destination: village_merchant
Reward: 50 coins
```

The generator uses the configured component relationships to construct eligible combinations.

It then filters out previously generated quests for the given player and selects an available quest.

### Player skill requirements

Each target defines a required skill, minimum knowledge level, and minimum experience level.

Example configuration:

```json
{
    "apples": {
        "allowed_locations": ["old_orchard"],
        "allowed_destinations": ["village_merchant"],
        "skill": "gathering",
        "knowledge": 30,
        "experience": "beginner",
        "quantity_range": {
            "min": 5,
            "max": 15
        },
        "reward": {
            "type": "coins",
            "amount_range": {
                "min": 20,
                "max": 50
            }
        }
    }
}
```

A player must satisfy both the knowledge and experience requirements.

For example:

| Requirement | Player |
|---|---|
| Knowledge required | 30 |
| Player knowledge | 30 |
| Experience required | Beginner |
| Player experience | Beginner |
| Eligibility | Eligible |

A player who does not meet either requirement cannot receive a quest for that target.

### Quest variation

Quantity and reward amounts are selected from the configured ranges.

Different actions, targets, quantities, locations, destinations, and rewards allow the generator to create varied quest combinations.

The random number generator supports seeded execution, making generation reproducible when the seed and initial state are identical.

## Duplicate prevention

The generator maintains quest history separately from the player's visible quest list.

Each quest receives a unique signature calculated using:

- Action
- Target
- Quantity
- Location
- Destination
- Reward type
- Reward amount

The signature is generated using SHA-256.

History is scoped to individual players, so two different players can receive the same quest.

A player's previously generated quest cannot be generated again for that player, even if the quest is subsequently completed, dropped, or cleared from the visible list.

## Quest lifecycle

Quests follow this lifecycle:

```text
          New
           |
           v
         Active
        /      \
       v        v
  Completed   Dropped
```

Supported operations:

| Operation | Description |
|---|---|
| Generate | Creates a new quest |
| Accept | Changes a new quest to active |
| Complete | Marks an active quest as completed |
| Drop | Marks an active quest as dropped |
| Clear | Removes completed and dropped quests from the visible list |

Clearing finished quests does not delete their generation history.

## Quest limits

The current PoC uses these default limits:

| Limit | Value |
|---|---:|
| Maximum visible quests | 10 |
| Maximum active quests | 5 |

These are PoC design decisions and can be adjusted according to the requirements of the final game.

## Architecture

The project follows a layered architecture that separates business rules, application workflows, and infrastructure concerns.

```text
src/
├── Application/
│   ├── Contracts/
│   └── Quest/
│
├── Domain/
│   ├── Player/
│   └── Quest/
│
└── Infrastructure/
    ├── Persistence/
    ├── Quest/
    └── Random/

bin/
    demo.php

data/
    quest-components.json

database/
    schema.sql

tests/
```

### Domain

Contains the core business rules and models:

- Player
- SkillProfile
- ExperienceLevel
- Quest
- Reward
- QuestRequirements
- QuestGenerator
- QuestSignature
- QuestListPolicy

### Application

Coordinates application use cases:

- GenerateQuestService
- AcceptQuestService
- CompleteQuestService
- DropQuestService
- ClearFinishedQuestsService

### Infrastructure

Provides technical implementations:

- SQLite persistence
- Quest history storage
- JSON quest component loading
- Seeded random number generation
- PDO transaction management

The domain depends on abstractions rather than concrete database implementations.

## Running tests

Execute the test suite:

```bash
vendor/bin/phpunit
```

The project includes unit and integration tests covering quest generation, player eligibility, duplicate prevention, persistence, quest lifecycle, and quest limits.

## Current limitations

This is a proof of concept, not a production-ready game backend.

Some areas that may need further development include:

- More sophisticated semantic quest descriptions.
- Larger and more diverse quest component catalogues.
- Integration with an actual player and game system.
- Configurable quest limits.
- Stronger concurrency handling for simultaneous quest operations.
- More advanced quest progression and reward systems.
- Production database support if required.

## Technology stack

- PHP 8.4
- Composer
- SQLite
- PDO
- PHPUnit
- JSON

## License

MIT License.

---

**Random Quest Generator** — A proof of concept for configurable, player-aware procedural quest generation.