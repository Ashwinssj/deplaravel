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
        // Validate the incoming request parameters
        $validated = $request->validate([
            'city' => 'nullable|string',
            'city_id' => 'nullable|integer',
            'lastPet' => 'nullable|integer',
            'ageSort' => 'nullable|boolean',
            'locationSort' => 'nullable|boolean',
            'newSort' => 'nullable|boolean',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'animalTypeName' => 'nullable|array',
            'breed' => 'nullable|array',
            'gender' => 'nullable|array',
            'color' => 'nullable|array',
        ]);
    
        // Prepare default variables
        $limit = 6;
        $offset = $validated['lastPet'] ?? 0;
    
        // Start building the query
        $query = DB::table('adopt as a')
            ->join('animal as b', 'a.animal_typ', '=', 'b.animal_id')
            ->join('breed as c', 'c.animal_id', '=', 'b.animal_id')
            ->join('colors as co', 'co.id', '=', 'a.color')
            ->where('a.petFlag', 2);
    
        // Apply filters
        if ($validated['gender']) {
            $query->whereIn('a.gender', $validated['gender']);
        }
    
        if ($validated['animalTypeName']) {
            $query->whereIn('a.animal_typ', $validated['animalTypeName']);
        }
    
        if ($validated['breed']) {
            $query->whereIn('a.breed', $validated['breed']);
        }
    
        if ($validated['color']) {
            $query->whereIn('co.id', $validated['color']);
        }
    
        if ($validated['city']) {
            $query->where('a.city', $validated['city']);
        }
    
        if ($validated['city_id']) {
            $query->where('a.city_id', $validated['city_id']);
        }
    
        // Handle sorting
        if ($validated['newSort']) {
            $query->orderByDesc('a.adopt_id');
        } elseif ($validated['ageSort']) {
            $query->orderByDesc('a.dob');
        } elseif ($validated['locationSort'] && $validated['latitude'] && $validated['longitude']) {
            // Use raw SQL for distance calculation
            $results = DB::select(DB::raw(
                "SELECT a.adopt_id, a.c_id, a.name, a.gender, a.dob, a.img1, a.city, 
                b.name as animalName, c.name as breed,
                (((radians(acos(sin(radians(?)) * sin(radians(a.latitude)) + 
                cos(radians(?)) * cos(radians(a.latitude)) * 
                cos(radians(? - a.longitude))))) * 60 * 1.1515) * 1.609344) AS Distance
                FROM adopt as a
                INNER JOIN animal as b ON a.animal_typ = b.animal_id
                INNER JOIN breed as c ON c.animal_id = b.animal_id
                WHERE a.petFlag = 2
                ORDER BY Distance ASC
                LIMIT ? OFFSET ?"
            ), [$validated['latitude'], $validated['latitude'], $validated['longitude'], $limit, $offset]);
    
            return response()->json(['listadopt' => $results]);
        }
    
        // Limit results for non-location sort queries
        $query->limit($limit)->offset($offset);
    
        try {
            // Execute the query
            $results = $query->get(['a.adopt_id', 'a.city_id', 'a.c_id', 'a.name', 'a.gender', 'a.dob', 'a.img1', 'a.city', 'b.name as animalName', 'c.name as breed']);
    
            return response()->json(['listadopt' => $results]);
        } catch (\Exception $e) {
            return response()->json(['error' => ['text' => $e->getMessage()]], 500);
        }
    }
    
  public function addPetAdoption(Request $request)
{
    // Validate request data
    $request->validate([
        'c_id' => 'required|integer',
        'name' => 'required|string',
        'animal' => 'required|string',
        'animalName' => 'nullable|string',
        'gender' => 'required|string',
        'color' => 'required|string',
        'breed' => 'required|string',
        'breedName' => 'nullable|string',
        'note' => 'nullable|string',
        'city' => 'required|string',
        'city_id' => 'required|integer',
        'long' => 'required|numeric',
        'lat' => 'required|numeric',
        'dob' => 'required|date',
        'img1' => 'nullable|string',
        'img2' => 'nullable|string',
        'img3' => 'nullable|string',
        'img4' => 'nullable|string',
        'img5' => 'nullable|string',
        'img6' => 'nullable|string',
    ]);

    $data = $request->all();
    
    // Prepare variables
    $c_id = $data['c_id'];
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

    // Start a transaction
    DB::beginTransaction();

    try {
        // Insert the main pet adoption data
        $adoptData = [
            'c_id' => $c_id,
            'petFlag' => $petFlag,
            'name' => $data['name'],
            'animal_typ' => $data['animal'],
            'gender' => $data['gender'],
            'dob' => $DoB,
            'breed' => $data['breed'],
            'color' => $data['color'],
            'anti_rbs' => $data['anti_rbs'] ?? null,
            'viral' => $data['viral'] ?? null,
            'note' => $data['note'] ?? null,
            'city' => $data['city'],
            'city_id' => $data['city_id'],
            'longitude' => $data['long'],
            'latitude' => $data['lat'],
        ];

        // Save to DB
        $id = DB::table('adopt')->insertGetId($adoptData);

        // Handle images
        $imgPaths = [];
        foreach ($images as $key => $img) {
            if (!empty($img)) {
                $filename = 'adoptionImage/mypet_' . $c_id . '_' . $key . '_' . time() . '.jpg';
                $img = str_replace('data:image/jpeg;base64,', '', $img);
                $img = str_replace('data:image/jpg;base64,', '', $img);
                $img = base64_decode($img);
                Storage::disk('public')->put($filename, $img);
                $imgPaths[$key] = '/storage/' . $filename;
            } else {
                $imgPaths[$key] = null; // Change to null instead of an empty string for better clarity
            }
        }

        // Update images in the database
        foreach ($imgPaths as $key => $path) {
            if ($path !== null) { // Check if the path is not null
                DB::table('adopt')->where('adopt_id', $id)->update([$key => $path]);
            }
        }

        // Update optional fields
        if (!empty($data['animalName'])) {
            DB::table('adopt')->where('adopt_id', $id)->update(['animalTypeName' => $data['animalName']]);
        }

        if (!empty($data['breedName'])) {
            DB::table('adopt')->where('adopt_id', $id)->update(['breedName' => $data['breedName']]);
        }

        // Commit the transaction
        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Adoption added successfully',
            'adopt_id' => $id // Returning the ID of the newly created adoption
        ], 201);
    } catch (\Exception $e) {
        DB::rollBack(); // Roll back the transaction on error
        //\Log::error($e->getMessage()); // Log the error message

        return response()->json([
            'success' => false,
            'error' => 'Failed to add adoption: ' . $e->getMessage()
        ], 500);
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
