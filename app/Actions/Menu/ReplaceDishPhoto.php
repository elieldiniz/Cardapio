<?php

namespace App\Actions\Menu;

use App\Models\Dish;
use App\Models\DishPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Puts a new photo in front of a product (the one the list and the cardápio show).
 * The old photos are kept: past AI video generations still point at them.
 */
class ReplaceDishPhoto
{
    public function handle(Dish $dish, UploadedFile $file): DishPhoto
    {
        $path = $file->store("dish-photos/{$dish->restaurant_id}", 'public');

        return DB::transaction(function () use ($dish, $path) {
            $dish->photos()->increment('display_order');

            return $dish->photos()->create(['file_path' => $path, 'display_order' => 0]);
        });
    }
}
