<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\CategoryDescription;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductDescription;
use App\Models\ProductDiscount;
use App\Models\ProductImage;
use App\Models\ProductRelated;
use App\Models\ProductSpecial;
use App\Models\ProductToCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Fetch categories for the authenticated user
     */
    public function category(Request $request)
    {
        // Use request->input() to safely get input values
        $id = $request->input('customer_id');
        $email = $request->input('email');
        $token = $request->input('token');

        // Ensure required data is not null
        if (is_null($id) || is_null($email) || is_null($token)) {
            return response()->json(['error' => 'Missing required parameters'], 400);
        }

        try {
            // Fetch user based on email
            $user = User::where('email', $email)->first();

            // Verify user details with customer_id and token
            if ($user && $user->customer_id == $id && $user->token == $token) {
                // Fetch categories based on your logic
                $categories = DB::table('oc_category as a')
                    ->join('oc_category_description as b', 'a.category_id', '=', 'b.category_id')
                    ->join('oc_product_to_category as c', function ($join) {
                        $join->on('c.category_id', '=', 'a.category_id')
                            ->on('c.category_id', '=', 'b.category_id');
                    })
                    ->where('a.status', 1)
                    ->select('a.category_id as c_id', 'b.name as c_name', 'a.parent_id', 'a.sort_order as sort')
                    ->groupBy('c_id')
                    ->orderBy('a.sort_order', 'desc')
                    ->get();

                // Assuming cartTotal is another method that calculates total
                $cartTotal = $this->cartTotal($id);

                return response()->json([
                    'category' => $categories,
                    'total' => $cartTotal
                ]);
            } else {
                return response()->json(['error' => 'Invalid user credentials'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    /**
     * Fetch products in a category with filters, pagination, and sorting
     */
    public function categoryProducts(Request $request)
    {
        $data = $request->userData;
        $id = $data['customer_id'];
        $email = $data['email'];
        $token = $data['token'];
        $cate_id = $data['cate_id'];
        $lastCreated = $data['lastCreated'];
        $filters = $data['filters'] ?? [];
        $options = $data['options'] ?? [];
        $lower = $data['price']['lower'];
        $upper = $data['price']['upper'];
        $sort = $data['soort'] ?? 'asc'; // Default to ascending
        $limit = 8;

        try {
            // Check if user exists with given credentials
            $user = User::where('email', $email)
                ->where('customer_id', $id)
                ->where('token', $token)
                ->first();

            if ($user) {
                // Build product query with Eloquent
                $productsQuery = Product::join('oc_product_description as pd', 'oc_product.product_id', '=', 'pd.product_id')
                    ->join('oc_product_to_category as ptc', 'oc_product.product_id', '=', 'ptc.product_id')
                    ->where('ptc.category_id', $cate_id)
                    ->where('oc_product.status', 1)
                    ->where('oc_product.quantity', '>', 0);

                // Apply price range filters
                if ($lower !== null && $upper !== null) {
                    $productsQuery->where(function ($query) use ($lower, $upper) {
                        if ($upper == 5500) {
                            $query->where('oc_product.price', '>=', $lower)
                                ->orWhere('specialprice', '>=', $lower);
                        } else {
                            $query->whereBetween('oc_product.price', [$lower, $upper])
                                ->orWhereBetween('specialprice', [$lower, $upper]);
                        }
                    });
                }

                // Apply sorting
                $productsQuery->orderBy(DB::raw('IFNULL(specialprice, oc_product.price)'), $sort);

                // Paginate results
                $products = $productsQuery->limit($limit)
                    ->offset($lastCreated)
                    ->get();

                // Assuming cartTotal() is another helper function to get cart total
                $cartTotal = $this->cartTotal($id);

                return response()->json([
                    'categoryProducts' => $products,
                    'total' => $cartTotal
                ]);
            } else {
                return response()->json(['error' => 'Invalid user credentials'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Helper function to calculate cart total
     */
    function cartTotal($customerId)
    {
        try {
            // Use Laravel's query builder to count rows in `oc_cart` table for the given customer
            $total = DB::table('oc_cart')
                ->where('customer_id', $customerId)
                ->count();

            // Return total count as an object, similar to the original version
            return (object) ['total' => $total];
        } catch (\Exception $e) {
            // Laravel's built-in error handling
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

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
                $sql = "
                    SELECT p.product_id, p.model, pd.name, pd.description, p.quantity, p.image, p.price, 
                           special.specialprice, dis.discount, cate.name as category, 
                           oc_manufacturer.name as brand 
                    FROM oc_product as p 
                    INNER JOIN oc_product_description as pd ON p.product_id = pd.product_id 
                    INNER JOIN ( 
                        SELECT c.product_id, b.name 
                        FROM oc_category_description as b 
                        INNER JOIN oc_product_to_category as c ON c.category_id = b.category_id 
                    ) as cate ON p.product_id = cate.product_id 
                    INNER JOIN oc_manufacturer ON p.manufacturer_id = oc_manufacturer.manufacturer_id 
                    LEFT JOIN (
                        SELECT disc.product_id, disc.price as discount 
                        FROM (
                            SELECT * FROM (
                                SELECT * FROM oc_product_discount 
                                WHERE DATE(date_start) <= DATE(date_end) 
                                  AND DATE(date_end) >= DATE(NOW()) 
                                ORDER BY price ASC
                            ) as dd 
                            ORDER BY dd.priority ASC
                        ) as disc 
                        GROUP BY disc.product_id
                    ) as dis ON p.product_id = dis.product_id 
                    LEFT JOIN (
                        SELECT spel.product_id, spel.price as specialprice 
                        FROM (
                            SELECT * FROM (
                                SELECT * FROM oc_product_special 
                                WHERE DATE(date_start) <= DATE(date_end) 
                                  AND DATE(date_end) >= DATE(NOW()) 
                                ORDER BY price ASC
                            ) as sp 
                            ORDER BY sp.priority ASC
                        ) as spel 
                        GROUP BY spel.product_id
                    ) as special ON p.product_id = special.product_id 
                    WHERE p.product_id IN (
                        SELECT c.product_id 
                        FROM oc_category as a 
                        INNER JOIN oc_category_description as b ON a.category_id = b.category_id 
                        INNER JOIN oc_product_to_category as c ON c.category_id = a.category_id AND c.category_id = b.category_id 
                        WHERE a.status = 1 
                        ORDER BY a.sort_order DESC
                    ) 
                    AND p.status = 1 
                    AND p.product_id = :product_id 
                    ORDER BY p.product_id ASC
                ";

                $categ = DB::select($sql, ['product_id' => $product_id]);

                // Check for wishlist
                $sqlw = "SELECT * FROM oc_customer_wishlist WHERE product_id = :product_id AND customer_id = :id";
                $mainCountwish = DB::select($sqlw, ['product_id' => $product_id, 'id' => $id]);

                // Check for cart
                $sqlC = "SELECT * FROM oc_cart WHERE product_id = :product_id AND customer_id = :id";
                $mainCountCart = DB::select($sqlC, ['product_id' => $product_id, 'id' => $id]);

                $categ[0]->description = html_entity_decode($categ[0]->description);
                $ru = json_encode($categ[0]);
                $u = $this->productImg($product_id);
                $rugu = json_encode($u);
                $d = $this->productfeatures($product_id);
                $a = json_encode($d);
                $dess = $this->relatedproduct($product_id);
                $ai = json_encode($dess);
                $f = $this->cartTotal($id);
                $ff = json_encode($f);

                return response()->json([
                    'proDetails' => json_decode($ru),
                    'img' => json_decode($rugu),
                    'attribute' => json_decode($a),
                    'relatedpro' => json_decode($ai),
                    'total' => json_decode($ff),
                    'wishList' => count($mainCountwish),
                    'cart' => count($mainCountCart)
                ]);
            } else {
                return response()->json(['error' => 'Invalid credentials'], 403);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function internalUserDetails($email)
    {
        return DB::table('oc_customer')
            ->where('email', $email)
            ->select('customer_id', 'token')
            ->first();
    }
    public function productImg($productId)
    {
        try {
            $images = ProductImage::where('product_id', $productId)
                                  ->get(['image']);
            return $images;
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
    public function productFeatures($productId)
    {
        try {
            $features = ProductAttribute::with('attributeDescription')
                ->where('product_id', $productId)
                ->get(['attribute_id', 'text as attribute']);
            return $features;
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
    public function relatedProduct($productId)
    {
        try {
            $relatedProductIds = ProductRelated::where('product_id', $productId)
                                               ->pluck('related_id');

            $relatedProducts = Product::whereIn('product_id', $relatedProductIds)
                                      ->where('status', 1)
                                      ->where('quantity', '>', 0)
                                      ->with('productDescription', 'manufacturer')
                                      ->get([
                                          'product_id', 'model', 'image', 'price'
                                      ]);

            return $relatedProducts;
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
}
