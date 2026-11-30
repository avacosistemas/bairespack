<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use App\Mail\PostventaMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;

class MailController extends Controller
{
    public function postventa(Request $request){
        $data = $request->all();

        //RECAPTCHA
        // Validar que el campo g-recaptcha-response esté presente
        $request->validate([
            'g-recaptcha-response' => 'required',
        ]);

        // Enviar la solicitud a la API de Google
        $client = new Client();
        $response = $client->post(env('GOOGLE_CAPTCHA_VERIFICATION_URL'), [
            'form_params' => [
                'secret' => env('GOOGLE_CAPTCHA_SECRET_KEY'),
                'response' => $request->input('g-recaptcha-response'),
                'remoteip' => $request->ip(),
            ]
        ]);

        // Decodificar la respuesta
        $result = json_decode($response->getBody(), true);

        // Verificar si el reCAPTCHA fue exitoso
        if (!$result["success"]) {
            return back()->withErrors(['g-recaptcha-response' => 'Error al verificar reCAPTCHA.'])->withInput();
        }
        //RECAPTCHA

	//LOG
	$userIp = $request->ip();
        $userAgent = $request->header('User-Agent');

        Log::info('Formulario POSTVENTA enviado', [
            'ip' => $userIp,
            'user_agent' => $userAgent,
            'form_data' => $request->except(['_token']),
        ]);
	//LOG

        if(!isset($data["terminos"]))
            return back()->withInput($data)->withErrors(['status' => __('I accept the terms and conditions of privacy')]);

        //Mail::to('victor.cabas@avaco.com.ar')->send(new PostventaMail($data));
        Mail::to('francesca@bairespackusa.com')->send(new PostventaMail($data));

        if (count(Mail::failures()) > 0)
            return back()->withErrors(['status' => "Ha ocurrido un error al enviar el correo."]);

        Mail::to('gbruno@bairespack.com')->send(new PostventaMail($data));
        if (count(Mail::failures()) > 0)
            return back()->withErrors(['status' => "Ha ocurrido un error al enviar el correo"]);
        else
            return back()->with('status',"Correo enviado correctamente");

    }

    public function contacto(Request $request){
        $data = $request->all();

        //RECAPTCHA
        // Validar que el campo g-recaptcha-response esté presente
        $request->validate([
            'g-recaptcha-response' => 'required',
        ]);

        // Enviar la solicitud a la API de Google
        $client = new Client();
        $response = $client->post(env('GOOGLE_CAPTCHA_VERIFICATION_URL'), [
            'form_params' => [
                'secret' => env('GOOGLE_CAPTCHA_SECRET_KEY'),
                'response' => $request->input('g-recaptcha-response'),
                'remoteip' => $request->ip(),
            ]
        ]);

        // Decodificar la respuesta
        $result = json_decode($response->getBody(), true);

        // Verificar si el reCAPTCHA fue exitoso
        if (!$result["success"]) {
            return back()->withErrors(['g-recaptcha-response' => 'Error al verificar reCAPTCHA.'])->withInput();
        }
        //RECAPTCHA

	//LOG
	$userIp = $request->ip();
        $userAgent = $request->header('User-Agent');

        Log::info('Formulario CONTACTO enviado', [
            'ip' => $userIp,
            'user_agent' => $userAgent,
            'form_data' => $request->except(['_token']),
        ]);
//	$aux_log = config('mail.password');
//        Log::info($aux_log);
	//LOG
 
        if(!isset($data["terminos"]))
            return back()->withInput($data)->withErrors(['status' => __('I accept the terms and conditions of privacy')]);

        //Mail::to('victor.cabas@avaco.com.ar')->send(new ContactMail($data));
        Mail::to('francesca@bairespackusa.com')->send(new ContactMail($data));


        if (count(Mail::failures()) > 0)
            return back()->withErrors(['status' => "Ha ocurrido un error al enviar el correo."]);

        Mail::to('gbruno@bairespack.com')->send(new ContactMail($data));
        if (count(Mail::failures()) > 0)
            return back()->withErrors(['status' => "Ha ocurrido un error al enviar el correo"]);
        else
            return back()->with('status',"Correo enviado correctamente");

    }
}
