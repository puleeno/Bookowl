<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/** IntentLabel — data-models.md §2 */
enum IntentLabel: string
{
    case PlaceOrder = 'place_order';
    case AskPrice = 'ask_price';
    case AskStock = 'ask_stock';
    case AskShipping = 'ask_shipping';
    case Confirm = 'confirm';
    case Cancel = 'cancel';
    case Negotiate = 'negotiate';
    case AskRecommendation = 'ask_recommendation';
    case Greet = 'greet';
    case Thanks = 'thanks';
    case Smalltalk = 'smalltalk';
    case Unknown = 'unknown';
}
