<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class CartController
{
    public function cartProducts(Request $request)
    {
        $data = json_decode($request->getContent());
        $userData = $data->userData;
        $id = $userData->customer_id;
        $email = $userData->email;
        $token = $userData->token;

        try {
            // Fetch user details based on email
            $userDetails = $this->internalUserDetails($email);
            $customerId = $userDetails->customer_id;
            $userToken = $userDetails->token;

            if ($id == $customerId && $token == $userToken) {
                // SQL query to fetch cart products
                $sql = "
                    SELECT 
                        p.product_id, p.model, pd.name, pd.description, p.quantity, 
                        p.image, p.price, special.specialprice, dis.discount, 
                        cate.name AS category, oc_manufacturer.name AS brand, 
                        oc_cart.cart_id, oc_cart.quantity AS cart_qty
                    FROM oc_product AS p 
                    INNER JOIN oc_product_description AS pd ON p.product_id = pd.product_id
                    INNER JOIN 
                        (SELECT c.product_id, b.name 
                         FROM oc_category_description AS b 
                         INNER JOIN oc_product_to_category AS c ON c.category_id = b.category_id
                        ) AS cate ON p.product_id = cate.product_id 
                    INNER JOIN oc_manufacturer ON p.manufacturer_id = oc_manufacturer.manufacturer_id
                    LEFT JOIN 
                        (SELECT disc.product_id, disc.price AS discount 
                         FROM 
                            (SELECT * FROM 
                                (SELECT * FROM `oc_product_discount` 
                                 WHERE DATE(date_start) <= DATE(date_end) 
                                 AND DATE(date_end) >= DATE(NOW()) 
                                 ORDER BY price ASC
                                ) AS dd ORDER BY dd.priority ASC
                            ) AS disc 
                         GROUP BY disc.product_id
                        ) AS dis ON p.product_id = dis.product_id 
                    LEFT JOIN 
                        (SELECT spel.product_id, spel.price AS specialprice 
                         FROM 
                            (SELECT * FROM 
                                (SELECT * FROM `oc_product_special` 
                                 WHERE DATE(date_start) <= DATE(date_end) 
                                 AND DATE(date_end) >= DATE(NOW()) 
                                 ORDER BY price ASC
                                ) AS sp ORDER BY sp.priority ASC
                            ) AS spel 
                         GROUP BY spel.product_id
                        ) AS special ON p.product_id = special.product_id 
                    INNER JOIN oc_cart ON p.product_id = oc_cart.product_id 
                    WHERE oc_cart.customer_id = :id 
                    AND p.product_id IN (
                        SELECT product_id 
                        FROM oc_cart 
                        WHERE customer_id = :id 
                        GROUP BY cart_id
                    ) 
                    GROUP BY p.product_id 
                    ORDER BY oc_cart.cart_id ASC";

                // Execute the query
                $cartProducts = DB::select($sql, ['id' => $id]);

                if (!empty($cartProducts)) {
                    return response()->json(['cartProducts' => $cartProducts]);
                } else {
                    return response()->json(['cart' => 'No Data found']);
                }
            } else {
                return response()->json(['error' => 'Unauthorized access'], 403);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    // Mocked internalUserDetails method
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
    private function apiToken($userId) {
        // Get user by ID and generate token
        $user = \App\Models\Customer::find($userId);
        
        if ($user) {
            // Generate and return token
            return JWTAuth::fromUser($user);
        }
    
        return null;
    }
}
