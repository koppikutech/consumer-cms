<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\MenuSet;
use App\Models\Currency;

use Illuminate\Support\Facades\Cache;

class MenuController extends Controller
{
    public function getMenu()
    {
        if (!Cache::get('order_menus')) {
            $response = [
                "OrderMenus" => MenuSet::all()->map(function ($menuSet) {
                    return [
                        "Location" => [
                            "Id" => $menuSet->location->id ?? null,
                            "LocCode" => $menuSet->location->loc_code ?? "string",
                            "Name" => $menuSet->location->name ?? "string",
                            "Address" => $menuSet->location->address ?? "string",
                            "City" => $menuSet->location->city ?? "string",
                            "PostalCode" => $menuSet->location->postal_code ?? "string",
                            "CountryCode" => $menuSet->location->country_code ?? "string",
                            "StateCode" => $menuSet->location->state_code ?? "string",
                            "Latitude" => $menuSet->location->latitude ?? null,
                            "Longitude" => $menuSet->location->longitude ?? null,
                        ],
                        "Currency" => Currency::all(),
                        "MenuSets" => [
                            [
                                "Id" => $menuSet->id,
                                "Title" => $menuSet->name,
                                "Description" => $menuSet->description,
                                "MenuTypes" => [$menuSet->menu_type],
                                "SeqNo" => $menuSet->sequence_no,
                                "ServHours" => $menuSet->serviceHours()->get()->mapWithKeys(function ($hour) {
                                    return [
                                        $hour->day => [
                                            "PeriodType" => $hour->period_type,
                                            "Periods" => [
                                                [
                                                    "StartTime" => $hour->start_time,
                                                    "EndTime" => $hour->end_time
                                                ]
                                            ]
                                        ]
                                    ];
                                }),
                                "MenuCatgs" => $menuSet->menuItems()->get()->map(function ($menuItem) {
                                    return [
                                        "Code" => $menuItem->category ? $menuItem->category->code : "string",
                                        "Title" => $menuItem->category ? $menuItem->category->title : "string",
                                        "SeqNo" => $menuItem->sequence_number,
                                        "Status" => $menuItem->status,
                                        "MenuItems" => [
                                            [
                                                "Id" => $menuItem->id,
                                                "ItemCode" => $menuItem->item_code ?? "string",
                                                "Title" => $menuItem->title,
                                                "Description" => $menuItem->description,
                                                "SeqNo" => $menuItem->sequence_number,
                                                "Status" => $menuItem->status,
                                                "BasePrice" => $menuItem->base_price,
                                                "Thumbnail" => $menuItem->thumbnail,
                                                "ModifierGrps" => $menuItem->modifierGroups()->get()->map(function ($modifierGroup) {
                                                    return [
                                                        "Code" => $modifierGroup->code ?? "string",
                                                        "Title" => $modifierGroup->name,
                                                        "SeqNo" => $modifierGroup->sequence_number,
                                                        "Status" => $modifierGroup->status,
                                                        "MinSelect" => $modifierGroup->min_selection,
                                                        "MaxSelect" => $modifierGroup->max_selection,
                                                        "Modifiers" => $modifierGroup->modifiers()->get()->map(function ($modifier) {
                                                            return [
                                                                "ItemCode" => $modifier->item_code ?? "string",
                                                                "Title" => $modifier->name,
                                                                "SeqNo" => $modifier->sequence_number,
                                                                "Status" => $modifier->status,
                                                                "Price" => $modifier->price_adjustment,
                                                                "MinSelect" => $modifier->min_selection,
                                                                "MaxSelect" => $modifier->max_selection,
                                                                "Thumbnail" => $modifier->thumbnail,
                                                                "SubModifierGrps" => $modifier->modifierGroup->subModifierGroups()->get()->map(function ($subModifierGroup) {
                                                                    return [
                                                                        "Code" => $subModifierGroup->code ?? "string",
                                                                        "Title" => $subModifierGroup->name,
                                                                        "SeqNo" => $subModifierGroup->sequence_number,
                                                                        "Status" => $subModifierGroup->status,
                                                                        "MinSelect" => $subModifierGroup->min_selection,
                                                                        "MaxSelect" => $subModifierGroup->max_selection,
                                                                        "SubModifiers" => $subModifierGroup->subModifiers()->get()->map(function ($subModifier) {
                                                                            return [
                                                                                "ItemCode" => $subModifier->item_code ?? "string",
                                                                                "Title" => $subModifier->name,
                                                                                "SeqNo" => $subModifier->sequence_number,
                                                                                "Status" => $subModifier->status,
                                                                                "Price" => $subModifier->price_adjustment,
                                                                                "MinSelect" => $subModifier->min_selection,
                                                                                "MaxSelect" => $subModifier->max_selection,
                                                                                "Thumbnail" => $subModifier->thumbnail
                                                                            ];
                                                                        })
                                                                    ];
                                                                })
                                                            ];
                                                        })
                                                    ];
                                                })
                                            ]
                                        ]
                                    ];
                                })
                            ]
                        ]
                    ];
                })
            ];
        } else {
            $response = Cache::get('order_menus');
        }

        return response()->json($response);
    }
}
