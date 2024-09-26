<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Product;

class CategoryController
{
    public function category(Request $request)
    {
        $userData = $request->input('userData');
        $id = $userData['customer_id'];
        $email = $userData['email'];
        $token = $userData['token'];

        try {
            $out = internalUserDetails($email); // Assuming you will provide this helper function
            $ck_id = $out->customer_id;
            $ck_tkn = $out->token;

            if ($id == $ck_id && $token == $ck_tkn) {
                $categories = Category::select('oc_category.category_id as c_id', 'oc_category_description.name as c_name', 'oc_category.parent_id', 'oc_category.sort_order as sort')
                    ->join('oc_category_description', 'oc_category.category_id', '=', 'oc_category_description.category_id')
                    ->join('oc_product_to_category', 'oc_category.category_id', '=', 'oc_product_to_category.category_id')
                    ->where('oc_category.status', 1)
                    ->groupBy('c_id')
                    ->orderBy('oc_category.sort_order', 'DESC')
                    ->get();

                $f = cartTotal($id); // Assuming you will provide this helper function
                return response()->json(['category' => $categories, 'total' => $f]);
            } else {
                return response()->json(['error' => 'Invalid user credentials'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function categoryProducts(Request $request)
    {
        $userData = $request->input('userData');
        $id = $userData['customer_id'];
        $email = $userData['email'];
        $token = $userData['token'];
        $cate_id = $userData['cate_id'];
        $lastCreated = $userData['lastCreated'];
        $filters = $userData['filters'];
        $options = $userData['options'];
        $price = $userData['price'];
        $sort = $userData['soort'];
        $offset = $lastCreated . ', 8';

        try {
            $out = internalUserDetails($email); // Assuming you will provide this helper function
            $ck_id = $out->customer_id;
            $ck_tkn = $out->token;

            if ($id == $ck_id && $token == $ck_tkn) {
                $products = Product::select('oc_product.product_id', 'oc_product.model', 'oc_product_description.name', 'oc_product_description.description', 'oc_product.quantity', 'oc_product.image', 'oc_product.price')
                    ->join('oc_product_description', 'oc_product.product_id', '=', 'oc_product_description.product_id')
                    ->join('oc_product_to_category', 'oc_product.product_id', '=', 'oc_product_to_category.product_id')
                    ->where('oc_product_to_category.category_id', $cate_id)
                    ->where('oc_product.status', 1)
                    ->where('oc_product.quantity', '>', 0)
                    ->when($price['lower'] != null || $price['upper'] != null, function ($query) use ($price) {
                        return $query->whereBetween('oc_product.price', [$price['lower'], $price['upper']]);
                    })
                    ->orderBy('oc_product.' . ($sort ?? 'product_id'), 'ASC')
                    ->offset($lastCreated)
                    ->limit(8)
                    ->get();

                $f = cartTotal($id); // Assuming you will provide this helper function
                return response()->json(['categoryProducts' => $products, 'total' => $f]);
            } else {
                return response()->json(['error' => 'Invalid user credentials'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
}
