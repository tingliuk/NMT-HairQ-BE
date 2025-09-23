<?php

namespace App\Actions;

use App\Models\Barber;
use App\Models\BarberColour;
use App\Support\Colour;
use Illuminate\Database\QueryException;

class AssignBarberColour
{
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
