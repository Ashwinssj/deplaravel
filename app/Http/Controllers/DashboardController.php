<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\BannerController;
use Exception;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Request as FacadesRequest;

class DashboardController
{
    public function dashboard(Request $request)
    {
        $data = $request->json()->all();
        $city_id = $data['city_id'];
        $userData = $data['userData'];
        $customer_id = $userData['customer_id'];
        $email = $userData['email'];
        $token = $userData['token'];

        try {
            $banner = $this->imageBanner();
            $latest = $this->latestProduct();
            $cart = $this->cartTotal($customer_id);
            $featured = $this->featuredProducts();
            $discount = $this->discountPrice();
            $rescueHome = $this->rescueListHome($city_id);
            $adoption = $this->adoptionListHome($city_id);
            $bannerImg = $this->imageBanner();

            return response()->json([
                'banner' => $banner,
                'featured' => $featured,
                'latest' => $latest,
                'total' => $cart,
                'special' => $discount,
                'rescueListhome' => $rescueHome,
                'adoption' => $adoption,
                'imageBanner' => $bannerImg
            ]);
        } catch (Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]]);
        }
    }

    public function imageBanner()
    {
        try {
            return DB::table('banner_product')->get();
        } catch (\Exception $e) {
            return ['error' => ['text' => $e->getMessage()]];
        }
    }
    private function latestProduct()
    {
        try {
            $latestProducts = DB::table('oc_product as p')
                ->join('oc_product_description as pd', 'p.product_id', '=', 'pd.product_id')
                ->join(
                    DB::raw('(SELECT c.product_id, b.name 
                          FROM oc_category_description as b 
                          INNER JOIN oc_product_to_category as c 
                          ON c.category_id = b.category_id) as cate'),
                    'p.product_id',
                    '=',
                    'cate.product_id'
                )
                ->join('oc_manufacturer', 'p.manufacturer_id', '=', 'oc_manufacturer.manufacturer_id')
                ->leftJoin(
                    DB::raw('(SELECT disc.product_id, disc.price as discount 
                          FROM (SELECT * FROM (SELECT * FROM oc_product_discount 
                          WHERE DATE(date_start) <= DATE(date_end) 
                          AND DATE(date_end) >= DATE(NOW()) 
                          ORDER BY price ASC) as dd 
                          ORDER BY dd.priority ASC) as disc 
                          GROUP BY disc.product_id) as dis'),
                    'p.product_id',
                    '=',
                    'dis.product_id'
                )
                ->leftJoin(
                    DB::raw('(SELECT spel.product_id, spel.price as specialprice 
                          FROM (SELECT * FROM (SELECT * FROM oc_product_special 
                          WHERE DATE(date_start) <= DATE(date_end) 
                          AND DATE(date_end) >= DATE(NOW()) 
                          ORDER BY price ASC) as sp 
                          ORDER BY sp.priority ASC) as spel 
                          GROUP BY spel.product_id) as special'),
                    'p.product_id',
                    '=',
                    'special.product_id'
                )
                ->whereIn('p.product_id', function ($query) {
                    $query->select('c.product_id')
                        ->from('oc_category as a')
                        ->join('oc_category_description as b', 'a.category_id', '=', 'b.category_id')
                        ->join('oc_product_to_category as c', 'c.category_id', '=', 'a.category_id')
                        ->where('a.status', 1)
                        ->orderBy('a.sort_order', 'DESC');
                })
                ->where('p.status', 1)
                ->where('p.quantity', '>', 0)
                ->groupBy('p.product_id')
                ->orderBy('p.product_id', 'DESC')
                ->limit(10)
                ->select('p.product_id', 'p.model', 'pd.name', 'pd.description', 'p.quantity', 'p.image', 'p.price', 'special.specialprice', 'dis.discount', 'cate.name as category', 'oc_manufacturer.name as brand')
                ->get();

            return response()->json(['latestproduct' => $latestProducts]);
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]]);
        }
    }
    public function cartTotal($customerId)
    {
        try {
            // Query to count the total number of items in the cart for the given customer ID
            $total = DB::table('oc_cart')
                ->where('customer_id', $customerId)
                ->count();
    
            // Return the result as a JSON response
            return response()->json(['total' => $total]);
        } catch (\Exception $e) {
            // Error handling: return the error message as a JSON response
            return response()->json(['error' => ['text' => $e->getMessage()]]);
        }
    }

    public function featuredProducts()
    {
        // Get the product IDs from the request
        $request = new Request();
        $ids = $request->input('product');
        $feature = implode(",", $ids);

        try {
            // Query to fetch featured products
            $products = DB::select("
                SELECT 
                    p.product_id, p.model, pd.name, pd.description, p.quantity, p.image, p.price,
                    special.specialprice, dis.discount, cate.name AS category, 
                    oc_manufacturer.name AS brand
                FROM oc_product AS p
                INNER JOIN oc_product_description AS pd ON p.product_id = pd.product_id
                INNER JOIN (
                    SELECT c.product_id, b.name 
                    FROM oc_category_description AS b
                    INNER JOIN oc_product_to_category AS c ON c.category_id = b.category_id
                ) AS cate ON p.product_id = cate.product_id
                INNER JOIN oc_manufacturer ON p.manufacturer_id = oc_manufacturer.manufacturer_id
                LEFT JOIN (
                    SELECT disc.product_id, disc.price AS discount
                    FROM (
                        SELECT * FROM (
                            SELECT * FROM oc_product_discount
                            WHERE DATE(date_start) <= DATE(date_end) 
                            AND DATE(date_end) >= DATE(NOW())
                            ORDER BY price ASC
                        ) AS dd 
                        ORDER BY dd.priority ASC
                    ) AS disc 
                    GROUP BY disc.product_id
                ) AS dis ON p.product_id = dis.product_id
                LEFT JOIN (
                    SELECT spel.product_id, spel.price AS specialprice
                    FROM (
                        SELECT * FROM (
                            SELECT * FROM oc_product_special
                            WHERE DATE(date_start) <= DATE(date_end) 
                            AND DATE(date_end) >= DATE(NOW())
                            ORDER BY price ASC
                        ) AS sp 
                        ORDER BY sp.priority ASC
                    ) AS spel 
                    GROUP BY spel.product_id
                ) AS special ON p.product_id = special.product_id
                WHERE p.product_id IN ($feature)
                AND p.status = 1
                AND p.quantity > 0
                ORDER BY p.product_id
                LIMIT 5
            ");

            // Return the products in JSON format
            return response()->json(['featuredproducts' => $products]);

        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function discountPrice()
    {
        try {
            // Query to fetch discounted products
            $products = DB::select("
                SELECT 
                    p.product_id, p.model, pd.name, pd.description, p.quantity, p.image, p.price,
                    special.specialprice, dis.discount, cate.name AS category, 
                    oc_manufacturer.name AS brand
                FROM oc_product AS p
                INNER JOIN oc_product_description AS pd ON p.product_id = pd.product_id
                INNER JOIN (
                    SELECT c.product_id, b.name 
                    FROM oc_category_description AS b
                    INNER JOIN oc_product_to_category AS c ON c.category_id = b.category_id
                ) AS cate ON p.product_id = cate.product_id
                INNER JOIN oc_manufacturer ON p.manufacturer_id = oc_manufacturer.manufacturer_id
                LEFT JOIN (
                    SELECT disc.product_id, disc.price AS discount
                    FROM (
                        SELECT * FROM (
                            SELECT * FROM oc_product_discount
                            WHERE DATE(date_start) <= DATE(date_end) 
                            AND DATE(date_end) >= DATE(NOW())
                            ORDER BY price ASC
                        ) AS dd 
                        ORDER BY dd.priority ASC
                    ) AS disc 
                    GROUP BY disc.product_id
                ) AS dis ON p.product_id = dis.product_id
                LEFT JOIN (
                    SELECT spel.product_id, spel.price AS specialprice
                    FROM (
                        SELECT * FROM (
                            SELECT * FROM oc_product_special
                            WHERE DATE(date_start) <= DATE(date_end) 
                            AND DATE(date_end) >= DATE(NOW())
                            ORDER BY price ASC
                        ) AS sp 
                        ORDER BY sp.priority ASC
                    ) AS spel 
                    GROUP BY spel.product_id
                ) AS special ON p.product_id = special.product_id
                WHERE p.product_id IN (
                    SELECT spel.product_id
                    FROM (
                        SELECT * FROM (
                            SELECT * FROM oc_product_special
                            WHERE DATE(date_start) <= DATE(date_end) 
                            AND DATE(date_end) >= DATE(NOW())
                            ORDER BY price ASC
                        ) AS sp 
                        ORDER BY sp.priority ASC
                    ) AS spel 
                    GROUP BY spel.product_id
                ) 
                AND p.status = 1
                AND p.quantity > 0
                ORDER BY p.product_id
                LIMIT 10
            ");

            // Return the products in JSON format
            return response()->json(['discountedproducts' => $products]);

        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function rescueListHome($city_id = null)
    {
        try {
            if ($city_id) {
                // Query when city_id is provided
                $sql = "
                    (SELECT 
                        r.id, img1, address, c.name AS conditionType, r.conditionLevel_id AS conditionStatus, gender, 
                        (((radians(acos(sin(radians(15.2993)) * sin(radians(r.latitude)) + cos(radians(15.2993)) * cos(radians(r.latitude)) * cos(radians(74.1240 - r.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance 
                    FROM rescuepet AS r 
                    INNER JOIN petCondition AS c ON c.id = r.condition_id 
                    WHERE r.city_id IN($city_id)) 
                    UNION 
                    (SELECT 
                        r.id, img1, address, c.name AS conditionType, r.conditionLevel_id AS conditionStatus, gender, 
                        (((radians(acos(sin(radians(15.2993)) * sin(radians(r.latitude)) + cos(radians(15.2993)) * cos(radians(r.latitude)) * cos(radians(74.1240 - r.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance 
                    FROM rescuepet AS r 
                    INNER JOIN petCondition AS c ON c.id = r.condition_id 
                    ORDER BY Distance ASC) 
                    LIMIT 6
                ";
            } else {
                // Query when city_id is not provided
                $sql = "
                    SELECT 
                        r.id, img1, address, c.name AS conditionType, r.conditionLevel_id AS conditionStatus, gender, 
                        (((radians(acos(sin(radians(15.2993)) * sin(radians(r.latitude)) + cos(radians(15.2993)) * cos(radians(r.latitude)) * cos(radians(74.1240 - r.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance 
                    FROM rescuepet AS r 
                    INNER JOIN petCondition AS c ON c.id = r.condition_id 
                    ORDER BY Distance ASC 
                    LIMIT 6
                ";
            }

            // Execute the query
            $rescueList = DB::select($sql);

            // Return the result in JSON format
            return response()->json($rescueList);

        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function adoptionListHome($city_id = null)
    {
        try {
            // SQL query when city_id is provided
            if ($city_id) {
                $sql = "
                    (SELECT 
                        a.adopt_id, a.c_id, a.dob, a.gender, a.img1, a.name, 
                        (((radians(acos(sin(radians(15.2993)) * sin(radians(a.latitude)) + cos(radians(15.2993)) * cos(radians(a.latitude)) * cos(radians(74.1240 - a.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance 
                    FROM adopt AS a 
                    WHERE a.city_id IN(?) 
                    )
                    UNION 
                    (SELECT 
                        a.adopt_id, a.c_id, a.dob, a.gender, a.img1, a.name, 
                        (((radians(acos(sin(radians(15.2993)) * sin(radians(a.latitude)) + cos(radians(15.2993)) * cos(radians(a.latitude)) * cos(radians(74.1240 - a.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance 
                    FROM adopt AS a 
                    INNER JOIN animal AS b ON a.animal_typ = b.animal_id 
                    INNER JOIN breed AS c ON c.animal_id = b.animal_id 
                    WHERE a.petFlag = 2 
                    GROUP BY a.adopt_id 
                    ORDER BY Distance ASC 
                    LIMIT 6
                    )";
            } else {
                // SQL query when city_id is not provided
                $sql = "
                    SELECT 
                        a.adopt_id, a.c_id, a.dob, a.gender, a.img1, a.name, 
                        (((radians(acos(sin(radians(15.2993)) * sin(radians(a.latitude)) + cos(radians(15.2993)) * cos(radians(a.latitude)) * cos(radians(74.1240 - a.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance 
                    FROM adopt AS a 
                    INNER JOIN animal AS b ON a.animal_typ = b.animal_id 
                    INNER JOIN breed AS c ON c.animal_id = b.animal_id 
                    WHERE a.petFlag = 2 
                    GROUP BY a.adopt_id 
                    ORDER BY Distance ASC 
                    LIMIT 6
                ";
            }

            // Execute the query
            if ($city_id) {
                $adoptionList = DB::select($sql, [$city_id]);
            } else {
                $adoptionList = DB::select($sql);
            }

            // Return the result in JSON format
            return response()->json($adoptionList);

        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
}
