<?php

use App\Models\Listing;
use Illuminate\Database\Migrations\Migration;

/** Floor areas typed as a bare number ("40000") get their unit ("40,000 sqft"), also on the card chips. */
return new class extends Migration
{
    public function up(): void
    {
        Listing::withTrashed()->whereNotNull('details')->each(function (Listing $l) {
            $old = $l->details['Floor area'] ?? null;
            $new = Listing::floorArea($old);
            if ($old === null || $new === $old) {
                return;
            }
            $details = $l->details;
            $details['Floor area'] = $new;
            $specs = array_map(fn ($s) => (string) $s === (string) $old ? $new : $s, $l->specs ?? []);
            $l->forceFill(['details' => $details, 'specs' => $specs])->saveQuietly();
        });
    }

    public function down(): void {}
};
