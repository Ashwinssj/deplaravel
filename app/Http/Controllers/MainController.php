<?php

namespace App\Http\Controllers;

use App\Models\login;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class MainController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->json()->all();
        $email = $data['username'];
        $password = $data['password'];
        $deviceId = $data['d_id'] ?? null;

        // Find the user by email
        $user = login::where('email', $email)->first();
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
        $data = $request->json()->all();
        $email = $data['email'];
        $firstName = $data['fname'];
        $lastName = $data['lname'];
        $password = $data['password'];
        $phone = $data['phone'];

        // Validate the input
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
            'fname' => 'required',
            'lname' => 'required',
            'phone' => 'required'
        ]);

        try {
            // Check if the user already exists
            $existingUser = Customer::where('email', $email)
                ->orWhere('telephone', $phone)
                ->first();

            if ($existingUser) {
                return response()->json(['error' => 'Email or phone number is already registered'], 409);
            }

            // Generate a salt and hash the password
            $salt = Str::random(9);
            $hashedPassword = sha1($salt . sha1($salt . sha1($password)));

            // Insert the new user into the database
            $newUser = Customer::create([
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
}


