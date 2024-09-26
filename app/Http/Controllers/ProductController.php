<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Wishlist;
use App\Models\Cart;
use App\Models\Customer;
use Tymon\JWTAuth\Facades\JWTAuth;

class ProductController 
{
    public function productDetails(Request $request)
    {
        $data = json_decode($request->getContent());
        $e = $data->userData;
        $id = $e->customer_id;
        $email = $e->email;
        $token = $e->token;
        $product_id = $e->product_id;

        try {
            $out = $this->internalUserDetails($email);
            $ck_id = $out->customer_id;
            $ck_tkn = $out->token;

            if ($id == $ck_id && $token == $ck_tkn) {
                // Fetch product details
                $categ = Product::select(
                    'p.product_id', 'p.model', 'pd.name', 'pd.description', 
                    'p.quantity', 'p.image', 'p.price', 
                    'special.specialprice', 'dis.discount', 
                    'cate.name as category', 'oc_manufacturer.name as brand'
                )
                ->from('oc_product as p')
                ->join('oc_product_description as pd', 'p.product_id', '=', 'pd.product_id')
                ->join(
                    DB::raw('(SELECT c.product_id, b.name FROM oc_category_description as b 
                              INNER JOIN oc_product_to_category as c on c.category_id=b.category_id) as cate'),
                    'p.product_id', '=', 'cate.product_id'
                )
                ->join('oc_manufacturer', 'p.manufacturer_id', '=', 'oc_manufacturer.manufacturer_id')
                ->leftJoin(
                    DB::raw('(SELECT disc.product_id, disc.price as discount FROM (
                              SELECT * FROM (SELECT * FROM oc_product_discount 
                              WHERE DATE(date_start) <= DATE(date_end) and DATE(date_end) >= DATE(NOW()) 
                              ORDER by price ASC) as dd ORDER by dd.priority ASC) as disc GROUP BY disc.product_id) as dis'),
                    'p.product_id', '=', 'dis.product_id'
                )
                ->leftJoin(
                    DB::raw('(SELECT spel.product_id, spel.price as specialprice FROM (
                              SELECT * FROM (SELECT * FROM oc_product_special 
                              WHERE DATE(date_start) <= DATE(date_end) and DATE(date_end)>= DATE(NOW()) 
                              ORDER by price ASC) as sp ORDER by sp.priority ASC) as spel GROUP BY spel.product_id) as special'),
                    'p.product_id', '=', 'special.product_id'
                )
                ->whereIn('p.product_id', function($query) {
                    $query->select('c.product_id')
                          ->from('oc_category as a')
                          ->join('oc_category_description as b', 'a.category_id', '=', 'b.category_id')
                          ->join('oc_product_to_category as c', 'c.category_id', '=', 'a.category_id')
                          ->where('a.status', 1)
                          ->orderBy('a.sort_order', 'DESC');
                })
                ->where('p.status', 1)
                ->where('p.product_id', $product_id)
                ->orderBy('p.product_id', 'ASC')
                ->first();

                // Check wishlist
                $mainCountwish = Wishlist::where('product_id', $product_id)
                                         ->where('customer_id', $id)
                                         ->count();

                // Check cart
                $mainCountCart = Cart::where('product_id', $product_id)
                                     ->where('customer_id', $id)
                                     ->count();

                // Fetch other data
                $categ->description = html_entity_decode($categ->description);
                $ru = json_encode($categ);
                $u = $this->productImg($product_id);
                $rugu = json_encode($u);
                $d = $this->productfeatures($product_id);
                $a = json_encode($d);
                $dess = $this->relatedproduct($product_id);
                $ai = json_encode($dess);
                $f = $this->cartTotal($id);
                $ff = json_encode($f);

                return response()->json([
                    'proDetails' => $ru,
                    'img' => $rugu,
                    'attribute' => $a,
                    'relatedpro' => $ai,
                    'total' => $ff,
                    'wishList' => $mainCountwish,
                    'cart' => $mainCountCart
                ]);

            } else {
                return response()->json(['error' => 'Unauthorized']);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function allPetCateg(Request $request)
    {
        $data = $request->json()->all();
        $userData = $data['userData'];
        $id = $userData['user_id'];
        $email = $userData['email'];
        $token = $userData['token'];
        
        try {
            $userDetails = $this->internalUserDetails($email);
            $ck_id = $userDetails->user_id;
            $ck_tkn = $userDetails->token;
            
            if ($id == $ck_id && $token == $ck_tkn) {
                // Fetch pet categories
                $tocateg = DB::table('pet_cate')
                    ->orderBy('sort', 'desc')
                    ->get();

                // Fetch cart total
                $totalCart = $this->cartTotal($id);

                return response()->json([
                    'petcatg' => $tocateg,
                    'total' => $totalCart
                ]);
            } else {
                return response()->json(['error' => 'eooroooooo'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    // Helper methods (define these in your controller or a helper file)
    private function internalUserDetails($email) {
        try {
            // Fetch customer details by email
            $customer = Customer::where('email', $email)->first();
    
            // Check if the customer exists
            if ($customer) {
                // Generate token (Assuming apiToken is a helper function)
                $customer->token = $this->apiToken($customer->customer_id);
                return $customer; // Return customer object with token
            } else {
                return null; // Return null if no customer is found
            }
    
        } catch (\Exception $e) {
            // Handle the exception and return null or error message
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    private function productImg($productId) {
        return DB::table('oc_product_image')->where('product_id', $productId)->get();
    }

    private function productfeatures($productId) {
        return DB::table('oc_product_attribute as pa')
            ->join('oc_attribute_description as ad', 'pa.attribute_id', '=', 'ad.attribute_id')
            ->where('pa.product_id', $productId)
            ->get();
    }

    private function relatedproduct($productId) {
        return Product::select('p.product_id', 'p.model', 'pd.name', 'pd.description', 'p.quantity', 'p.image', 'p.price', 'cate.name as cate', 'oc_manufacturer.name as brand')
            ->from('oc_product as p')
            ->join('oc_product_description as pd', 'p.product_id', '=', 'pd.product_id')
            ->join(
                DB::raw('(SELECT c.product_id, b.name FROM oc_category_description as b INNER JOIN oc_product_to_category as c on c.category_id=b.category_id) as cate'),
                'p.product_id', '=', 'cate.product_id'
            )
            ->join('oc_manufacturer', 'p.manufacturer_id', '=', 'oc_manufacturer.manufacturer_id')
            ->whereIn('p.product_id', function($query) use ($productId) {
                $query->select('related_id')
                      ->from('oc_product_related')
                      ->where('product_id', $productId);
            })
            ->where('p.status', 1)
            ->where('p.quantity', '>', 0)
            ->groupBy('p.product_id')
            ->get();
    }

    public function cartTotal($input)
    {
        try {
            $sql = "SELECT count(*) as total FROM `oc_cart` WHERE customer_id = :id";
            $result = DB::select($sql, ['id' => $input]);

            return $result[0] ?? null;  // Fetch the first result as an object
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function apiToken($userId) {
        // Get user by ID and generate token
        $user = \App\Models\Customer::find($userId);
        
        if ($user) {
            // Generate and return token
            return JWTAuth::fromUser($user);
        }
    
        return null;
    }
}
