<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

enum QuestStatus: string
{
    case New = 'new';
    case Active = 'active';
    case Completed = 'completed';
    case Dropped = 'dropped';
}
