<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\ValidatesTelkomCampusAuth;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails, ValidatesTelkomCampusAuth {
        sendResetLinkEmail as protected sendTraitResetLinkEmail;
    }

    /**
     * Kirim tautan reset kata sandi dengan penanganan aman jika koneksi SMTP gagal.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function sendResetLinkEmail(Request $request)
    {
        try {
            return $this->sendTraitResetLinkEmail($request);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $mailer = (string) config('mail.default');

            Log::error('Gagal mengirim email atur ulang kata sandi melalui SMTP.', [
                'email' => $request->input('email'),
                'mailer' => $mailer,
                'host' => config("mail.mailers.{$mailer}.host"),
                'port' => config("mail.mailers.{$mailer}.port"),
                'exception' => $exception->getMessage(),
            ]);

            $message = 'Layanan email sedang mengalami gangguan koneksi sehingga tautan atur ulang kata sandi belum dapat dikirim. Silakan coba beberapa saat lagi atau hubungi administrator.';

            if ($request->wantsJson()) {
                return new JsonResponse(['message' => $message], 503);
            }

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }
    }

    /**
     * Validate the email for the given request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    protected function validateEmail(Request $request)
    {
        $request->validate([
            'email' => $this->telkomEmailRules(),
        ], $this->telkomAuthValidationMessages('email'));
    }
}
