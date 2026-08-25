<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Translatable\HasTranslations;

/** Attaches to any content type and feeds FAQPage JSON-LD. */
class Faq extends Model
{
    use FlattensTranslations;
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['question', 'answer'];

    public function faqable(): MorphTo
    {
        return $this->morphTo();
    }
}
