<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\Models\ContentModel;
use App\Domain\Shared\Models\Favorite;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Server-side favourites for signed-in visitors (master prompt §30).
 *
 * The browser keeps writing to localStorage regardless of sign-in state — that is what
 * makes the feature work without an account, and it means the UI needs no branching.
 * When somebody is signed in these endpoints mirror the same action to their account so
 * the list survives a new device.
 */
class FavoriteController extends Controller
{
    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:60'],
        ]);

        [$type, $id] = array_pad(explode(':', $validated['key'], 2), 2, null);

        $class = Relation::getMorphedModel((string) $type);

        abort_unless(
            $class !== null && is_subclass_of($class, ContentModel::class) && ctype_digit((string) $id),
            422,
            'Unknown item.'
        );

        abort_unless($class::query()->published()->whereKey((int) $id)->exists(), 404);

        $user = Auth::user();

        $existing = Favorite::query()
            ->where('user_id', $user->getKey())
            ->where('favoritable_type', $type)
            ->where('favoritable_id', (int) $id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return response()->json(['saved' => false]);
        }

        Favorite::create([
            'user_id' => $user->getKey(),
            'favoritable_type' => $type,
            'favoritable_id' => (int) $id,
        ]);

        return response()->json(['saved' => true]);
    }

    /** The account's list, in the same "type:id" shape localStorage uses. */
    public function index(): JsonResponse
    {
        return response()->json(['keys' => Favorite::keysFor(Auth::user())]);
    }

    /** Folds a browser list into the account — used after signing in on a new device. */
    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'keys' => ['nullable', 'string', 'max:4000'],
        ]);

        $added = Favorite::addKeys(
            Auth::user(),
            array_filter(explode(',', (string) ($validated['keys'] ?? '')))
        );

        return response()->json([
            'added' => $added,
            'keys' => Favorite::keysFor(Auth::user()),
        ]);
    }
}
