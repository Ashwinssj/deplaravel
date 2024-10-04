<?php

namespace App\Http\Controllers;

use App\Models\Authorisation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class AuthorisationController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->json()->all();
        $email = $data['email'];
        $password = $data['password'];
        $deviceId = $data['d_id'] ?? null;

        // Find the user by email
        $user = Authorisation::where('email', $email)->first();
        if (!$user) {
            return response()->json(['error' => 'Invalid username or password'], 401);
        }

        // Verify the password
        $hashedPassword = sha1($user->salt . sha1($user->salt . sha1($password)));
        if ($hashedPassword !== $user->password) {
            return response()->json(['error' => 'Invalid username or password'], 401);
        }

        // Update device token if available
        if ($deviceId) {
            $user->update(['token' => $deviceId]);
        }

        // Return user data
        return response()->json([
            'userData' => [
                'customer_id' => $user->customer_id,
                'firstname' => $user->firstname,
                'lastname' => $user->lastname,
                'email' => $user->email,
                'token' => $this->generateApiToken()
            ]
        ]);
    }
    private function generateApiToken()
    {
        return base64_encode(Str::random(40));
    }
    public function signup(Request $request)
    {
        // Retrieve all JSON data from the request
        $data = $request->json()->all();
    
        // Extract necessary fields
        $email = $data['email'];
        
        // Assuming the name field contains both first and last names
        $fullName = explode(' ', $data['name']);
        $firstName = $fullName[0]; // First part
        $lastName = isset($fullName[1]) ? $fullName[1] : ''; // Second part or empty if not provided
        $password = $data['password'];

        
        $phone = $data['phone'];
    
        // Validate the input
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
            'name' => 'required', // Validate the 'name' field
            'phone' => 'required'
        ]);
    
        try {
            // Check if the user already exists
            $existingUser = Authorisation::where('email', $email)->orWhere('telephone', $phone)->first();
    
            if ($existingUser) {
                return response()->json(['error' => 'Email or phone number is already registered'], 409);
            }
    
            // Generate a salt and hash the password
            $salt = Str::random(9);
            $hashedPassword = sha1($salt . sha1($salt . sha1($password)));
    
            // Insert the new user into the database
            $newUser = Authorisation::create([
                'firstname' => $firstName,
                'lastname' => $lastName,
                'email' => $email,
                'password' => $hashedPassword,
                'salt' => $salt,
                'telephone' => $phone
            ]);
    
            // Return user data
            return response()->json(['userData' => $newUser], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function passwordCheck(Request $request)
    {
        $data = $request->json()->all();
        $password = $data['password'];
        $customerId = $data['c_id'];

        try {
            // Fetch the salt from the database
            $user = Authorisation::where('customer_id', $customerId)->first();

            if (!$user) {
                return response()->json(['passwordCheck' => 'failed'], 401);
            }

            $salt = $user->salt;

            // Hash the password with the salt
            $hashedPassword = sha1($salt . sha1($salt . sha1($password)));

            // Verify the password
            $verifiedUser = Authorisation::where('customer_id', $customerId)->where('password', $hashedPassword)->first();

            if ($verifiedUser) {
                return response()->json(['passwordCheck' => 'passed']);
            } else {
                return response()->json(['passwordCheck' => 'failed'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function changePassword(Request $request)
    {
        $data = $request->json()->all();
        $password = $data['password'];
        $customerId = $data['c_id'];

        try {
            // Validate password
            if (strlen(trim($password)) > 0) {
                // Generate salt and hash password
                $salt = Str::random(9);
                $hashedPassword = sha1($salt . sha1($salt . sha1($password)));

                // Update password and salt in database
                Authorisation::where('customer_id', $customerId)
                    ->update(['password' => $hashedPassword, 'salt' => $salt]);

                return response()->json(['changePassword' => 'success']);
            } else {
                return response()->json(['changePassword' => 'failed'], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function checkAccount(Request $request)
    {
        $data = $request->json()->all();
        $phone = $data['phone'];

        try {
            if (!empty($phone) && is_numeric($phone)) {
                // Check if the phone number exists in the database
                $user = Authorisation::where('telephone', $phone)->select('customer_id as cid')->first();

                if ($user) {
                    return response()->json(['resp' => $user]);
                } else {
                    return response()->json(['resp' => null], 404);
                }
            } else {
                return response()->json(['error' => 'phone number not provided'], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
