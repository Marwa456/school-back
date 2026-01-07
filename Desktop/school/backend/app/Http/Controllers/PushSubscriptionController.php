<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use NotificationChannels\WebPush\PushSubscription;
use Illuminate\Support\Facades\Validator;  

class PushSubscriptionController extends Controller
{
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint' => 'required',
            'keys.auth' => 'required',
            'keys.p256dh' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $request->user()->updatePushSubscription(
            $request->endpoint,
            $request->keys['p256dh'],
            $request->keys['auth']
        );

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request)
    {
        $request->validate([  // Ici on peut utiliser la méthode d'aide car c'est plus simple
            'endpoint' => 'required'
        ]);

        $request->user()->deletePushSubscription($request->endpoint);
        
        return response()->json(['success' => true]);
    }
}