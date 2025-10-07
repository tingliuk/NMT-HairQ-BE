<?php

namespace App\Actions;

use App\Models\Barber;
use App\Models\BarberColour;
use App\Support\Colour;
use Illuminate\Database\QueryException;

/**
 * Assigns a calendar colour to a {@see Barber}.
 *
 * Behavior & guarantees:
 * - Generates a readable HEX colour via {@see Colour::randomReadableHex()}.
 * - Creates a corresponding {@see BarberColour} row.
 * - If a duplicate-key race occurs (e.g., seeding/observer running in parallel),
 *   it returns the already-assigned colour for that barber instead of failing.
 * - Retries on duplicate HEX collisions until a unique row is persisted.
 *
 * Assumptions:
 * - The `barber_colours` table has a unique constraint that can raise a
 *   duplicate-key error (e.g., unique on `barber_id`, or on the combination
 *   of fields the schema enforces).
 */
class AssignBarberColour
{
    /**
     * Assign (or retrieve) a HEX colour for the given barber.
     *
     * This method is idempotent under concurrency: if another process assigns
     * the colour first, we return the existing value. Non-duplicate DB errors
     * are rethrown.
     *
     * @param  Barber  $barber  The barber who needs a colour.
     * @return string           The assigned HEX colour (e.g., "#1F2937").
     *
     * @throws \Throwable       Rethrows any non-duplicate database error.
     */
    public function __invoke(Barber $barber): string
    {
        while (true) {
            try {
                return BarberColour::create([
                    'barber_id' => $barber->id,
                    'hex' => Colour::randomReadableHex(),
                ])->hex;
            } catch (QueryException $exception) {
                $dup = ($exception->getCode() === '23000') || (($exception->errorInfo[1] ?? null) === 1062);

                if (! $dup) {
                    throw $exception;
                }

                if ($existing = BarberColour::where('barber_id', $barber->id)->value('hex')) {
                    return $existing;
                }

                continue;
            }
        }
    }
}
