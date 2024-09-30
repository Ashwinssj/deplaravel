<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class AdoptionController
{
    public function adoptionInterest(Request $request)
    {
        $cId = $request->input('c_id');

        try {
            // Fetch adopt records with interested count
            $adoptionWithInterest = DB::table('adopt')
                ->leftJoin(DB::raw('(SELECT COUNT(interested.id) as t, interested.p_id FROM interested GROUP BY interested.p_id) as a'), 'a.p_id', '=', 'adopt.adopt_id')
                ->select('adopt.adopt_id', 'adopt.c_id', 'adopt.name', 'adopt.gender', 'adopt.dob', 'adopt.img1', 'adopt.breed', 'a.t', 'adopt.city')
                ->where('adopt.c_id', '=', $cId)
                ->whereNotNull('a.t')
                ->get();

            // Fetch adopt records where c_id doesn't match
            $adoptionWithoutInterest = DB::table('adopt')
                ->select('adopt.adopt_id', 'adopt.c_id', 'adopt.name', 'adopt.gender', 'adopt.dob', 'adopt.img1', 'adopt.breed')
                ->where('adopt.c_id', '!=', $cId)
                ->get();

            // Prepare JSON response
            return response()->json([
                'adoptionInterest' => $adoptionWithInterest,
                'adoptionWithoutInterest' => $adoptionWithoutInterest
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function listAdoption(Request $request)
    {
        $city = $request->input('city');
        $cityId = $request->input('city_id');
        $lastPet = $request->input('lastPet');
        $ageSort = $request->input('ageSort');
        $locationSort = $request->input('locationSort');
        $newSort = $request->input('newSort');
        $latitudeSelf = $request->input('latitude');
        $longitudeSelf = $request->input('longitude');
        $animalTypeName = $request->input('animalTypeName');
        $breed = $request->input('breed');
        $genderArray = $request->input('gender');
        $color = $request->input('color');

        // Prepare default variables
        $limit = 6;
        $last = $lastPet ? ' OFFSET ' . $lastPet : '';
        $stringData = '';

        // Process and create query strings
        if ($genderArray) {
            $gender = implode(",", $genderArray);
            $stringData .= "AND a.gender IN (" . $gender . ") ";
        }

        if ($animalTypeName) {
            $animalTypeString = implode(",", $animalTypeName);
            $stringData .= "AND a.animal_typ IN (" . $animalTypeString . ") ";
        }

        if ($breed) {
            $breedString = implode(",", $breed);
            $stringData .= "AND a.breed IN (" . $breedString . ") ";
        }

        if ($color) {
            $colorString = implode(",", $color);
            $stringData .= "AND co.id IN (" . $colorString . ") ";
        }

        if ($city) {
            $stringData .= "AND a.city = '" . $city . "' ";
        }

        if ($cityId) {
            $stringData .= "AND a.city_id = " . $cityId . " ";
        }

        try {
            if (!$animalTypeName && !$breed && !$genderArray && !$color && !$city && !$cityId) {
                // No filters, perform basic query
                if (!$ageSort && !$locationSort && !$newSort) {
                    $query = DB::table('adopt as a')
                        ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
                        ->join('breed as c', 'c.animal_id', '=', 'b.animal_id')
                        ->where('a.petFlag', 2)
                        ->groupBy('a.adopt_id')
                        ->limit($limit)
                        ->offset($lastPet)
                        ->get(['a.adopt_id', 'a.c_id', 'a.name', 'a.gender', 'a.dob', 'a.img1', 'a.city', 'b.name as animalName', 'c.name as breed']);

                } elseif ($newSort) {
                    // Sort by new arrivals (adopt_id descending)
                    $query = DB::table('adopt as a')
                        ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
                        ->join('breed as c', 'c.animal_id', '=', 'b.animal_id')
                        ->where('a.petFlag', 2)
                        ->groupBy('a.adopt_id')
                        ->orderByDesc('a.adopt_id')
                        ->limit($limit)
                        ->offset($lastPet)
                        ->get(['a.adopt_id', 'a.c_id', 'a.name', 'a.gender', 'a.dob', 'a.img1', 'a.city', 'b.name as animalName', 'c.name as breed']);

                } elseif ($locationSort && $latitudeSelf && $longitudeSelf) {
                    // Sort by location (distance from user)
                    $query = DB::select(DB::raw(
                        "SELECT a.adopt_id, a.c_id, a.name, a.gender, a.dob, a.img1, a.city, b.name as animalName, c.name as breed,
                        (((radians(acos(sin(radians($latitudeSelf)) * sin(radians(a.latitude)) + cos(radians($latitudeSelf)) * cos(radians(a.latitude)) * cos(radians($longitudeSelf - a.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance
                        FROM adopt as a
                        INNER JOIN animal as b ON a.animal_typ = b.animal_id
                        INNER JOIN breed as c ON c.animal_id = b.animal_id
                        WHERE a.petFlag = 2
                        GROUP BY a.adopt_id
                        ORDER BY Distance ASC
                        LIMIT $limit OFFSET $lastPet"
                    ));

                } elseif ($ageSort) {
                    // Sort by age (dob descending)
                    $query = DB::table('adopt as a')
                        ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
                        ->join('breed as c', 'c.animal_id', '=', 'b.animal_id')
                        ->where('a.petFlag', 2)
                        ->groupBy('a.adopt_id')
                        ->orderByDesc('a.dob')
                        ->limit($limit)
                        ->offset($lastPet)
                        ->get(['a.adopt_id', 'a.c_id', 'a.name', 'a.gender', 'a.dob', 'a.img1', 'a.city', 'b.name as animalName', 'c.name as breed']);
                }
            } else {
                // Query with filters applied
                $query = DB::table('adopt as a')
                    ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
                    ->join('breed as c', 'c.animal_id', '=', 'b.animal_id')
                    ->join('colors as co', 'co.id', '=', 'a.color')
                    ->whereRaw("a.petFlag = 2 $stringData")
                    ->groupBy('a.adopt_id')
                    ->limit($limit)
                    ->offset($lastPet)
                    ->get(['a.adopt_id', 'a.city_id', 'a.c_id', 'a.name', 'a.gender', 'a.dob', 'a.img1', 'a.city', 'b.name as animalName', 'c.name as breed']);
            }

            // Convert result to JSON and return
            return response()->json(['listadopt' => $query]);
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function listMyAdoption(Request $request)
    {
        $cId = $request->input('c_id');

        try {
            $query = DB::table('adopt as a')
                ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
                ->join('breed as c', 'c.id', '=', 'a.breed')
                ->join('colors as d', 'd.id', '=', 'a.color')
                ->select(
                    'a.adopt_id',
                    'a.c_id',
                    'a.img1',
                    'a.name',
                    DB::raw("IF(b.animal_id = '0', a.animalTypeName, b.name) AS animalTypeName"),
                    'b.name as animalName',
                    'a.gender',
                    'a.dob',
                    DB::raw("IF(c.animal_id = '0', a.breedName, c.name) AS breed"),
                    'a.city'
                )
                ->where('a.petFlag', '=', 2)
                ->where('a.c_id', '=', $cId)
                ->groupBy('a.adopt_id')
                ->get();

            // Convert result to JSON and return
            return response()->json(['listMyadoption' => $query]);
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
    public function addPetAdoption(Request $request)
    {
        $data = $request->all();

        $c_id = $data['c_id'];
        $name = $data['name'];
        $animal = $data['animal'];
        $animalName = $data['animalName'] ?? null;
        $gender = $data['gender'];
        $color = $data['color'];
        $breed = $data['breed'];
        $breedName = $data['breedName'] ?? null;
        $note = $data['note'] ?? null;
        $city = $data['city'];
        $city_id = $data['city_id'];
        $longitude = $data['long'];
        $latitude = $data['lat'];
        $anti_rbs = $data['anti_rbs'] ?? null;
        $viral = $data['viral'] ?? null;
        $petFlag = 2;
        $DoB = $data['dob'];

        $images = [
            'img1' => $data['img1'] ?? null,
            'img2' => $data['img2'] ?? null,
            'img3' => $data['img3'] ?? null,
            'img4' => $data['img4'] ?? null,
            'img5' => $data['img5'] ?? null,
            'img6' => $data['img6'] ?? null,
        ];

        $imgPaths = [];

        try {
            // Handle images
            foreach ($images as $key => $img) {
                if (!empty($img)) {
                    $filename = 'adoptionImage/mypet_' . $c_id . '_' . $key . '_' . time() . '.jpg';
                    $img = str_replace('data:image/jpeg;base64,', '', $img);
                    $img = str_replace('data:image/jpg;base64,', '', $img);
                    $img = base64_decode($img);
                    Storage::disk('public')->put($filename, $img);
                    $imgPaths[$key] = '/storage/' . $filename;
                } else {
                    $imgPaths[$key] = '';
                }
            }

            // Insert into DB
            $adoptData = [
                'c_id' => $c_id,
                'petFlag' => $petFlag,
                'name' => $name,
                'animal_typ' => $animal,
                'gender' => $gender,
                'dob' => $DoB,
                'breed' => $breed,
                'color' => $color,
                'anti_rbs' => $anti_rbs,
                'viral' => $viral,
                'note' => $note,
                'city' => $city,
                'city_id' => $city_id,
                'longitude' => $longitude,
                'latitude' => $latitude,
            ];

            $id = DB::table('adopt')->insertGetId($adoptData);

            // Update images and names
            foreach ($imgPaths as $key => $path) {
                if (!empty($path)) {
                    DB::table('adopt')->where('adopt_id', $id)->update([$key => $path]);
                }
            }

            if ($animalName) {
                DB::table('adopt')->where('adopt_id', $id)->update(['animalTypeName' => $animalName]);
            }

            if ($breedName) {
                DB::table('adopt')->where('adopt_id', $id)->update(['breedName' => $breedName]);
            }

            return response()->json(['adopt' => 'added to db successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function petAdoptionDetails(Request $request)
    {
        // Retrieve request data
        $adopt_id = $request->input('adopt_id');
        $c_id = $request->input('c_id');
        $owner_id = $request->input('owner_id');

        try {
            // Query for adoption details
            $adoptionDetails = DB::table('adopt as a')
                ->select(
                    'a.adopt_id',
                    'a.c_id',
                    'a.petFlag',
                    'a.img1',
                    'a.img2',
                    'a.img3',
                    'a.img4',
                    'a.img5',
                    'a.img6',
                    'a.name',
                    'C.telephone',
                    DB::raw("IF(a.animal_typ != '0', b.name, a.animalTypeName) as animalTypeName"),
                    'a.gender',
                    'a.dob',
                    DB::raw("IF(a.breed != '0', c.name, a.breedName) as breed"),
                    'D.color',
                    'a.anti_rbs',
                    'a.viral',
                    'a.note',
                    'a.city',
                    'a.longitude',
                    'a.latitude',
                    'a.date_added'
                )
                ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
                ->join('breed as c', 'c.id', '=', 'a.breed')
                ->join('colors as D', 'D.id', '=', 'a.color')
                ->join('oc_customer as C', 'a.c_id', '=', 'C.customer_id')
                ->where('a.adopt_id', $adopt_id)
                ->groupBy('a.adopt_id')
                ->first();

            // Query for interested customers
            $interested = DB::table('oc_customer as a')
                ->select('a.customer_id', 'a.email', 'a.token', 'a.telephone', 'b.p_id')
                ->join('interested as b', 'a.customer_id', '=', 'b.c_id')
                ->where('b.p_id', $adopt_id)
                ->get();

            // Convert to JSON
            $adoptionDetailsJson = json_encode($adoptionDetails);
            $interestedJson = json_encode($interested);

            if ($owner_id != null) {
                // Query for owner details
                $owner = DB::table('oc_customer')
                    ->select('firstname', 'lastname', 'customer_id', 'telephone', 'email', 'token')
                    ->where('customer_id', $owner_id)
                    ->first();

                $ownerJson = json_encode($owner);

                // Return JSON response with adoption details and owner info
                return response()->json([
                    'adoptdetails' => $adoptionDetailsJson,
                    'cus' => $ownerJson
                ]);
            } else {
                // Return JSON response with adoption details and interested customers
                return response()->json([
                    'adoptdetails' => $adoptionDetailsJson,
                    'interested' => $interestedJson
                ]);
            }

        } catch (\Exception $e) {
            // Handle error and return response
            return response()->json(['error' => ['text' => $e->getMessage()]]);
        }
    }
    public function updatePetAdoption(Request $request)
    {
        $data = $request->all();

        $c_id = $data['c_id'];
        $city_id = $data['city_id'];
        $name = $data['name'];
        $animal_typ = $data['animal_typ'];
        $animalTypeName = $data['animalTypeName'];
        $gender = $data['gender'];
        $color = $data['color'];
        $breed = $data['breed'];
        $breedName = $data['breedName'];
        $note = $data['note'];
        $dob = $data['dob'];
        $adopt_id = $data['adopt_id'];
        $viral = $data['viral'];
        $anti_rbs = $data['anti_rbs'];
        $latitude = $data['latitude'];
        $longitude = $data['longitude'];
        $city = $data['city'];

        $ss = "";

        if (!is_null($longitude) && !is_null($latitude)) {
            $ss .= ", longitude='" . $longitude . "', latitude='" . $latitude . "'";
        }

        if (is_numeric($breed)) {
            if ($breed == '0') {
                $ss .= ", breed='" . $breed . "', breedName='" . $breedName . "'";
            } else {
                $ss .= ", breed='" . $breed . "'";
            }
        }

        if (is_numeric($animal_typ)) {
            if ($animal_typ == '0') {
                $ss .= ", animal_typ='" . $animal_typ . "', animalTypeName='" . $animalTypeName . "'";
            } else {
                $ss .= ", animal_typ='" . $animal_typ . "'";
            }
        }

        if (is_numeric($color)) {
            $ss .= ", color='" . $color . "'";
        }

        try {
            $sql = "UPDATE adopt SET c_id=:c_id, name=:name, gender=:gender, dob=:dob, city=:city, city_id=:city_id" . $ss . ", note=:note, viral=:viral, anti_rbs=:anti_rbs WHERE adopt_id=:adopt_id";
            DB::update($sql, [
                'c_id' => $c_id,
                'name' => $name,
                'gender' => $gender,
                'dob' => $dob,
                'city' => $city,
                'city_id' => $city_id,
                'note' => $note,
                'viral' => $viral,
                'anti_rbs' => $anti_rbs,
                'adopt_id' => $adopt_id,
            ]);

            return response()->json(['updateadopt' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
    public function deleteAdoptPet(Request $request)
    {
        $data = $request->all();
        $adopt_id = $data['adopt_id'];
        $c_id = $data['c_id'];

        try {
            // Perform the delete operation using DB facade
            $deleted = DB::table('adopt')
                ->where('adopt_id', $adopt_id)
                ->where('c_id', $c_id)
                ->delete();

            if ($deleted) {
                return response()->json(['deleteadoptpet' => 'Deleted successfully'], 200);
            } else {
                return response()->json(['error' => 'Record not found'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }

    public function updatePetAdoptionImage(Request $request)
    {
        $data = $request->all();
        $imgNumber = $data['imgNumber'];
        $adopt_id = $data['adopt_id'];
        $image = $data['img'];

        try {
            if ($image) {
                // Generate the target path for the image
                $targetPath = 'adoptionImage/mypet_' . $adopt_id . '_' . time() . '.jpg';
                
                // Decode the base64 image
                $imageData = str_replace(['data:image/jpeg;base64,', 'data:image/jpg;base64,'], '', $image);
                $imageData = str_replace('', '+', $imageData);
                $imageData = base64_decode($imageData);

                // Save the image to the target path
                File::put(public_path($targetPath), $imageData);
                $imageURL = url($targetPath);  // Full URL of the image

                if ($imgNumber) {
                    // Update the specific image field (img1, img2, etc.) in the database
                    $affectedRows = DB::table('adopt')
                        ->where('adopt_id', $adopt_id)
                        ->update(['img' . $imgNumber => $imageURL]);

                    if ($affectedRows) {
                        return response()->json(['Image' => 'Uploaded in ' . $imgNumber], 200);
                    } else {
                        return response()->json(['error' => 'No rows updated'], 400);
                    }
                }
            }
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
}
