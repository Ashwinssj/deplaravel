<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Product;
use App\Models\FilterGroup;
use App\Models\FilterDescription;
use App\Models\ProductFilter;
use App\Models\CategoryDescription;
use App\Models\ProductToCategory;
use App\Models\Cart;
use App\Models\ProductOptionValue;

class FilterController
{
    public function filter(Request $request)
    {
        $data = $request->json()->all();
        $id = $data['userData']['customer_id'];
        $email = $data['userData']['email'];
        $token = $data['userData']['token'];
        $cate_id = $data['userData']['cate_id'];

        $user = Customer::where('email', $email)->first();
        if ($user && $user->token == $token && $user->customer_id == $id) {
            // Get filter groups
            $filterGroups = FilterGroup::whereIn('filter_group_id', function ($query) use ($cate_id) {
                $query->select('filter_group_id')
                    ->from('oc_filter_description')
                    ->whereIn('filter_id', function ($query) use ($cate_id) {
                        $query->select('filter_id')
                            ->from('oc_product_filter')
                            ->whereIn('product_id', function ($query) use ($cate_id) {
                                $query->select('product_id')
                                    ->from('oc_product_to_category')
                                    ->where('category_id', $cate_id);
                            })
                            ->groupBy('filter_id');
                    })
                    ->groupBy('filter_group_id');
            })->get();

            foreach ($filterGroups as $group) {
                $group->filters = FilterDescription::whereIn('filter_id', function ($query) use ($cate_id, $group) {
                    $query->select('filter_id')
                        ->from('oc_product_filter')
                        ->whereIn('product_id', function ($query) use ($cate_id) {
                            $query->select('product_id')
                                ->from('oc_product_to_category')
                                ->where('category_id', $cate_id);
                        })
                        ->groupBy('filter_id');
                })
                    ->where('filter_group_id', $group->filter_group_id)
                    ->get();
            }

            // Get options for filters
            $options = $this->optionfrfiltr($cate_id);

            return response()->json([
                'filter' => $filterGroups,
                'option' => $options
            ]);
        } else {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
    }

    private function optionfrfiltr($input)
    {
        $filterListArray = [];

        try {
            // Fetch option groups
            $optionGroups = ProductOptionValue::select('option_id', 'name as o_name')
                ->join('oc_option_description', 'oc_product_option_value.option_id', '=', 'oc_option_description.option_id')
                ->whereIn('oc_product_option_value.product_id', function ($query) use ($input) {
                    $query->select('product_id')
                        ->from('oc_product_to_category')
                        ->where('category_id', $input);
                })
                ->groupBy('option_id')
                ->get();

            foreach ($optionGroups as $group) {
                $group->filters = ProductOptionValue::select('option_value_id', 'name')
                    ->join('oc_option_description', 'oc_product_option_value.option_id', '=', 'oc_option_description.option_id')
                    ->join('oc_option_value_description', 'oc_product_option_value.option_value_id', '=', 'oc_option_value_description.option_value_id')
                    ->whereIn('oc_product_option_value.product_id', function ($query) use ($input) {
                        $query->select('product_id')
                            ->from('oc_product_to_category')
                            ->where('category_id', $input);
                    })
                    ->where('option_id', $group->option_id)
                    ->get();

                $filterListArray[] = $group;
            }

            return $filterListArray;
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
}
