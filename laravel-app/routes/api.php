<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/send-message', 'Mai\MaiApiController@sendMessage')->middleware('throttle:30,1');
Route::post('/hooks/mai', 'MaiHookController@receive')->middleware('throttle:120,1');

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/webhooks/wasender', 'WhatsApp\WaSenderWebhookController@info')
    ->middleware('throttle:60,1')
    ->name('whatsapp.webhook.info');

Route::post('/webhooks/wasender', 'WhatsApp\WaSenderWebhookController@handle')
    ->middleware('throttle:300,1')
    ->name('whatsapp.webhook');

Route::post('/webhooks/twilio/whatsapp', 'WhatsApp\TwilioInboundController@handle')
    ->middleware('throttle:300,1')
    ->name('whatsapp.twilio.inbound');

Route::post('/webhooks/twilio/whatsapp-voice', 'TwilioWhatsAppVoiceController@inbound')
    ->middleware('throttle:120,1')
    ->name('voice.twilio.whatsapp');

Route::post('/webhooks/twilio/whatsapp-voice/status', 'TwilioWhatsAppVoiceController@status')
    ->middleware('throttle:120,1')
    ->name('voice.twilio.whatsapp.status');

Route::post('/webhooks/google-calendar', 'Calendar\GoogleCalendarWebhookController@handle')
    ->middleware('throttle:120,1')
    ->name('calendar.webhook');

Route::post('/webhooks/bill-payments', 'Property\BillPaymentWebhookController@handle')
    ->middleware('throttle:120,1')
    ->name('property.bills.webhook');
