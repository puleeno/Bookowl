<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/** AiMode — data-models.md §2 */
enum AiMode: string
{
    case Chat = 'chat';
    case Summary = 'summary';
    case ReviewGenerator = 'review_generator';
    case Recommendation = 'recommendation';
    case OrderDraft = 'order_draft';
}
