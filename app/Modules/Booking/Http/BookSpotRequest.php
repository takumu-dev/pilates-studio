<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Modules\Booking\Data\SeenLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

final class BookSpotRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'spot_id' => ['required', 'integer'],
            'version' => ['required', 'integer'],
            // What the page said about a cancel.
            'cancel_hours' => ['required', 'integer'],
            'saw_in_time' => ['required', 'boolean'],
        ];
    }

    public static function seenLimit(Request $request): SeenLimit
    {
        return new SeenLimit($request->integer('cancel_hours'), $request->boolean('saw_in_time'));
    }
}
